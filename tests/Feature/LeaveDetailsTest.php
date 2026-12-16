<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LeaveDetailsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2014_10_11_164440_create_companies_table.php'))->up();
        (require database_path('migrations/2025_03_16_170215_create_events_table.php'))->up();
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status');
            $table->timestamps();
        });
    }

    public function test_both_lists_show_system_notes_outside_the_details_modal(): void
    {
        $leave = $this->leave();
        $leave->type = 'wolne za święto w sobotę';
        $leave->saturday_holiday_date = '2026-12-26';
        $leave->note = 'Wolne za święto z dnia 26.12.2026 – Boże Narodzenie (drugi dzień).';

        foreach (['row-leave', 'card-leave', 'row-leave-pending', 'card-leave-pending'] as $component) {
            $rendered = view('components.'.$component, compact('leave'))->render();
            $record = (string) str($rendered)->before('<template data-leave-details>');
            $this->assertStringContainsString('datetime="2026-12-26"', $record);
            $this->assertStringContainsString('Boże Narodzenie (drugi dzień)', $record);
            $this->assertStringNotContainsString('Notatka systemowa', $record);
            $this->assertStringNotContainsString('Wolne za święto z dnia', $record);
            $this->assertStringContainsString($leave->note, $rendered);
        }
    }

    private function leave(): Leave
    {
        $leave = (new Leave)->forceFill([
            'id' => 42, 'company_id' => 7, 'user_id' => 12, 'type' => 'Urlop wypoczynkowy', 'status' => 'oczekujące',
            'start_date' => '2026-12-30', 'end_date' => '2027-01-03',
            'days' => 5, 'working_days' => 2, 'non_working_days' => 3,
            'note' => '<script>alert("test")</script>', 'is_used' => false,
        ]);
        $leave->setRelation('user', (new User)->forceFill(['id' => 12, 'name' => 'Anna Testowa']));
        $leave->setRelation('manager', (new User)->forceFill(['id' => 13, 'name' => 'Jan Testowy']));

        return $leave;
    }

    public function test_preview_preserves_dates_people_day_counts_and_shows_history(): void
    {
        $html = view('components.leave.details-content', ['leave' => $this->leave()])->render();

        foreach (['Anna Testowa', 'Jan Testowy', '30.12.2026', '03.01.2027', 'Dni kalendarzowe', 'Dni robocze', 'Dni wolne', 'oczekujące', 'Historia zmian'] as $value) {
            $this->assertStringContainsString($value, $html);
        }
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('grid grid-cols-3 gap-2', $html);
        $this->assertStringNotContainsString('grid-cols-1', $html);
        foreach (['text-blue-700 dark:text-blue-300', 'text-orange-700 dark:text-orange-300', 'text-green-700 dark:text-green-300'] as $classes) {
            $this->assertStringContainsString($classes, $html);
        }
    }

    public function test_preview_handles_deleted_people_missing_notes_and_zero_days(): void
    {
        $leave = $this->leave();
        $leave->note = null;
        $leave->days = 0;
        $leave->setRelation('user', (new User)->forceFill(['name' => 'Usunięto']));
        $leave->setRelation('manager', (new User)->forceFill(['name' => 'Usunięto']));
        $html = view('components.leave.details-content', compact('leave'))->render();

        $this->assertStringContainsString('Brak zapisanych zmian.', $html);
        $this->assertStringContainsString('Usunięto', $html);
        $this->assertMatchesRegularExpression('/tabular-nums[^>]*>0<\/dd>/', $html);
    }

    public function test_both_lists_include_the_preview_on_desktop_and_mobile(): void
    {
        foreach (['row-leave', 'row-leave-pending', 'card-leave', 'card-leave-pending'] as $component) {
            $html = view('components.'.$component, ['leave' => $this->leave()])->render();
            $this->assertStringContainsString('data-open-leave', $html);
            $this->assertStringContainsString('data-leave-details', $html);
            $this->assertStringContainsString('data-leave-modal-status', $html);
            $this->assertStringContainsString('aria-controls="leave-details-modal"', $html);
        }
    }

    public function test_actions_follow_permissions_and_realization_status(): void
    {
        $leave = $this->leave();
        $this->actingAs((new User)->forceFill(['id' => 12, 'company_id' => 7, 'role' => 'użytkownik']));
        $html = view('components.leave.details-actions', compact('leave'))->render();
        $this->assertStringContainsString('flex flex-col gap-3 lg:flex-row', $html);
        $this->assertStringContainsString('[&>*]:w-full', $html);
        $this->assertStringContainsString('Edytuj', $html);
        $this->assertStringContainsString('Anuluj', $html);
        $this->assertStringContainsString('Usuń', $html);
        $this->assertStringNotContainsString('Akceptuj', $html);

        $this->actingAs((new User)->forceFill(['id' => 13, 'company_id' => 7, 'role' => 'admin']));
        $html = view('components.leave.details-actions', compact('leave'))->render();
        $this->assertStringContainsString('Akceptuj', $html);
        $this->assertStringContainsString('Odrzuć', $html);
        $leave->is_used = true;
        $leave->status = 'zrealizowane';
        $html = view('components.leave.details-actions', compact('leave'))->render();
        $this->assertStringContainsString('Cofnij realizację', $html);
        $this->assertStringNotContainsString('Edytuj', $html);
        $this->assertStringNotContainsString('Usuń', $html);

        $this->actingAs((new User)->forceFill(['id' => 99, 'company_id' => 8, 'role' => 'admin']));
        $html = view('components.leave.details-actions', compact('leave'))->render();
        $this->assertStringNotContainsString('Cofnij realizację', $html);
    }

    public function test_history_shows_changes_and_escapes_values(): void
    {
        $leave = $this->leave();
        $leave->exists = true;
        $entry = (new \Spatie\Activitylog\Models\Activity)->forceFill([
            'id' => 1, 'event' => 'updated', 'created_at' => '2026-12-01 10:00:00',
            'properties' => ['old' => ['status' => 'oczekujące'], 'attributes' => ['status' => 'zaakceptowane', 'type' => '<script>test</script>']],
        ]);
        $entry->setRelation('causer', (new User)->forceFill(['name' => 'Jan Testowy']));
        $leave->setRelation('activities', collect([$entry]));
        $html = view('components.leave.history', compact('leave'))->render();
        foreach (['Jan Testowy', 'oczekujące', 'zaakceptowane', '01.12.2026 10:00', '&lt;script&gt;'] as $value) {
            $this->assertStringContainsString($value, $html);
        }
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_changes_are_persisted_in_the_activity_log(): void
    {
        foreach (glob(database_path('migrations/*activity_log_table.php')) as $file) {
            require_once $file;
            app('migrator')->resolve(pathinfo($file, PATHINFO_FILENAME))->up();
        }
        $leave = Leave::create(['status' => 'oczekujące']);
        $leave->status = 'zaakceptowane';
        $leave->save();
        $entries = $leave->activities()->orderBy('id')->get();
        $this->assertCount(2, $entries);
        $this->assertSame('created', $entries[0]->event);
        $this->assertSame('oczekujące', $entries[1]->properties['old']['status']);
        $this->assertSame('zaakceptowane', $entries[1]->properties['attributes']['status']);
    }

    public function test_calendar_451_uses_working_days_and_named_holidays(): void
    {
        $leave = $this->leave();
        $leave->start_date = '2026-10-26';
        $leave->end_date = '2026-11-02';
        $leave->user->working_hours_regular = 'stały planing';
        $leave->user->working_hours_start_day = 'poniedziałek';
        $leave->user->working_hours_stop_day = 'piątek';
        $days = app(\App\Services\LeaveCalendar::class)->days($leave);
        $this->assertTrue($days['2026-10-26']['working']);
        $this->assertFalse($days['2026-10-31']['working']);
        $this->assertFalse($days['2026-11-01']['working']);
        $this->assertSame('Wszystkich Świętych', $days['2026-11-01']['holiday']);
        $html = view('components.leave.range-calendar', compact('leave'))->render();
        $this->assertMatchesRegularExpression('/class="[^"]*leave-range-left[^"]*leave-range-right[^"]*"[^>]*>\s*<time datetime="2026-11-02"/', $html);
        $this->assertStringContainsString('01.11 · Wszystkich Świętych', $html);
    }
}
