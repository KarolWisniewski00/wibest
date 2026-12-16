<?php

namespace App\Providers;

use App\Livewire\Calendar;
use App\Models\User;
use App\Models\WorkSession;
use App\Repositories\WorkSessionRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\WorkSessionClassification::class);
        $this->app->scoped(\App\Services\LeaveCalendar::class);
        $this->app->scoped(\App\Services\Rcp\RcpChanges::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([
            WorkSession::class, User::class, \App\Models\Event::class, \App\Models\Location::class,
            \App\Models\WorkBlock::class, \App\Models\Leave::class,
        ] as $model) {
            $model::observe(\App\Observers\RcpReadObserver::class);
        }

        View::composer([
            'layouts.app',
            'admin.team.user',
            'navigation-menu',
            'dashboard'
        ], function ($view) {
            // jeśli użytkownik NIE jest zalogowany — zakończ działanie composera
            if (!Auth::check()) {
                return;
            }
            $rcpSessions = request()->routeIs('rcp.work-session.*') && !request()->routeIs('rcp.work-session.calendar.user');
            if ($rcpSessions && ($data = request()->attributes->get('rcp.layout'))) {
                $view->with($data);

                return;
            }
            $liveWireCalendar = new Calendar();
            $holidays = $liveWireCalendar->getPublicHolidays(now()->year);

            $workSessionRepository = new WorkSessionRepository($rcpSessions ? Auth::user()->company_id : null);
            $leave = $workSessionRepository->getFirstLeave(Auth::id(), Carbon::now()->format('d.m.y'));

            // Sprawdzenie czy to Nowy Rok lub Trzech Króli
            if (Carbon::now()->month == 1 && Carbon::now()->day == 1) {
                $isHoliday = true; // Nowy Rok
            } elseif (Carbon::now()->month == 1 && Carbon::now()->day == 6) {
                $isHoliday = true; // Trzech Króli
            } else {
                $isHoliday = $holidays->contains(Carbon::now()->format('Y-m-d'));
            }

            if ($leave) {
                $date = [
                    'date' => Carbon::now(),
                    'leave' => $leave->type,
                    'isHoliday' => $isHoliday,
                ];
            } else {
                $date = [
                    'date' => Carbon::now(),
                    'leave' => null,
                    'isHoliday' => $isHoliday,
                ];
            }
            $user_id = Auth::id();
            if ($user_id === null) {
                return;
            }
            $company_id = $rcpSessions ? Auth::user()->company_id : User::find($user_id)->company_id;
            $work_sessions_logged_user = $rcpSessions ? null : WorkSession::where('company_id', $company_id)
                ->where('user_id', auth()->id())
                ->orderBy('updated_at', 'desc')  // Sortowanie malejąco
                ->get();

            $data = compact('user_id', 'company_id', 'work_sessions_logged_user', 'date');
            if ($rcpSessions) {
                request()->attributes->set('rcp.layout', $data);
            }
            $view->with($data);
        });
    }
}
