<?php

namespace App\Cycle;

use Illuminate\Validation\ValidationException;

/**
 * Everything someone logged, as a CSV file that a spreadsheet can open and Ebb can read back.
 *
 * Each row is a period or a day. Lists use semicolons, because commas separate the columns.
 *
 * @phpstan-type PeriodRow array{start: int, end: ?int, note: ?string}
 */
final class CsvFile
{
    public const COLUMNS = ['type', 'date', 'end_date', 'flow', 'pain', 'pain_relief', 'symptoms', 'moods', 'note'];

    private const BOM = "\u{FEFF}";

    private const MAX_ROWS = 10000;

    private const MAX_NOTE = 2000;

    /** Spreadsheets run a cell that starts with one of these as a formula. An apostrophe in front stops that. */
    private const FORMULA = '[=+\-@\t\r]';

    /**
     * @param  list<PeriodRow>  $periods
     * @param  array<int, Entry>  $days
     */
    public static function write(array $periods, array $days): string
    {
        $file = fopen('php://temp', 'r+');
        fwrite($file, self::BOM);
        fputcsv($file, self::COLUMNS, escape: '');

        foreach ($periods as $period) {
            $end = $period['end'] === null ? '' : Day::toString($period['end']);
            fputcsv($file, ['period', Day::toString($period['start']), $end, '', '', '', '', '', self::protect($period['note'] ?? '')], escape: '');
        }
        foreach ($days as $day => $entry) {
            fputcsv($file, [
                'day',
                Day::toString($day),
                '',
                Entry::FLOW[$entry->flow],
                Entry::PAIN[$entry->pain],
                $entry->relief ? 'Yes' : 'No',
                implode('; ', $entry->symptoms),
                implode('; ', $entry->moods),
                self::protect($entry->note),
            ], escape: '');
        }

        rewind($file);

        return stream_get_contents($file);
    }

    /**
     * Reads the whole file, or refuses it and names the first row with a problem.
     *
     * @return array{periods: list<PeriodRow>, days: array<int, Entry>} both in date order
     */
    public static function read(string $contents, int $today): array
    {
        // Some spreadsheets save CSV files in the Windows encoding.
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }
        if (str_starts_with($contents, self::BOM)) {
            $contents = substr($contents, strlen(self::BOM));
        }

        $file = fopen('php://temp', 'r+');
        fwrite($file, $contents);
        rewind($file);

        $header = array_map(fn (?string $name) => strtolower(trim($name ?? '')), fgetcsv($file, escape: '') ?: []);
        $missing = array_diff(self::COLUMNS, $header);
        if ($missing !== []) {
            self::refuse('This does not look like an Ebb export. Missing columns: '.implode(', ', $missing).'.');
        }

        $periods = [];
        $days = [];
        for ($number = 2; ($cells = fgetcsv($file, escape: '')) !== false; $number++) {
            if ($number > self::MAX_ROWS + 1) {
                self::refuse('That file is too long. Ebb can import '.number_format(self::MAX_ROWS).' rows at a time.');
            }
            $cells = array_map(fn (?string $cell) => trim($cell ?? ''), $cells);
            if (implode('', $cells) === '') {
                continue;
            }

            $row = [];
            foreach (self::COLUMNS as $column) {
                $row[$column] = $cells[array_search($column, $header, true)] ?? '';
            }

            $date = self::date($row['date'], $number, $today);
            $note = self::note($row['note'], $number);

            switch (strtolower($row['type'])) {
                case 'period':
                    $end = $row['end_date'] === '' ? null : self::date($row['end_date'], $number, $today);
                    if ($end !== null && $end < $date) {
                        self::refuse("Row {$number}: the period ends before it starts.");
                    }
                    $periods[] = ['start' => $date, 'end' => $end, 'note' => $note === '' ? null : $note];
                    break;
                case 'day':
                    if (isset($days[$date])) {
                        self::refuse("Row {$number}: {$row['date']} is in the file twice.");
                    }
                    $days[$date] = new Entry(
                        self::level($row['flow'], Entry::FLOW, 'flow', $number),
                        self::level($row['pain'], Entry::PAIN, 'pain', $number),
                        self::level($row['pain_relief'], ['No', 'Yes'], 'pain_relief', $number) === 1,
                        self::choices($row['symptoms'], Entry::SYMPTOMS, 'symptoms', $number),
                        self::choices($row['moods'], Entry::MOODS, 'moods', $number),
                        $note,
                    );
                    break;
                default:
                    self::refuse("Row {$number}: the type must be period or day.");
            }
        }

        usort($periods, fn (array $a, array $b) => $a['start'] <=> $b['start']);
        ksort($days);

        foreach ($periods as $i => $period) {
            $previous = $periods[$i - 1] ?? null;
            if ($previous && $period['start'] <= ($previous['end'] ?? $previous['start'])) {
                self::refuse('Two periods in the file overlap around '.Day::toDate($period['start'])->format('j M Y').'.');
            }
        }

        return ['periods' => $periods, 'days' => $days];
    }

    private static function date(string $value, int $number, int $today): int
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[1] < 1900) {
            self::refuse("Row {$number}: write dates like 2026-01-31. Your spreadsheet may have changed them.");
        }

        $day = Day::fromDate($value);
        if ($day > $today) {
            self::refuse("Row {$number}: {$value} is in the future.");
        }

        return $day;
    }

    private static function note(string $value, int $number): string
    {
        $note = preg_replace("/^'(?='*".self::FORMULA.')/', '', $value);
        if (mb_strlen($note) > self::MAX_NOTE) {
            self::refuse("Row {$number}: the note is longer than ".self::MAX_NOTE.' characters.');
        }

        return $note;
    }

    private static function protect(string $note): string
    {
        return preg_match("/^'*".self::FORMULA.'/', $note) ? "'".$note : $note;
    }

    /** @param  list<string>  $levels */
    private static function level(string $value, array $levels, string $column, int $number): int
    {
        if ($value === '') {
            return 0;
        }

        $level = array_search(strtolower($value), array_map(strtolower(...), $levels), true);
        if ($level === false) {
            self::refuse("Row {$number}: {$column} must be one of ".implode(', ', $levels).'.');
        }

        return $level;
    }

    /**
     * @param  list<string>  $choices
     * @return list<string> spelled as Ebb spells them, in the order of the file
     */
    private static function choices(string $value, array $choices, string $column, int $number): array
    {
        $known = array_combine(array_map(strtolower(...), $choices), $choices);
        $names = array_filter(array_map(fn (string $name) => strtolower(trim($name)), explode(';', $value)), fn (string $name) => $name !== '');
        if (array_diff($names, array_keys($known)) !== []) {
            self::refuse("Row {$number}: {$column} must come from ".implode('; ', $choices).'.');
        }

        return array_values(array_unique(array_map(fn (string $name) => $known[$name], $names)));
    }

    private static function refuse(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
