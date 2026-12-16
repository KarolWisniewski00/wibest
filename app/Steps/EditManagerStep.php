<?php

namespace App\Steps;

use Vildanbina\LivewireWizard\Components\Step;

class EditManagerStep extends Step
{
    protected string $view = 'livewire.steps.manager-step';

    public function mount()
    {
        $this->mergeState([
            'manager_id' => $this->model->manager_id,
        ]);
    }
    public function save($state)
    {
        $this->model->manager_id = $state['manager_id'];
    }
    public function icon(): string
    {
        return 'user';
    }
    public function validate()
    {
        return [
            [
                'state.manager_id'     => ['required'],
            ],
            [],
            [
                'state.manager_id'     => __('manager_id'),
            ],
        ];
    }
    public function title(): string
    {
        return __('👤 Wybierz przełożonego');
    }

}
