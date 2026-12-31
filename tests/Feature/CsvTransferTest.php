<?php

namespace Tests\Feature;

use App\Cycle\CsvFile;
use App\Cycle\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsHistory;
use Tests\TestCase;

class CsvTransferTest extends TestCase
{
    use BuildsHistory, RefreshDatabase;

    private const HEADER = "type,date,end_date,flow,pain,pain_relief,symptoms,moods,note\n";

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeToday();
        $this->user = User::factory()->create();
    }

    private function import(User $user, string $csv, string $name = 'ebb.csv'): TestResponse
    {
        return $this->actingAs($user)->post('/settings/import', ['file' => UploadedFile::fake()->createWithContent($name, $csv)]);
    }

    private function export(User $user): string
    {
        return $this->actingAs($user)->get('/settings/export')->assertOk()->getContent();
    }

    public function test_export_lists_periods_and_days(): void
    {
        $this->period($this->user, $this->today() - 3, $this->today() - 1)->update(['note' => 'Long, "odd" one']);
        $this->log($this->user, $this->today() - 3, new Entry(4, 2, true, ['Cramps', 'Acne'], ['Low'], 'Rough'));

        $response = $this->actingAs($this->user)->get('/settings/export');

        $response->assertHeader('Content-Disposition', 'attachment; filename="ebb-export-2026-12-31.csv"');
        $this->assertSame("\u{FEFF}".self::HEADER
            .'period,2026-12-28,2026-12-30,,,,,,"Long, ""odd"" one"'."\n"
            .'day,2026-12-28,,Heavy,Moderate,Yes,"Cramps; Acne",Low,Rough'."\n", $response->getContent());
    }

    public function test_an_export_imports_into_an_empty_account_unchanged(): void
    {
        foreach (['between', 'on period'] as $scenario) {
            $source = $this->withHistory(User::factory()->create(), $scenario);
            $source->periods()->first()->update(['note' => "=SUM(1)\nsecond line; é, \"quoted\""]);
            $this->log($source, $this->today() - 300, new Entry(note: "'-not a formula"));
            $csv = $this->export($source);
            $target = User::factory()->create();

            $this->import($target, $csv)->assertSessionHasNoErrors();

            $this->assertStringContainsString("'=SUM(1)", $csv);
            $this->assertSame($csv, $this->export($target), $scenario);
        }
    }

    public function test_importing_twice_adds_nothing(): void
    {
        $this->withHistory($this->user);
        $csv = $this->export($this->user);

        $this->import($this->user, $csv)->assertInertiaFlash('toast', ['message' => 'Everything in that file is already in Ebb', 'undo' => false]);

        $this->assertSame($csv, $this->export($this->user));
    }

    public function test_import_keeps_what_is_already_logged_and_can_be_undone(): void
    {
        $this->period($this->user, $this->today() - 30, $this->today() - 26);
        $this->log($this->user, $this->today() - 30, new Entry(flow: 5));
        $before = $this->export($this->user);

        $this->import($this->user, self::HEADER
            ."period,2026-10-01,2026-10-05,,,,,,\n"
            ."period,2026-12-02,2026-12-04,,,,,,\n"
            ."day,2026-12-01,,Light,,,,,\n"
            ."day,2026-10-01,,medium,,,cramps,,\n",
        )->assertInertiaFlash('toast', ['message' => 'Imported 1 period and 1 day. Skipped 2 already in Ebb', 'undo' => true]);

        $this->assertSame([['2026-10-01', '2026-10-05'], ['2026-12-01', '2026-12-05']], $this->periodsOf($this->user));
        $this->assertSame(5, $this->flowOn($this->user, $this->today() - 30));

        $this->post('/undo');
        $this->assertSame($before, $this->export($this->user));
    }

    public function test_an_old_export_does_not_leave_a_period_going_on(): void
    {
        $this->import($this->user, self::HEADER."period,2026-10-01,,,,,,,\n");

        $this->assertSame([['2026-10-01', '2026-10-05']], $this->periodsOf($this->user));
    }

    public function test_flow_without_a_period_row_makes_a_period(): void
    {
        $this->import($this->user, self::HEADER."day,2026-10-02,,Heavy,,,,,\nday,2026-10-01,,Medium,,,,,\nday,2026-10-20,,Spotting,,,,,\n");

        $this->assertSame([['2026-10-01', '2026-10-02']], $this->periodsOf($this->user));
    }

    public function test_a_file_with_a_mistake_is_refused_whole(): void
    {
        $good = "period,2026-10-01,2026-10-05,,,,,,\n";
        $mistakes = [
            "day,01/10/2026,,Light,,,,,\n" => 'Row 3: write dates like',
            "day,2026-02-30,,Light,,,,,\n" => 'Row 3: write dates like',
            "day,2027-01-01,,Light,,,,,\n" => 'Row 3: 2027-01-01 is in the future',
            "day,2026-10-01,,Gushing,,,,,\n" => 'Row 3: flow must be',
            "day,2026-10-01,,,,,Hiccups,,\n" => 'Row 3: symptoms must',
            "week,2026-10-01,,,,,,,\n" => 'Row 3: the type',
            "period,2026-11-05,2026-11-01,,,,,,\n" => 'Row 3: the period ends before',
            "period,2026-10-04,2026-10-08,,,,,,\n" => 'overlap around 4 Oct 2026',
            "day,2026-10-01,,,,,,,a\nday,2026-10-01,,,,,,,b\n" => 'Row 4: 2026-10-01 is in the file twice',
        ];

        foreach ($mistakes as $rows => $message) {
            $this->import($this->user, self::HEADER.$good.$rows)->assertSessionHasErrors('file');
            $this->assertStringContainsString($message, session('errors')->first('file'));
            $this->assertSame([], $this->periodsOf($this->user));
        }

        $this->import($this->user, "name,age\nKim,30\n")->assertSessionHasErrors('file');
        $this->import($this->user, self::HEADER.$good, 'ebb.pdf')->assertSessionHasErrors('file');
    }

    public function test_files_saved_in_the_windows_encoding_are_read(): void
    {
        $data = CsvFile::read(mb_convert_encoding(self::HEADER."day,2026-10-01,,,,,,,Café\n", 'Windows-1252', 'UTF-8'), $this->today());

        $this->assertSame('Café', array_first($data['days'])->note);
    }

    public function test_guests_cannot_import(): void
    {
        $this->post('/settings/import')->assertRedirect('/');
    }
}
