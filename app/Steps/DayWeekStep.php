<?php

namespace App\Steps;

use App\Models\User;
use Illuminate\Validation\Rule;
use Vildanbina\LivewireWizard\Components\Step;

class DayWeekStep extends Step
{
    protected string $view = 'livewire.steps.day-week-step';

    public const DAYS = [
        'poniedziałek' => 'working_mon',
        'wtorek' => 'working_tue',
        'środa' => 'working_wed',
        'czwartek' => 'working_thu',
        'piątek' => 'working_fri',
        'sobota' => 'working_sat',
        'niedziela' => 'working_sun',
    ];

    public function mount()
    {
        $this->mergeState([
            'working_hours_start_day' => $this->model->working_hours_start_day,
            'working_hours_stop_day' => $this->model->working_hours_stop_day,
        ]);
    }

    public function save($state)
    {
        $user = User::findOrFail($state['user_id']);

        $user->working_hours_start_day = $state['working_hours_start_day'];
        $user->working_hours_stop_day = $state['working_hours_stop_day'];

        $days = array_keys(self::DAYS);
        $startIndex = array_search($state['working_hours_start_day'], $days, true);
        $endIndex = array_search($state['working_hours_stop_day'], $days, true);

        foreach (array_values(self::DAYS) as $index => $column) {
            $user->$column = $index >= $startIndex && $index <= $endIndex;
        }

        $user->save();
    }

    public function icon(): string
    {
        return 'calendar';
    }

    public function validate()
    {
        $days = array_keys(self::DAYS);

        return [
            [
                'state.working_hours_start_day' => [
                    'required',
                    Rule::in($days),
                    function ($attribute, $value, $fail) use ($days) {
                        $start = array_search($value, $days, true);
                        $stop = array_search($this->livewire->state['working_hours_stop_day'] ?? null, $days, true);

                        if ($start !== false && $stop !== false && $start > $stop) {
                            $fail('Dzień rozpoczęcia nie może być późniejszy niż dzień zakończenia.');
                        }
                    },
                ],
                'state.working_hours_stop_day' => ['required', Rule::in($days)],
            ],
            [],
            [
                'state.working_hours_start_day' => __('working_hours_start_day'),
                'state.working_hours_stop_day' => __('working_hours_stop_day'),
            ],
        ];
    }

    public function title(): string
    {
        return __('Dni pracy');
    }
}
