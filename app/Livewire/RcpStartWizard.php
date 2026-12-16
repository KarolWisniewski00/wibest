<?php

namespace App\Livewire;


use App\Models\WorkSession;
use App\Services\Rcp\RcpReads;
use App\Services\Rcp\RcpChanges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Steps\UserStep;
use App\Steps\TimeStartStep;
use Vildanbina\LivewireWizard\WizardComponent;

class RcpStartWizard extends WizardComponent
{
    public WorkSession $rcp;
    public array $steps = [
        UserStep::class,
        TimeStartStep::class,
    ];
    public function save(): void
    {
        app(RcpChanges::class)->batch(fn () => DB::transaction(function () {
            Gate::authorize('manage-company');
            if ($id = (int) ($this->getState()['user_id'] ?? 0)) {
                app(RcpReads::class)->employee($id, lock: true);
            }
            parent::save();
        }, 3));
    }

    public function model(): WorkSession
    {
        return new WorkSession();
    }
    public function getUsers()
    {
        return app(RcpReads::class)->wizardUsers();
    }
    public function getUsersChecked()
    {
        $state = $this->getState();
        $this->dispatch('user-selected', user_ids: [$state['user_id']]);
    }
    public function getTimeAndTypeChecked()
    {
        $state = $this->getState();
        $this->dispatch(
            'time-and-type-selected',
            data: [$state['start_time_clock']],
            rcp: true,
        );
    }
}
