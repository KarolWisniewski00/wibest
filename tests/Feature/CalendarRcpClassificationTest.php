<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Models\WorkSession;
use App\Repositories\WorkSessionRepository;
use App\Services\Objects\WorkSessionReadQuery;
use App\Services\WorkSessionClassification;
use Carbon\Carbon;
use Tests\TestCase;

class CalendarRcpClassificationTest extends TestCase
{
    public function test_month_classification_reuses_daily_totals_for_all_three_categories(): void
    {
        $planning = $this->mock(WorkSessionRepository::class);
        $planning->shouldReceive('plannedSecondsForData')->times(3)->andReturn(28800);
        $sessions = $this->mock(WorkSessionReadQuery::class);
        $sessions->shouldReceive('dailyTotals')->once()->andReturn(collect([
            (object) ['work_date' => '2026-10-19', 'seconds' => 25000],
            (object) ['work_date' => '2026-10-20', 'seconds' => 28800],
            (object) ['work_date' => '2026-10-21', 'seconds' => 33000],
        ]));
        $user = (new User)->forceFill(['id' => 1, 'company_id' => 7, 'working_hours_regular' => 'stały planing', 'working_hours_custom' => 8, 'overtime' => true, 'overtime_threshold' => 15]);
        $classification = app(WorkSessionClassification::class);
        $classification->prime($user, Carbon::parse('2026-10-01'), Carbon::parse('2026-10-31'));
        foreach (['2026-10-19' => 'under', '2026-10-20' => 'normal', '2026-10-21' => 'overtime'] as $date => $expected) {
            $session = (new WorkSession)->forceFill(['company_id' => 7, 'status' => 'Praca zakończona']);
            $session->setRelation('user', $user);
            $session->setRelation('eventStart', (new Event)->forceFill(['time' => $date.' 08:00:00']));
            $session->setRelation('eventStop', (new Event)->forceFill(['time' => $date.' 16:00:00']));
            $this->assertSame($expected, $classification->details($session)['category']);
            $this->assertSame($expected, $classification->details($session)['category']);
        }
    }
}
