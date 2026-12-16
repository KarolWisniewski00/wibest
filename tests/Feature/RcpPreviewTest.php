<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\WorkSession;
use App\Services\WorkSessionClassification;
use Tests\TestCase;

class RcpPreviewTest extends TestCase
{
    private function workSession(bool $running = false): WorkSession
    {
        $user = (new User)->forceFill(['id' => 12, 'name' => 'Anna Testowa', 'role' => 'użytkownik', 'position' => 'Operator', 'overtime_task' => false]);
        $session = (new WorkSession)->forceFill(['id' => 6230, 'event_start_id' => 1, 'event_stop_id' => $running ? null : 2, 'status' => $running ? 'W trakcie pracy' : 'Praca zakończona', 'time_in_work' => $running ? null : '08:00:00', 'notes' => '<p>Notatka sesji</p>', 'created_at' => '2026-11-07 08:00:00', 'updated_at' => '2026-11-07 16:00:00']);
        $start = (new Event)->forceFill(['id' => 1, 'time' => '2026-11-07 08:00:00']); $start->setRelation('location', null);
        $stop = (new Event)->forceFill(['id' => 2, 'time' => '2026-11-07 16:00:00']); $stop->setRelation('location', null);
        $session->setRelation('user', $user); $session->setRelation('created_user', $user);
        $session->setRelation('eventStart', $start); $session->setRelation('eventStop', $running ? null : $stop); $session->setRelation('task', null);
        return $session;
    }

    private function render(WorkSession $session, string $role = 'admin', ?string $category = 'normal', bool $task = false): string
    {
        $this->mock(WorkSessionClassification::class)->shouldReceive('details')->andReturn(['category' => $category, 'planned' => 28800, 'daySeconds' => 28800]);
        return view('admin.rcp.partials.preview', ['work_session' => $session, 'role' => $role, 'logs' => collect(), 'under' => '', 'extra' => '', 'task' => $task])->render();
    }

    public function test_completed_preview_keeps_identity_time_notes_and_manager_actions(): void
    {
        $html = $this->render($this->workSession());
        $this->assertStringNotContainsString('data-rcp-preview-start', $html);
        foreach (['Anna Testowa', 'Operator', '07.11.2026', '08:00:00', '16:00:00', 'Norma dnia', 'Bilans dnia', 'Historia zmian', '<p>Notatka sesji</p>', route('rcp.work-session.edit', 6230), route('rcp.work-session.delete', 6230)] as $text) $this->assertStringContainsString($text, $html);
        $html = $this->render($this->workSession(), 'użytkownik');
        $this->assertStringNotContainsString(route('rcp.work-session.edit', 6230), $html);
        $this->assertStringNotContainsString(route('rcp.work-session.delete', 6230), $html);
    }

    public function test_running_preview_keeps_timer_stop_and_start_editing(): void
    {
        $session = $this->workSession(true);
        $startMillis = \Carbon\Carbon::parse($session->eventStart->time)->getTimestamp() * 1000;
        $html = $this->render($session, 'admin', 'in_progress');
        foreach (['Praca w toku', 'data-rcp-preview-start="'.$startMillis.'"', 'editing_start_time', route('rcp.work-session.stop', 6230)] as $text) $this->assertStringContainsString($text, $html);
        $this->assertStringNotContainsString(route('rcp.work-session.edit', 6230), $html);
    }

    public function test_night_and_missing_events_render_without_errors(): void
    {
        $session = $this->workSession();
        $session->eventStart->time = '2026-11-06 22:00:00';
        $session->eventStop->time = '2026-11-07 06:00:00';
        $html = $this->render($session, 'admin', 'overtime');
        $this->assertStringContainsString('Zmiana przez północ', $html);
        $this->assertStringContainsString('bg-indigo-300', $html);
        $session->setRelation('eventStart', null); $session->setRelation('eventStop', null);
        $html = $this->render($session, 'admin', null);
        $this->assertStringContainsString('Nieprawidłowa sesja', $html);
        $this->assertStringContainsString('Brak zdarzenia START', $html);
    }

    public function test_required_task_keeps_the_rich_text_submission(): void
    {
        $session = $this->workSession(); $session->user->overtime_task = true;
        $html = $this->render($session, 'admin', 'overtime', true);
        $this->assertStringContainsString(route('rcp.work-session.store.task', 6230), $html);
        $this->assertStringContainsString('name="content"', $html);
        $this->assertStringContainsString('data-rcp-editor', $html);
    }

    public function test_preview_uses_consistent_section_separators_and_mobile_safe_fix_button(): void
    {
        $session = $this->workSession();
        $html = $this->render($session);
        $this->assertStringContainsString('grid gap-6 border-t border-gray-100 pt-6 lg:grid-cols-2 dark:border-gray-700', $html);

        $html = view('admin.rcp.partials.time-tools', [
            'manager' => true,
            'under' => '00:30:00',
            'extra' => '',
            'stop' => $session->eventStop,
            'work_session' => $session,
            'running' => false,
            'start' => $session->eventStart,
            'complete' => true,
            'employee' => $session->user,
        ])->render();
        $this->assertStringContainsString('w-full max-w-full justify-center text-center !whitespace-normal md:w-auto md:!whitespace-nowrap', $html);
        $this->assertStringContainsString('shrink-0', $html);
    }

    public function test_locations_and_history_keep_details_and_escape_logged_markup(): void
    {
        $session = $this->workSession();
        $session->eventStart->setRelation('location', (new \App\Models\Location)->forceFill(['latitude' => 0, 'longitude' => 0, 'name' => 'Magazyn', 'address' => 'Adres START']));
        $html = $this->render($session);
        $this->assertStringContainsString('Magazyn', $html);
        $this->assertStringContainsString('Adres START', $html);
        $this->assertStringContainsString('maps.google.com/maps?q=0%2C0', $html);
        $log = (new \Spatie\Activitylog\Models\Activity)->forceFill(['subject_type' => Event::class, 'subject_id' => 1, 'created_at' => '2026-11-07 17:00:00', 'properties' => ['old' => ['note' => 'Poprzednia treść'], 'attributes' => ['note' => '<script>test</script>']]]);
        $log->setRelation('causer', null);
        $html = view('admin.rcp.partials.history', ['work_session' => $session, 'logs' => collect([$log])])->render();
        $this->assertStringContainsString('Zmieniono zdarzenie START', $html);
        $this->assertStringContainsString('07.11.2026 17:00 · System', $html);
        $this->assertStringContainsString('Utworzono sesję RCP', $html);
        $this->assertStringContainsString('Poprzednia treść', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_task_section_is_hidden_without_requirement_and_shows_existing_required_task(): void
    {
        $session = $this->workSession();
        $this->assertStringNotContainsString('>Zadanie</h2>', $this->render($session));
        $session->user->overtime_task = true;
        $this->assertStringNotContainsString('>Zadanie</h2>', $this->render($session));
        $event = (new Event)->forceFill(['id' => 3, 'status' => 'oczekujące', 'note' => 'Opis zadania', 'time' => '2026-11-07 17:00:00']);
        $session->setRelation('task', $event);
        $html = $this->render($session);
        $this->assertStringContainsString('Opis zadania', $html);
        $this->assertStringContainsString('>Zadanie</h2>', $html);
        $session->user->overtime_task = false;
        $this->assertStringNotContainsString('>Zadanie</h2>', $this->render($session, 'admin', 'overtime', true));
    }

    public function test_history_hides_empty_unchanged_and_timestamp_fields_but_keeps_clearing_and_zero(): void
    {
        $session = $this->workSession();
        $log = (new \Spatie\Activitylog\Models\Activity)->forceFill(['subject_type' => WorkSession::class, 'subject_id' => 6230, 'event' => 'updated', 'created_at' => '2026-11-07 17:00:00', 'properties' => [
            'old' => ['status' => 'Praca zakończona', 'notes' => 'Usunięta notatka', 'empty_field' => null, 'time_in_work' => '08:00:00', 'user_id' => 12],
            'attributes' => ['status' => 'Praca zakończona', 'notes' => null, 'empty_field' => '', 'time_in_work' => 0, 'user_id' => '12', 'updated_at' => '2026-11-07 17:00:00'],
        ]]);
        $log->setRelation('causer', null);
        $html = view('admin.rcp.partials.history', ['work_session' => $session, 'logs' => collect([$log])])->render();
        $this->assertStringContainsString('border-green-200', $html);
        $this->assertStringNotContainsString('Status:', $html);
        $this->assertStringNotContainsString('empty_field', $html);
        $this->assertStringNotContainsString('Pracownik (ID)', $html);
        $this->assertStringNotContainsString('updated_at', $html);
        $this->assertStringContainsString('Usunięta notatka → —', $html);
        $this->assertStringContainsString('08:00:00 → 0', $html);
    }
}
