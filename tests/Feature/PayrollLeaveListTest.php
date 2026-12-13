<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PayrollLeaveListTest extends TestCase
{
    public function test_settlement_leave_list_matches_pending_list_responsive_presentation(): void
    {
        $user = (new User)->forceFill(['id' => 12, 'name' => 'Anna Testowa', 'position' => 'Operator']);
        $leaves = [[
            'id' => 42,
            'type' => 'Urlop wypoczynkowy',
            'status' => 'zaakceptowane',
            'start' => '2026-12-01',
            'end' => '2026-12-03',
            'days' => 3,
            'working_days' => 2,
            'non_working_days' => 1,
        ]];

        $html = view('admin.payroll.leave-list', compact('user', 'leaves'))->render();

        foreach (['data-leave-record', 'leave-table-separated', 'block md:hidden', 'hidden md:table', 'Anna Testowa', 'zaakceptowane', '3 dni', '2 robocze', '1 wolne', '01.12 - 03.12'] as $value) {
            $this->assertStringContainsString($value, $html);
        }
    }

    public function test_settlement_leave_list_supports_older_saved_reports_without_day_counts(): void
    {
        $user = (new User)->forceFill(['id' => 12, 'name' => 'Anna Testowa', 'position' => 'Operator']);
        $leaves = [[
            'id' => 43,
            'type' => 'Urlop wypoczynkowy',
            'status' => 'zrealizowane',
            'start' => '2026-11-30',
            'end' => '2026-11-30',
        ]];

        $html = view('admin.payroll.leave-list', compact('user', 'leaves'))->render();

        $this->assertStringContainsString('zrealizowane', $html);
        $this->assertStringContainsString('30.11', $html);
    }
}
