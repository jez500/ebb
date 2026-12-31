<?php

namespace App\Cycle;

/** What someone logged for one day. */
final readonly class Entry
{
    public const FLOW = ['None', 'Spotting', 'Light', 'Medium', 'Heavy', 'Very heavy'];

    public const PAIN = ['None', 'Mild', 'Moderate', 'Severe'];

    public const SYMPTOMS = ['Cramps', 'Headache', 'Bloating', 'Fatigue', 'Back ache', 'Tender breasts', 'Acne', 'Nausea'];

    public const MOODS = ['Calm', 'Happy', 'Energetic', 'Low', 'Irritable', 'Anxious'];

    /** Light flow and above counts as a period. Spotting does not. */
    public const PERIOD_FLOW = 2;

    public const HEAVY_FLOW = 4;

    /**
     * @param  list<string>  $symptoms
     * @param  list<string>  $moods
     */
    public function __construct(
        public int $flow = 0,
        public int $pain = 0,
        public bool $relief = false,
        public array $symptoms = [],
        public array $moods = [],
        public string $note = '',
    ) {}

    public function hasDetails(): bool
    {
        return $this->symptoms !== [] || $this->moods !== [] || $this->pain > 0 || $this->note !== '';
    }

    /** @return list<array{label: string, value: string}> */
    public function summary(): array
    {
        $rows = [];

        if ($this->flow > 0) {
            $rows[] = ['label' => 'Flow', 'value' => self::FLOW[$this->flow]];
        }
        if ($this->pain > 0 || $this->relief) {
            $rows[] = ['label' => 'Pain', 'value' => self::PAIN[$this->pain].($this->relief ? ', took pain relief' : '')];
        }
        if ($this->symptoms !== []) {
            $rows[] = ['label' => 'Symptoms', 'value' => implode(', ', $this->symptoms)];
        }
        if ($this->moods !== []) {
            $rows[] = ['label' => 'Mood', 'value' => implode(', ', $this->moods)];
        }
        if ($this->note !== '') {
            $rows[] = ['label' => 'Note', 'value' => $this->note];
        }

        return $rows;
    }

    /** @return array{flow: int, pain: int, relief: bool, symptoms: list<string>, moods: list<string>, note: string} */
    public function toArray(): array
    {
        return [
            'flow' => $this->flow,
            'pain' => $this->pain,
            'relief' => $this->relief,
            'symptoms' => $this->symptoms,
            'moods' => $this->moods,
            'note' => $this->note,
        ];
    }
}
