<?php

namespace Tests\Feature;

use App\Events\WorkSessionStatusChanged;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class RcpBroadcastingTest extends TestCase
{
    public function test_work_session_event_is_immediate_private_and_dispatched_after_commit(): void
    {
        $event = new WorkSessionStatusChanged(
            userId: 15,
            workSessionId: 91,
            status: 'W trakcie pracy',
            startTime: '2026-12-02T08:00:00+01:00',
        );

        $this->assertInstanceOf(ShouldBroadcastNow::class, $event);
        $this->assertInstanceOf(ShouldDispatchAfterCommit::class, $event);
        $this->assertTrue(method_exists($event, 'dontBroadcastToCurrentUser'));
        $this->assertSame('work-session.updated', $event->broadcastAs());

        $request = Request::create('/');
        $request->headers->set('X-Socket-ID', '123.456');
        $this->app->instance('request', $request);
        $event->dontBroadcastToCurrentUser();
        $this->assertSame('123.456', $event->socket);

        $channels = $event->broadcastOn();
        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertSame('private-user.15', $channels[0]->name);
        $this->assertSame(15, $event->broadcastWith()['user_id']);
    }

    public function test_private_user_channel_can_only_be_authorized_for_its_owner(): void
    {
        $authorizer = Broadcast::getChannels()->get('user.{id}');
        $user = (new User())->forceFill(['id' => 15]);

        $this->assertIsCallable($authorizer);
        $this->assertTrue($authorizer($user, '15'));
        $this->assertFalse($authorizer($user, '16'));
    }
}
