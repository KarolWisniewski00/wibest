<?php

namespace App\Steps;

use App\Services\SaturdayHolidayLeave;
use Vildanbina\LivewireWizard\Components\Step;

class LeaveStep extends Step
{
    protected string $view = 'livewire.steps.leave-step';

    public function mount()
    {
        $this->mergeState([
            'type' => $this->model->type,
        ]);
    }
    public function save($state)
    {
        $this->model->type = $state['type'];
    }
    public function icon(): string
    {
        return 'clipboard';
    }

    public function dateStep(): LeaveRequestDateStep
    {
        return $this->getLivewire()->getStepInstance($this->getOrder() + 1);
    }

    public function validate()
    {
        return [
            [
                'state.type' => ['required', function ($attribute, $value, $fail) {
                    if ($value !== SaturdayHolidayLeave::TYPE) {
                        return;
                    }

                    $dateStep = $this->dateStep();
                    if (!SaturdayHolidayLeave::isOpen($dateStep->holiday())) {
                        $fail('Wniosek można złożyć od pierwszego dnia miesiąca rozliczeniowego.');
                    } elseif ($block = $dateStep->submissionBlock()) {
                        $fail($block);
                    }
                }],
            ],
            [],
            [
                'state.type'     => __('type'),
            ],
        ];
    }
    public function title(): string
    {
        return __('📋 Wybierz rodzaj wniosku');
    }

}
