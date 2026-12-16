<?php

namespace Tests\Feature;

use App\Events\RcpDataChanged;
use App\Http\Middleware\CompanyMiddleware;
use App\Jobs\BulkWorkSessionCreator;
use App\Jobs\SendDelayed;
use App\Jobs\SendNow;
use App\Jobs\SendWorkClockAlert;
use App\Models\Event;
use App\Models\User;
use App\Models\WorkSession;
use App\Services\UserService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as Events;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RcpSynchronizationTest extends TestCase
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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Test company');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('supervisor_id')->nullable();
            $table->string('working_hours_regular')->default('stały planing');
            $table->unsignedInteger('working_hours_custom')->default(8);
            $table->string('working_hours_start_day')->default('poniedziałek');
            $table->string('working_hours_stop_day')->default('piątek');
            $table->timestamps();
        });
        foreach ([
            '2019_12_14_000001_create_personal_access_tokens_table',
            '2025_03_16_170215_create_events_table',
            '2025_03_16_170216_create_work_sessions_table',
            '2025_04_28_160416_create_leaves_table',
            '2025_10_12_144301_add_notes_to_work_sessions_table',
            '2025_11_11_181114_create_work_blocks_table',
            '2025_12_13_124810_add_task_id_to_work_sessions_table',
            '2026_01_17_145853_add_info_to_work_sessions_table',
            '2026_12_14_120000_create_read_revisions_table',
            '2026_12_16_130000_add_work_clock_auto_stop_to_work_sessions',
        ] as $migration) {
            (require database_path("migrations/$migration.php"))->up();
        }
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->string('event')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->text('properties')->nullable();
            $table->timestamps();
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('location');
            $table->unsignedBigInteger('location_id')->nullable();
        });
        DB::table('companies')->insert([['id' => 1], ['id' => 2]]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Administrator', 'company_id' => 1, 'role' => 'admin'],
            ['id' => 2, 'name' => 'Worker', 'company_id' => 1, 'role' => 'użytkownik'],
            ['id' => 3, 'name' => 'Other tenant', 'company_id' => 2, 'role' => 'admin'],
        ]);
        $this->withoutMiddleware([
            CompanyMiddleware::class,
            \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            \Laravel\Jetstream\Http\Middleware\AuthenticateSession::class,
            \Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);
        $this->actingAs(User::findOrFail(1));
        $this->withoutVite();
        $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('r', 40));
        Events::fake([RcpDataChanged::class]);
    }

    private function workSession(int $user = 2, int $company = 1, string $time = '08:00:00'): WorkSession
    {
        return DB::transaction(function () use ($user, $company, $time) {
            $start = Event::create(['user_id' => $user, 'company_id' => $company, 'time' => '2026-11-02 '.$time,
                'event_type' => 'start', 'device' => '', 'created_user_id' => $user]);

            return WorkSession::create(['user_id' => $user, 'company_id' => $company, 'event_start_id' => $start->id,
                'status' => 'W trakcie pracy', 'created_user_id' => $user]);
        });
    }

    private function snapshot(array $filters = []): string
    {
        return route('api.v1.rcp.work-session.snapshot', $filters + [
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30',
        ]);
    }

    public function test_cache_revalidates_under_the_same_scope_and_uses_stable_pagination(): void
    {
        $first = $this->workSession();
        $second = $this->workSession();
        $url = $this->snapshot(['limit' => 1]);
        $response = $this->getJson($url)->assertOk()->assertJsonPath('more', true);
        $this->assertStringContainsString('data-rcp-record="'.$second->id.'"', $response->json('table.0'));
        $this->assertStringContainsString('data-rcp-record="'.$first->id.'"',
            $this->getJson($this->snapshot(['limit' => 1, 'offset' => 1]))->assertOk()->assertJsonPath('more', false)->json('table.0'));
        $etag = $response->headers->get('ETag');
        $this->getJson($url, ['If-None-Match' => $etag])->assertStatus(304)
            ->assertHeader('X-Wibest-Context', $response->headers->get('X-Wibest-Context'));
        $second->update(['notes' => 'Changed from another device']);
        $this->assertStringContainsString('Changed from another device',
            $this->getJson($url, ['If-None-Match' => $etag])->assertOk()->json('table.0'));
        $second->delete();
        $this->assertStringContainsString('data-rcp-record="'.$first->id.'"',
            $this->getJson($url)->assertOk()->assertJsonPath('more', false)->json('table.0'));
    }

    public function test_only_committed_changes_advance_the_revision_and_notify_private_channels(): void
    {
        $session = $this->workSession();
        Events::assertDispatched(RcpDataChanged::class, function ($event) {
            $channels = array_map(fn ($channel) => $channel->name, $event->broadcastOn());

            return $channels === ['private-rcp.company.1', 'private-rcp.person.1.2']
                && array_keys($event->broadcastWith()) === ['change'];
        });
        Events::fake([RcpDataChanged::class]);
        $original = $this->getJson($this->snapshot())->assertOk()->json('revision');

        DB::beginTransaction();
        $session->update(['notes' => 'rolled back']);
        Events::assertNotDispatched(RcpDataChanged::class);
        DB::rollBack();
        Events::assertNotDispatched(RcpDataChanged::class);
        $this->getJson($this->snapshot())->assertOk()->assertJsonPath('revision', $original);

        $event = $session->eventStart;
        $event->update(['time' => '2026-11-02 09:00:00']);
        Events::assertDispatchedTimes(RcpDataChanged::class, 1);
        $this->assertNotSame($original, $this->getJson($this->snapshot())->assertOk()->json('revision'));
    }

    public function test_tenant_user_and_role_changes_do_not_reuse_an_old_scope(): void
    {
        $this->workSession(1);
        $this->workSession(2);
        $foreign = $this->workSession(3, 2);
        $admin = $this->getJson($this->snapshot())->assertOk()->assertJsonCount(2, 'table');
        $this->getJson($this->snapshot(['filter_user_id' => 3]))->assertOk()->assertJsonCount(0, 'table');
        $this->getJson(route('rcp.work-session.show', $foreign), ['X-Rcp-Preview' => '1'])->assertForbidden();

        $viewer = User::findOrFail(1);
        $viewer->update(['role' => 'użytkownik']);
        $this->actingAs($viewer);
        $this->mock(UserService::class)->shouldReceive('getByRoleAddEwiByFilterDate')->andReturn(collect());
        $employee = $this->getJson($this->snapshot(), ['If-None-Match' => $admin->headers->get('ETag')])
            ->assertOk()->assertJsonCount(1, 'table');
        $this->assertNotSame($admin->headers->get('X-Wibest-Context'), $employee->headers->get('X-Wibest-Context'));
        $this->getJson($this->snapshot(['filter_user_id' => 2]))->assertOk()->assertJsonCount(0, 'table');
    }

    public function test_unavailable_cache_falls_back_to_the_database(): void
    {
        $this->workSession();
        Cache::shouldReceive('get')->andThrow(new RuntimeException('Cache offline'));
        $this->getJson($this->snapshot())->assertOk()->assertJsonCount(1, 'table');
    }

    public function test_rendered_list_and_preview_share_the_authorized_snapshot(): void
    {
        $session = $this->workSession();
        $this->get(route('rcp.work-session.index', [
            'start_date' => '2026-11-01', 'end_date' => '2026-11-30',
        ]))->assertOk()->assertSee('data-rcp-list', false)->assertSee('data-rcp-record="'.$session->id.'"', false);
        $url = route('rcp.work-session.show', $session);
        $page = $this->get($url)->assertOk()->assertSee('data-rcp-preview', false);
        $headers = ['X-Rcp-Preview' => '1'];
        $fragment = $this->getJson($url, $headers)->assertOk();
        $this->assertStringContainsString('data-rcp-preview-start', $fragment->json('html'));
        $this->assertStringContainsString($fragment->headers->get('X-Wibest-Context'), $page->getContent());

        $this->put(route('rcp.work-session.update.note', $session), ['content' => 'Notatka testowa'])
            ->assertRedirect($url);
        $this->assertStringContainsString('Notatka testowa', $this->getJson($url, $headers)->assertOk()->json('html'));
        $this->delete(route('rcp.work-session.delete', $session))->assertRedirect(route('rcp.work-session.index'));
        $this->getJson($url, $headers)->assertNotFound();
    }

    public function test_bulk_creation_publishes_only_saved_sessions_and_retry_does_not_duplicate_them(): void
    {
        $url = $this->snapshot(['complete' => 1]);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'table');
        $job = new BulkWorkSessionCreator([
            'start_date' => '2026-11-02', 'end_date' => '2026-11-03',
            'start_time' => '08:00', 'end_time' => '16:00', 'night' => false,
            'user_ids' => [2, 3], 'holiday' => false, 'weekdays' => [1, 2],
        ], User::findOrFail(1), 'test-rcp-bulk');

        $job->handle();
        $report = Cache::get('test-rcp-bulk');
        $this->assertSame(2, $report['successful'], json_encode($report['failed_details'], JSON_UNESCAPED_UNICODE));
        $this->assertSame(2, $report['failed_count']);
        Events::assertDispatchedTimes(RcpDataChanged::class, 1);
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'table');

        $job->handle();
        $this->assertDatabaseCount('work_sessions', 2);
        Events::assertDispatchedTimes(RcpDataChanged::class, 1);
    }

    public function test_summary_excludes_time_from_the_employees_previous_company(): void
    {
        $this->workSession()->update(['status' => 'Praca zakończona', 'time_in_work' => '08:00:00']);
        $this->workSession(user: 2, company: 2)->update(['status' => 'Praca zakończona', 'time_in_work' => '03:00:00']);
        $this->actingAs(User::findOrFail(2));
        $this->getJson($this->snapshot(['start_date' => '2026-11-02', 'end_date' => '2026-11-02']))
            ->assertOk()->assertJsonCount(1, 'table')->assertJsonPath('summary.workedHours', '08h 00min 00s');
    }

    public function test_bearer_clock_writes_refresh_the_admin_list_and_apply_the_14_hour_limit(): void
    {
        Bus::fake([SendDelayed::class, SendNow::class, SendWorkClockAlert::class]);
        Http::preventStrayRequests();
        $url = $this->snapshot();
        $previous = $this->getJson($url)->assertOk()->assertJsonCount(0, 'table')->headers->get('ETag');
        $worker = User::findOrFail(2);
        $token = $worker->createToken('test-mobile')->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');

        $this->travelTo(\Carbon\Carbon::parse('2026-11-02 08:00:00'));
        $id = $this->postJson(route('api.work.start'), [], ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('saved', true)->json('work_session_id');
        Auth::forgetGuards();
        $this->postJson(route('api.work.start'), [], ['Authorization' => 'Bearer '.$token])->assertStatus(409);
        Auth::forgetGuards();
        $this->travel(25)->hours();
        $this->postJson(route('api.work.stop'), [], ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('work_session_id', $id)
            ->assertJsonPath('work_session_start_time', '14:00:00')->assertJsonPath('automatic', true);
        Events::assertDispatchedTimes(RcpDataChanged::class, 2);

        Auth::forgetGuards();
        $this->actingAs(User::findOrFail(1), 'web');
        $table = $this->getJson($url, ['If-None-Match' => $previous])->assertOk()->assertJsonCount(1, 'table')->json('table.0');
        $this->assertStringContainsString('14:00:00', $table);
        $this->assertStringContainsString('Praca zakończona', $table);
    }

    public function test_a_new_login_cannot_revalidate_the_previous_session_cache(): void
    {
        $url = $this->snapshot();
        $previous = $this->getJson($url)->assertOk();
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->getJson($url)->assertUnauthorized();

        $this->actingAs(User::findOrFail(1), 'web');
        $this->withCookie(config('session.cookie'), str_repeat('s', 40));
        $next = $this->getJson($url, ['If-None-Match' => $previous->headers->get('ETag')])->assertOk();
        $this->assertNotSame($previous->headers->get('X-Wibest-Context'), $next->headers->get('X-Wibest-Context'));
    }
}
