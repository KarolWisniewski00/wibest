<?php

namespace Tests\Feature;

use App\Models\User;
use App\View\PlanningDemo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PublicPlanningPageTest extends TestCase
{
    public function test_month_navigation_handles_days_without_a_shift(): void
    {
        config(['database.default' => 'planning-demo-unavailable']);
        foreach (range(1, 12) as $month) {
            $this->get(route('module.planning', ['month' => sprintf('2026-%02d', $month)]))
                ->assertOk()
                ->assertSee('+00:08:00');
        }
    }

    public function test_guest_can_view_the_schedule_without_links_to_employee_records(): void
    {
        config(['database.default' => 'planning-demo-unavailable']);

        $this->get(route('module.planning'))
            ->assertOk()
            ->assertSee('Tygodniowy grafik zespołu')
            ->assertSeeInOrder(['Anna Kowalska', 'Tomasz Nowak', 'Michał Zieliński', 'Karolina Wójcik'])
            ->assertSee('Stały plan pracy')
            ->assertSee('Zmienny plan pracy')
            ->assertSee('Bilans dnia')
            ->assertSee('+00:08:00')
            ->assertSee(route('register'))
            ->assertDontSee('/dashboard/calendar/work-schedule')
            ->assertDontSee('wire:model.live');
    }

    public function test_admin_schedule_row_still_links_to_shift_and_create_actions(): void
    {
        [$days, $users] = PlanningDemo::week();
        $user = new class extends User {
            public function getToday(?Carbon $day = null, ?int $companyScope = null)
            {
                return null;
            }
        };
        $user->forceFill((array) $users[1]);
        foreach (array_values($user->objs) as $index => $block) {
            $block->forceFill(['id' => 17 + $index]);
        }
        $shift = $user->objs[$days->keys()->first()];
        View::share('role', 'admin');

        $row = Blade::render('<x-row-planing :user="$user" />', ['user' => $user]);

        $this->assertStringContainsString(route('calendar.work-schedule.edit', $shift), $row);
        $this->assertStringContainsString(route('calendar.work-schedule.create.user', [$user->id, '18.11.26']), $row);
    }
}
