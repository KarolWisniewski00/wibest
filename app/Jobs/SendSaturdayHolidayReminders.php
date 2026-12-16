<?php

namespace App\Jobs;

use App\Mail\SaturdayHolidayReminder;
use App\Models\User;
use App\Services\SaturdayHolidayLeave;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendSaturdayHolidayReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $today = today();
        $holiday = SaturdayHolidayLeave::inMonth($today->format('Y-m'));
        if (!$holiday) {
            return;
        }

        $reminder = $today->gte($today->copy()->endOfMonth()->startOfDay()->subWeek());
        $stage = $reminder ? 'reminder' : 'notice';

        User::query()->reorder()->whereNotNull('company_id')->eachById(function (User $user) use ($holiday, $stage, $reminder) {
            $email = $user->contact_email;
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || SaturdayHolidayLeave::requested($user, $holiday)) {
                return;
            }

            $key = ['user_id' => $user->id, 'holiday_date' => $holiday->toDateString(), 'stage' => $stage];
            if (!DB::table('saturday_holiday_reminders')->insertOrIgnore($key)) {
                return;
            }

            try {
                Mail::to($email)->send(new SaturdayHolidayReminder($holiday, $reminder));
            } catch (TransportExceptionInterface $exception) {
                DB::table('saturday_holiday_reminders')->where($key)->delete();
                report($exception);
            }
        });
    }
}
