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

    public function test_rcp_change_channels_require_company_membership_and_the_matching_scope(): void
    {
        $channels = Broadcast::getChannels();
        $company = $channels->get('rcp.company.{company}');
        $personal = $channels->get('rcp.person.{company}.{id}');
        $manager = (new User())->forceFill(['id' => 1, 'company_id' => 8, 'role' => 'menedżer']);
        $worker = (new User())->forceFill(['id' => 2, 'company_id' => 8, 'role' => 'użytkownik']);

        $this->assertTrue($company($manager, '8'));
        $this->assertFalse($company($manager, '9'));
        $this->assertFalse($company($worker, '8'));
        $this->assertTrue($personal($worker, '8', '2'));
        $this->assertFalse($personal($worker, '8', '1'));
        $this->assertFalse($personal($worker, '9', '2'));
    }
}
