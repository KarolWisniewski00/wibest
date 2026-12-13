<?php

namespace Tests\Feature;

use App\Livewire\CalendarFromToAuto;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LeaveRangeCalendarTest extends TestCase
{
    public function test_month_reads_are_batched_and_keep_occupancy_and_edit_exclusion(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function ($t) { $t->id(); $t->string('name'); $t->string('role'); $t->string('working_hours_regular')->nullable(); });
        Schema::create('leaves', function ($t) { $t->id(); $t->integer('user_id'); $t->date('start_date'); $t->date('end_date'); $t->string('status'); $t->string('type'); });
        Schema::create('events', function ($t) { $t->id(); $t->dateTime('time'); });
        Schema::create('work_sessions', function ($t) { $t->id(); $t->integer('user_id'); $t->integer('event_start_id'); $t->integer('event_stop_id'); $t->integer('time_in_work'); });
        DB::table('users')->insert(['id' => 1, 'name' => 'Test', 'role' => 'użytkownik']);
        DB::table('leaves')->insert([
            ['id' => 1, 'user_id' => 1, 'start_date' => '2026-10-26', 'end_date' => '2026-11-02', 'status' => 'zaakceptowane', 'type' => 'urlop wypoczynkowy'],
            ['id' => 2, 'user_id' => 1, 'start_date' => '2026-10-12', 'end_date' => '2026-10-12', 'status' => 'oczekujące', 'type' => 'urlop wypoczynkowy'],
            ['id' => 3, 'user_id' => 2, 'start_date' => '2026-10-13', 'end_date' => '2026-10-13', 'status' => 'zaakceptowane', 'type' => 'urlop wypoczynkowy'],
        ]);
        DB::table('events')->insert([['id' => 1, 'time' => '2026-10-20 22:00:00'], ['id' => 2, 'time' => '2026-10-21 06:00:00']]);
        DB::table('work_sessions')->insert(['id' => 1, 'user_id' => 1, 'event_start_id' => 1, 'event_stop_id' => 2, 'time_in_work' => 28800]);
        $calendar = new CalendarFromToAuto;
        $calendar->currentMonth = Carbon::parse('2026-10-01');
        $calendar->userId = 1;
        $calendar->leave = true;
        $calendar->immediateRange = true;
        DB::enableQueryLog(); DB::flushQueryLog();
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertLessThanOrEqual(5, count(DB::getQueryLog()));
        $this->assertSame('urlop wypoczynkowy', $days['2026-10-26']['leave']);
        $this->assertNull($days['2026-10-12']['leave']);
        $this->assertNull($days['2026-10-13']['leave']);
        $this->assertTrue($days['2026-10-20']['rcp']->night);
        $this->assertNotNull($days['2026-10-21']['rcp']);
        $calendar->leaveId = 1;
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertNull($days['2026-10-26']['leave']);
        \Livewire\Livewire::test(CalendarFromToAuto::class, [
            'userId' => 1, 'type' => 'first', 'leave' => true, 'immediateRange' => true,
            'startDate' => '2026-10-26', 'endDate' => '2026-11-02', 'currentMonth' => '01.10.2026',
        ])->assertSeeHtml('x-on:click="pick(')->assertSeeHtml('x-bind:class="dayClass(');

        $calendar->leave = false;
        $calendar->leaveId = null;
        $calendar->work_session = true;
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertSame('urlop wypoczynkowy', $days['2026-10-26']['leave']);
        $this->assertTrue($days['2026-10-20']['rcp']->night);
        $html = \Livewire\Livewire::test(CalendarFromToAuto::class, [
            'userId' => 1, 'type' => 'first', 'work_session' => true, 'immediateRange' => true,
            'startDate' => '2026-10-26', 'endDate' => '2026-11-02', 'currentMonth' => '01.10.2026',
        ])->html();
        $this->assertMatchesRegularExpression('/<button[^>]*wire:key="day-2026-10-20"(?:(?!<\/button>)[\s\S])*?<\/button>/', $html);
        preg_match('/<button[^>]*wire:key="day-2026-10-20"[^>]*>/', $html, $nightButton);
        $this->assertStringNotContainsString('disabled', $nightButton[0]);
        preg_match('/<button[^>]*wire:key="day-2026-10-26"[^>]*>/', $html, $leaveButton);
        $this->assertStringContainsString('disabled', $leaveButton[0]);

        $calendar->workSessionId = 1;
        $calendar->calendar = 'single';
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertNull($days['2026-10-20']['rcp']);
        $this->assertNull($days['2026-10-21']['rcp']);
        $this->assertSame('urlop wypoczynkowy', $days['2026-10-26']['leave']);

        Schema::create('work_blocks', function ($t) { $t->id(); $t->integer('user_id'); $t->string('type'); $t->dateTime('starts_at'); $t->dateTime('ends_at'); });
        DB::table('users')->where('id', 1)->update(['working_hours_regular' => 'zmienny planing']);
        DB::table('work_blocks')->insert([
            ['id' => 1, 'user_id' => 1, 'type' => 'work', 'starts_at' => '2026-10-22 08:00:00', 'ends_at' => '2026-10-22 16:00:00'],
            ['id' => 2, 'user_id' => 1, 'type' => 'night', 'starts_at' => '2026-10-23 22:00:00', 'ends_at' => '2026-10-24 06:00:00'],
            ['id' => 3, 'user_id' => 1, 'type' => 'work', 'starts_at' => '2026-10-24 08:00:00', 'ends_at' => '2026-10-24 16:00:00'],
        ]);
        $calendar->work_session = false;
        $calendar->work_block = true;
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertSame('work', $days['2026-10-22']['work_block']);
        $this->assertSame('night', $days['2026-10-23']['work_block']);
        $this->assertSame('work', $days['2026-10-24']['work_block']);
        $calendar->workBlockId = 1;
        $days = $calendar->getWeeks()->flatten(1)->keyBy(fn ($day) => $day['date']->toDateString());
        $this->assertNull($days['2026-10-22']['work_block']);
        $html = \Livewire\Livewire::test(CalendarFromToAuto::class, [
            'userId' => 1, 'type' => 'first', 'work_block' => true, 'immediateRange' => true,
            'startDate' => '2026-10-22', 'endDate' => '2026-10-22', 'currentMonth' => '01.10.2026',
        ])->html();
        $this->assertStringContainsString('ZMI', $html);
        preg_match('/<button[^>]*wire:key="day-2026-10-22"[^>]*>/', $html, $workButton);
        $this->assertStringContainsString('disabled', $workButton[0]);

        $calendar->multi = true;
        DB::flushQueryLog();
        $days = $calendar->getWeeks()->flatten(1);
        $this->assertLessThanOrEqual(1, count(DB::getQueryLog()));
        $this->assertTrue($days->every(fn ($day) => $day['rcp'] === null && $day['leave'] === null));
    }
}
