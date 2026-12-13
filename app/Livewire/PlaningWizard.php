<?php

namespace App\Livewire;

use App\Models\User;
use App\Steps\DayWeekStep;
use App\Steps\TimeStep;
use Illuminate\Contracts\View\View;
use Vildanbina\LivewireWizard\WizardComponent;

class PlaningWizard extends WizardComponent
{
    public User $user;

    public array $steps = [
        DayWeekStep::class,
        TimeStep::class,
    ];
    // 👇 Wczytaj model z bazy na podstawie ID
    public function mount($userId = null, $routeBack = 'team.user.show')
    {
        $this->user = User::findOrFail($userId);

        $this->mergeState([
            'working_hours_start_day' => $this->user->working_hours_start_day,
            'working_hours_stop_day' => $this->user->working_hours_stop_day,
            'working_hours_from' => $this->user->working_hours_from?->format('H:i') ?? '',
            'working_hours_to' => $this->user->working_hours_to?->format('H:i') ?? '',
            'user_id'   => $userId,
            'route_back'   => $routeBack,
        ]);
    }
    public function model(): User
    {
        return $this->user;
    }

    public function render(): View
    {
        return view('livewire.planing-wizard', [
            'days' => array_keys(DayWeekStep::DAYS),
            'stepInstances' => $this->stepClasses(),
        ]);
    }
}
