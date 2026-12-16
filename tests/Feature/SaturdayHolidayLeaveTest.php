<?php

namespace Tests\Feature;

use App\Jobs\SendSaturdayHolidayReminders;
use App\Livewire\EditLeaveWizard;
use App\Livewire\LeaveWizard;
use App\Livewire\LeaveWizardUser;
use App\Mail\SaturdayHolidayReminder;
use App\Models\Leave;
use App\Models\User;
use App\Services\SaturdayHolidayLeave;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class SaturdayHolidayLeaveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('companies', fn (Blueprint $table) => $table->id());
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('role');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('supervisor_id')->nullable();
            $table->string('working_hours_regular')->nullable();
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('event_type');
            $table->dateTime('time');
        });
        Schema::create('work_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('event_start_id')->nullable();
            $table->unsignedBigInteger('event_stop_id')->nullable();
            $table->string('status');
        });
        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('created_user_id')->nullable();
            $table->string('type');
            $table->enum('status', ['oczekujące', 'zaakceptowane', 'odrzucone', 'zablokowane', 'zrealizowane', 'anulowane', 'odblokowane'])
                ->default('oczekujące');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('note')->nullable();
            $table->timestamps();
        });
        app('migration.repository')->createRepository();
        app('migrator')->run(array_map(fn (string $file) => database_path('migrations/'.$file), [
            '2025_11_18_204720_add_columns_to_leaves_table.php',
            '2025_11_25_184813_create_sent_messages_table.php',
            '2026_04_09_183846_create_activity_log_table.php',
            '2026_04_09_183847_add_event_column_to_activity_log_table.php',
            '2026_04_09_183848_add_batch_uuid_column_to_activity_log_table.php',
            '2026_12_16_120000_add_saturday_holiday_leave_tracking.php',
        ]));

        DB::table('companies')->insert(['id' => 1]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Pracownik', 'email' => 'worker@example.test', 'role' => 'użytkownik', 'company_id' => 1, 'supervisor_id' => 2],
            ['id' => 2, 'name' => 'Przełożony', 'email' => '', 'role' => 'menedżer', 'company_id' => 1, 'supervisor_id' => null],
        ]);
        Mail::fake();
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
    }

    public function test_dashboard_link_opens_step_three_and_only_the_system_sets_the_note(): void
    {
        $worker = User::findOrFail(1);
        $this->actingAs($worker);
        $holiday = SaturdayHolidayLeave::inMonth('2026-12');
        $card = Blade::render('<x-leave.saturday-holiday-card :holiday="$holiday" />', compact('holiday'));
        $this->assertStringContainsString('saturday_holiday=2026-12-26', $card);
        $this->assertStringContainsString('31.12.2026', $card);
        $this->assertStringContainsString('🗓️', $card);

        $wizard = Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
            ->assertSet('activeStep', 2)
            ->assertSet('state.manager_id', 2)
            ->assertSet('state.type', SaturdayHolidayLeave::TYPE)
            ->assertSee('Boże Narodzenie (drugi dzień)')
            ->assertDontSeeHtml('type="month"')
            ->assertDontSeeHtml('max-w-xl')
            ->assertDontSee('Następny miesiąc');

        $wizard->set('state.holiday_month', '2027-01')
            ->set('state.start_time', '2027-01-04')
            ->set('state.end_time', '2027-01-04')
            ->call('save')
            ->assertHasErrors('state.start_time');

        $wizard->set('state.start_time', '2026-12-28')
            ->set('state.end_time', '2026-12-29')
            ->call('save')
            ->assertHasErrors(['state.end_time' => 'same']);

        $wizard->set('state.end_time', '2026-12-28')
            ->set('state.note', 'Notatka z przeglądarki')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leaves', [
            'user_id' => 1, 'manager_id' => 2, 'start_date' => '2026-12-28', 'end_date' => '2026-12-28',
            'saturday_holiday_date' => '2026-12-26', 'note' => SaturdayHolidayLeave::note($holiday),
        ]);
        $this->assertTrue(SaturdayHolidayLeave::requested($worker, $holiday));
        $card = Blade::render('<x-leave.saturday-holiday-card :holiday="$holiday" />', compact('holiday'));
        $this->assertStringContainsString('text-xs font-semibold text-yellow-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1">Oczekujący', $card);
        $this->assertStringContainsString('text-xs font-semibold text-green-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1', $card);
        $this->assertStringContainsString('Wniosek już złożony', $card);

        Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
            ->assertSet('activeStep', 1)
            ->assertSee('Oczekujący')
            ->assertSeeHtml('cursor-not-allowed border-gray-200/50')
            ->assertSeeHtml('class="opacity-50"')
            ->assertSeeHtml('id="wolne-za-swieto-w-sobote" value="wolne za święto w sobotę" class="sr-only peer" disabled')
            ->call('setStep', 2)
            ->assertHasErrors('state.type')
            ->set('state.start_time', '2026-12-30')
            ->set('state.end_time', '2026-12-30')
            ->call('save')
            ->assertHasErrors('state.type');
        $this->assertDatabaseCount('leaves', 1);

        Livewire::test(EditLeaveWizard::class, ['leaveId' => DB::table('leaves')->value('id')])
            ->assertSee('Boże Narodzenie (drugi dzień)')
            ->set('state.start_time', '2026-12-29')
            ->set('state.end_time', '2026-12-29')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('leaves', [
            'start_date' => '2026-12-29', 'saturday_holiday_date' => '2026-12-26', 'note' => SaturdayHolidayLeave::note($holiday),
        ]);
        DB::table('leaves')->update(['status' => 'zaakceptowane']);
        $card = Blade::render('<x-leave.saturday-holiday-card :holiday="$holiday" />', compact('holiday'));
        $this->assertStringContainsString('Zaakceptowany', $card);
        $this->assertStringNotContainsString('Oczekujący', $card);
        foreach (['zaakceptowane' => 'Zaakceptowany', 'zrealizowane' => 'Zrealizowany'] as $status => $label) {
            DB::table('leaves')->update(['status' => $status]);
            Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
                ->assertSet('activeStep', 1)
                ->assertSee($label)
                ->assertSeeHtml('text-green-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1')
                ->assertSeeHtml('id="wolne-za-swieto-w-sobote" value="wolne za święto w sobotę" class="sr-only peer" disabled');
        }
    }

    public function test_form_on_behalf_of_an_employee_uses_the_open_settlement_month(): void
    {
        $this->actingAs(User::findOrFail(2));
        Livewire::test(LeaveWizardUser::class)
            ->set('state.user_id', 1)
            ->call('setStep', 1)
            ->assertSee('Dostępny do odbioru')
            ->assertSeeHtml('text-green-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1')
            ->assertDontSeeHtml('id="wolne-za-swieto-w-sobote" value="wolne za święto w sobotę" class="sr-only peer" disabled')
            ->set('state.type', SaturdayHolidayLeave::TYPE)
            ->call('setStep', 2)
            ->assertSee('Boże Narodzenie (drugi dzień)')
            ->set('state.holiday_month', '2026-08')
            ->assertDontSee('Wniebowzięcie Najświętszej Maryi Panny')
            ->set('state.start_time', '2026-08-14')
            ->set('state.end_time', '2026-08-14')
            ->call('save')
            ->assertHasErrors('state.start_time')
            ->set('state.start_time', '2026-12-28')
            ->set('state.end_time', '2026-12-28')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('leaves', ['user_id' => 1, 'saturday_holiday_date' => '2026-12-26']);
    }

    public function test_only_an_unreviewed_saturday_holiday_request_for_the_selected_employee_blocks_a_new_one(): void
    {
        $unreviewed = [
            'company_id' => 1, 'type' => SaturdayHolidayLeave::TYPE,
            'start_date' => '2026-08-14', 'end_date' => '2026-08-14', 'saturday_holiday_date' => '2026-08-15',
        ];
        $employeeRequest = DB::table('leaves')->insertGetId($unreviewed + ['user_id' => 1]);
        DB::table('leaves')->insert($unreviewed + ['user_id' => 2]);
        $vacation = DB::table('leaves')->insertGetId([
            'company_id' => 1, 'user_id' => 1, 'type' => 'urlop wypoczynkowy',
            'start_date' => '2026-12-03', 'end_date' => '2026-12-03',
        ]);

        $this->actingAs(User::findOrFail(1));
        Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
            ->assertSet('activeStep', 1)
            ->assertSee('Oczekujący')
            ->assertSeeHtml('text-yellow-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1')
            ->assertSeeHtml('id="wolne-za-swieto-w-sobote" value="wolne za święto w sobotę" class="sr-only peer" disabled')
            ->assertDontSeeHtml('wire:key="day-')
            ->set('state.start_time', '2026-12-28')
            ->set('state.end_time', '2026-12-28')
            ->call('save')
            ->assertHasErrors('state.type')
            ->assertSee('Wcześniejszy wniosek o wolne za święto w sobotę oczekuje na rozpatrzenie.');

        $this->actingAs(User::findOrFail(2));
        $wizard = Livewire::test(LeaveWizardUser::class)
            ->set('state.user_id', 1)
            ->call('setStep', 1)
            ->set('state.type', SaturdayHolidayLeave::TYPE)
            ->call('setStep', 2)
            ->assertSet('activeStep', 1)
            ->assertHasErrors('state.type');
        DB::table('leaves')->where('id', $employeeRequest)->update(['status' => 'odblokowane']);
        $wizard->set('state.start_time', '2026-12-28')
            ->set('state.end_time', '2026-12-28')
            ->call('save')
            ->assertHasErrors('state.type');

        DB::table('leaves')->where('id', $employeeRequest)->update(['status' => 'anulowane']);
        $wizard->call('$refresh')
            ->assertSee('Dostępny do odbioru')
            ->call('setStep', 2)
            ->assertSet('activeStep', 2)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('leaves', ['user_id' => 1, 'saturday_holiday_date' => '2026-12-26']);
        $this->assertDatabaseHas('leaves', ['id' => $vacation, 'status' => 'oczekujące']);
    }

    public function test_a_cancelled_rejected_or_blocked_holiday_request_can_be_replaced(): void
    {
        $worker = User::findOrFail(1);
        $this->actingAs($worker);
        $holiday = SaturdayHolidayLeave::inMonth('2026-12');
        $oldRequest = DB::table('leaves')->insertGetId([
            'user_id' => 1, 'company_id' => 1, 'type' => SaturdayHolidayLeave::TYPE,
            'start_date' => '2026-12-28', 'end_date' => '2026-12-28', 'saturday_holiday_date' => '2026-12-26',
        ]);

        foreach (['anulowane', 'odrzucone', 'zablokowane'] as $status) {
            DB::table('leaves')->where('id', $oldRequest)->update(['status' => $status]);
            $this->assertFalse(SaturdayHolidayLeave::requested($worker, $holiday));
            Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
                ->assertDontSeeHtml('type="submit" disabled')
                ->set('state.start_time', '2026-12-29')
                ->set('state.end_time', '2026-12-29')
                ->call('save')
                ->assertHasNoErrors();
            $this->assertDatabaseHas('leaves', ['user_id' => 1, 'saturday_holiday_date' => '2026-12-26', 'start_date' => '2026-12-29']);

            DB::table('leaves')->where('id', '!=', $oldRequest)->update(['status' => 'zaakceptowane']);
            $previous = Leave::withoutEvents(fn () => Leave::findOrFail($oldRequest));
            $previous->status = 'zaakceptowane';
            $this->assertFalse(SaturdayHolidayLeave::approve($previous));
            $this->assertDatabaseHas('leaves', ['id' => $oldRequest, 'status' => $status]);
            DB::table('leaves')->where('id', '!=', $oldRequest)->delete();
        }
    }

    public function test_the_next_period_is_locked_until_its_first_day_even_from_an_old_link(): void
    {
        $this->actingAs(User::findOrFail(1));
        $this->travelTo(now()->setDate(2027, 1, 1));
        $card = Blade::render('<x-leave.saturday-holiday-card />');
        $this->assertStringNotContainsString('Wolne za święto w sobotę', $card);

        $wizard = Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
            ->assertSet('activeStep', 1)
            ->assertSee('Dostępny od')
            ->assertSee('01.05.2027')
            ->assertSeeHtml('text-yellow-300 uppercase tracking-widest transition ease-in-out duration-150 whitespace-normal mt-1')
            ->assertSeeHtml('id="wolne-za-swieto-w-sobote" value="wolne za święto w sobotę" class="sr-only peer" disabled')
            ->assertDontSeeHtml('wire:key="day-');

        $wizard->set('state.start_time', '2026-12-28')
            ->set('state.end_time', '2026-12-28')
            ->call('save')
            ->assertHasErrors('state.type');

        $this->travelTo(now()->setDate(2027, 4, 30));
        $wizard->set('state.start_time', '2027-05-04')
            ->set('state.end_time', '2027-05-04')
            ->call('save')
            ->assertHasErrors('state.type');
        $this->assertDatabaseCount('leaves', 0);

        $this->travelTo(now()->setDate(2027, 5, 1)->startOfDay());
        $wizard->call('$refresh')
            ->assertSee('Dostępny do odbioru')
            ->call('setStep', 2)
            ->assertSee('maj 2027')
            ->assertSeeHtml('wire:key="day-2027-05-04"')
            ->assertDontSeeHtml('type="submit" disabled')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('leaves', ['user_id' => 1, 'saturday_holiday_date' => '2027-05-01', 'start_date' => '2027-05-04']);
    }

    public function test_dashboard_and_my_requests_card_shows_from_one_week_before_the_period_through_its_last_day(): void
    {
        $this->actingAs(User::findOrFail(1));
        $card = '<x-leave.saturday-holiday-card />';

        $this->travelTo(now()->setDate(2027, 4, 23));
        $this->assertStringNotContainsString('Wolne za święto w sobotę', Blade::render($card));

        $this->travelTo(now()->setDate(2027, 4, 24)->startOfDay());
        $preview = Blade::render($card);
        $this->assertStringContainsString('Wniosek zablokowany', $preview);
        $this->assertStringContainsString('01.05.2027', $preview);
        $this->assertStringNotContainsString('saturday_holiday=', $preview);

        $this->travelTo(now()->setDate(2027, 5, 1)->startOfDay());
        $this->assertStringContainsString('saturday_holiday=2027-05-01', Blade::render($card));

        $this->travelTo(now()->setDate(2027, 5, 31)->endOfDay());
        $this->assertStringContainsString('saturday_holiday=2027-05-01', Blade::render($card));

        $this->travelTo(now()->setDate(2027, 6, 1)->startOfDay());
        $this->assertStringNotContainsString('Wolne za święto w sobotę', Blade::render($card));
    }

    public function test_employee_without_an_assigned_supervisor_starts_at_the_manager_picker(): void
    {
        DB::table('users')->where('id', 1)->update(['supervisor_id' => null]);
        $this->actingAs(User::findOrFail(1));

        Livewire::withQueryParams(['saturday_holiday' => '2026-12-26'])->test(LeaveWizard::class)
            ->assertSet('activeStep', 0)
            ->assertSet('state.type', SaturdayHolidayLeave::TYPE)
            ->assertSet('state.manager_id', null)
            ->set('state.manager_id', 2)
            ->call('setStep', 2)
            ->assertSee('Boże Narodzenie (drugi dzień)');
    }

    public function test_each_mail_is_sent_once_and_an_existing_application_suppresses_the_reminder(): void
    {
        $job = new SendSaturdayHolidayReminders();
        $job->handle();
        $job->handle();
        Mail::assertSent(SaturdayHolidayReminder::class, 1);
        Mail::assertSent(SaturdayHolidayReminder::class, fn ($mail) => !$mail->reminder && $mail->hasTo('worker@example.test'));

        DB::table('leaves')->insert([
            'user_id' => 1, 'company_id' => 1, 'type' => SaturdayHolidayLeave::TYPE,
            'start_date' => '2026-12-28', 'end_date' => '2026-12-28',
        ]);
        $this->travelTo(now()->setDate(2026, 12, 24));
        $job->handle();
        Mail::assertSent(SaturdayHolidayReminder::class, 1);

        DB::table('leaves')->update(['status' => 'odrzucone']);
        $job->handle();
        $job->handle();
        Mail::assertSent(SaturdayHolidayReminder::class, 2);
        Mail::assertSent(SaturdayHolidayReminder::class, fn ($mail) => $mail->reminder && $mail->hasTo('worker@example.test'));
        $html = (new SaturdayHolidayReminder(SaturdayHolidayLeave::inMonth('2026-12'), true))->render();
        $this->assertStringContainsString('saturday_holiday=2026-12-26', $html);
        $this->assertStringContainsString('31.12.2026', $html);
    }
}
