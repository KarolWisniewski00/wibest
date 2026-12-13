<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Location;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class EventPreviewTest extends TestCase
{
    private function event(string $type = 'start'): Event
    {
        $event = (new Event)->forceFill(['id' => 12477, 'event_type' => $type, 'time' => '2026-11-07 08:15:00', 'created_at' => '2026-11-07 08:15:00', 'note' => $type === 'task' ? '<p>Opis zadania</p>' : null, 'status' => $type === 'task' ? 'oczekujące' : null]);
        $user = (new User)->forceFill(['id' => 38, 'name' => 'Anna Testowa', 'role' => 'użytkownik', 'position' => 'Operator']);
        $event->setRelation('user', $user); $event->setRelation('created_user', $user); $event->setRelation('location', null);
        return $event;
    }

    private function preview(Event $event, string $role = 'admin', $logs = null): string
    {
        return view('admin.events.partials.preview', ['event' => $event, 'role' => $role, 'logs' => $logs ?? collect()])->render();
    }

    public function test_start_and_stop_preserve_time_identity_maps_and_widget_filter(): void
    {
        foreach (['start' => 'START', 'stop' => 'STOP'] as $type => $label) {
            $event = $this->event($type);
            $event->setRelation('location', (new Location)->forceFill(['latitude' => 0, 'longitude' => 0, 'name' => ' Widget ', 'address' => 'Adres testowy']));
            $html = $this->preview($event);
            foreach (['Zdarzenie '.$label.' nr 12477', '08:15:00', '07.11.2026', 'Anna Testowa', 'Operator', 'Adres testowy', 'maps.google.com/maps?q=0%2C0', 'Utworzono zdarzenie '.$label] as $text) $this->assertStringContainsString($text, $html);
            $this->assertStringNotContainsString('Widget', $html);
            $this->assertStringNotContainsString('Akceptuj', $html);
        }
    }

    public function test_task_actions_follow_existing_role_and_status_rules(): void
    {
        $event = $this->event('task');
        $html = $this->preview($event);
        $this->assertStringContainsString('<p>Opis zadania</p>', $html);
        $this->assertStringContainsString(route('rcp.event.accept', $event), $html);
        $this->assertStringContainsString(route('rcp.event.reject', $event), $html);
        $this->assertStringNotContainsString('maps.google.com', $html);
        $html = $this->preview($event, 'użytkownik');
        $this->assertStringNotContainsString('Akceptuj', $html); $this->assertStringNotContainsString('Odrzuć', $html);
        $event->status = 'zaakceptowane';
        $html = $this->preview($event);
        $this->assertStringNotContainsString('Akceptuj', $html); $this->assertStringContainsString('Odrzuć', $html);
    }

    public function test_history_hides_empty_and_unchanged_fields_and_escapes_values(): void
    {
        $event = $this->event('task');
        $log = (new Activity)->forceFill(['subject_type' => Event::class, 'subject_id' => 12477, 'event' => 'updated', 'created_at' => '2026-11-07 09:00:00', 'properties' => ['old' => ['note' => 'Poprzednia treść', 'user_id' => 38, 'empty_field' => null], 'attributes' => ['note' => '<script>test</script>', 'user_id' => '38', 'empty_field' => '']]]);
        $log->setRelation('causer', null);
        $html = $this->preview($event, 'admin', collect([$log]));
        foreach (['Zmieniono zadanie', '07.11.2026 09:00 · System', 'border-green-200', '&lt;script&gt;', 'Utworzono zadanie'] as $text) $this->assertStringContainsString($text, $html);
        $this->assertStringNotContainsString('<script>test</script>', $html);
        $this->assertStringNotContainsString('empty_field', $html);
        $this->assertStringNotContainsString('Pracownik (ID)', $html);
    }
}
