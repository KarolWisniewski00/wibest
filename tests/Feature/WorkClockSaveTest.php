<?php

namespace Tests\Feature;

use App\Http\Middleware\CompanyMiddleware;
use App\Jobs\SendDelayed;
use App\Jobs\SendNow;
use App\Jobs\SendWorkClockAlert;
use App\Models\User;
use App\Models\WorkSession;
use App\Services\WorkClockAlerts;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkClockSaveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'broadcasting.default' => 'null',
        ]);
        DB::purge('sqlite');

        Schema::create('companies', fn (Blueprint $table) => $table->id());
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->unsignedBigInteger('company_id');
            $table->integer('working_hours_custom')->default(8);
            $table->string('working_hours_regular')->default('stały planing');
        });
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status');
        });
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->string('event')->nullable();
            $table->string('batch_uuid')->nullable();
            $table->text('properties')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2025_03_16_170215_create_events_table.php'))->up();
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('location');
            $table->unsignedBigInteger('location_id')->nullable();
        });
        (require database_path('migrations/2025_03_16_170216_create_work_sessions_table.php'))->up();
        (require database_path('migrations/2026_01_17_145853_add_info_to_work_sessions_table.php'))->up();
        (require database_path('migrations/2025_05_13_193229_create_locations_table.php'))->up();

        DB::table('companies')->insert(['id' => 1]);
        DB::table('users')->insert(['id' => 1, 'name' => 'Pracownik testowy', 'role' => 'user', 'company_id' => 1]);
        $this->withoutMiddleware(CompanyMiddleware::class);
        $this->actingAs(User::findOrFail(1));
        Bus::fake([SendDelayed::class, SendNow::class, SendWorkClockAlert::class]);
        Http::preventStrayRequests();
        $this->travelTo(Carbon::parse('2026-12-10 08:00:00'));
    }

    public function test_both_events_are_saved_without_gps_or_reverb_and_stop_still_caps_the_duration(): void
    {
        $workSessionId = $this->postJson(route('api.work.start'))
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('warnings.0.code', 'location_missing')
            ->assertJsonPath('warnings.1.code', 'realtime_unavailable')
            ->json('work_session_id');

        $this->travel(25)->hours();
        $this->postJson(route('api.work.stop'))
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('work_session_id', $workSessionId)
            ->assertJsonPath('work_session_start_time', '24:00:00');

        $session = WorkSession::findOrFail($workSessionId);
        $this->assertSame('Praca zakończona', $session->status);
        $this->assertSame('start', $session->eventStart->event_type);
        $this->assertSame('stop', $session->eventStop->event_type);
        $this->assertSame('2026-12-11 08:00:00', $session->eventStop->time);
        $this->assertNull($session->eventStart->location_id);
        Bus::assertDispatched(SendDelayed::class);
        Bus::assertDispatched(SendNow::class);
        Bus::assertDispatched(SendWorkClockAlert::class, fn ($job) => $job->details['Kod'] === 'realtime_unavailable');
        Bus::assertNotDispatched(SendWorkClockAlert::class, fn ($job) => str_starts_with($job->details['Kod'], 'location_'));
    }

    public function test_address_lookup_runs_after_commit_and_its_failure_keeps_the_coordinates(): void
    {
        Http::fake(function () {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertDatabaseCount('work_sessions', 1);
            $this->assertDatabaseCount('events', 1);

            return Http::response([], 503);
        });

        $this->postJson(route('api.work.start'), ['lat' => 0, 'lon' => 21.01])
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('warnings.0.code', 'location_address_missing');

        $location = WorkSession::firstOrFail()->eventStart->location;
        $this->assertSame('0', $location->latitude);
        $this->assertSame('21.01', $location->longitude);
        Http::assertSentCount(1);
    }

    public function test_failed_session_write_rolls_back_the_event_and_reports_the_error(): void
    {
        DB::unprepared("CREATE TRIGGER reject_work_session BEFORE INSERT ON work_sessions
            BEGIN SELECT RAISE(ABORT, 'test write failure'); END");

        $this->postJson(route('api.work.start'))
            ->assertStatus(500)
            ->assertJsonPath('code', 'save_failed');

        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('work_sessions', 0);
        Bus::assertNotDispatched(SendDelayed::class);
        Bus::assertDispatched(SendWorkClockAlert::class, fn ($job) => $job->details['Kod'] === 'save_failed');
    }

    public function test_failed_gps_write_leaves_the_session_and_event_in_the_database(): void
    {
        DB::unprepared("CREATE TRIGGER reject_location BEFORE INSERT ON locations
            BEGIN SELECT RAISE(ABORT, 'test location failure'); END");

        $this->postJson(route('api.work.start'), ['lat' => 52.22, 'lon' => 21.01])
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('warnings.0.code', 'location_unsaved');

        $this->assertDatabaseCount('work_sessions', 1);
        $this->assertDatabaseCount('events', 1);
        $this->assertNull(WorkSession::firstOrFail()->eventStart->location_id);
        Bus::assertNotDispatched(SendWorkClockAlert::class, fn ($job) => $job->details['Kod'] === 'location_unsaved');
    }

    public function test_reverb_dispatch_error_keeps_a_committed_start(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => null]);

        $this->postJson(route('api.work.start'))
            ->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('warnings.1.code', 'realtime_unavailable');

        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('work_sessions', 1);
        Bus::assertDispatched(SendWorkClockAlert::class, fn ($job) =>
            $job->details['Kod'] === 'realtime_unavailable' && isset($job->details['Typ wyjątku']));
    }

    public function test_start_is_still_blocked_by_approved_leave(): void
    {
        DB::table('leaves')->insert([
            'user_id' => 1, 'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'status' => 'zaakceptowane',
        ]);

        $this->postJson(route('api.work.start'))
            ->assertConflict()
            ->assertJsonPath('code', 'clock_conflict');
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('work_sessions', 0);
        Bus::assertDispatched(SendWorkClockAlert::class, fn ($job) => $job->details['Kod'] === 'clock_conflict');
    }

    public function test_gps_is_excluded_from_browser_diagnostics(): void
    {
        $requestId = 'c0123456789abcdef0123456789abcde';
        $this->postJson(route('api.work.diagnostics'), [
            'action' => 'start', 'clock_request_id' => $requestId, 'code' => 'location_missing',
        ])->assertUnprocessable();
        $this->postJson(route('api.work.diagnostics'), [
            'action' => 'start', 'clock_request_id' => $requestId, 'code' => 'slow_response',
        ])->assertNoContent();

        Bus::assertDispatched(SendWorkClockAlert::class, fn ($job) =>
            in_array($job->details['Kod'], WorkClockAlerts::BROWSER_CODES, true)
            && $job->details['Identyfikator żądania'] === $requestId);

        config(['mail.default' => 'array']);
        Bus::dispatched(SendWorkClockAlert::class)->first()->handle();
        $sent = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('biuro@wibest.pl', $sent->getTo()[0]->getAddress());
        $this->assertStringContainsString($requestId, $sent->getTextBody());
    }
}
