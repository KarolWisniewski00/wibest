<?php

namespace App\Livewire;

use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Locked;

class UsersPicker extends Component
{
    public $selectedUsers = [];

    #[Locked]
    public bool $rcpScope = false;

    protected $listeners = [
        'user-selected' => 'user_selected',
    ];

    public function user_selected($user_ids)
    {
        if ($this->rcpScope) {
            $users = app(\App\Services\Rcp\RcpReads::class)->wizardUsers()->keyBy('id');
            $this->selectedUsers = collect($user_ids)->map(fn ($id) => $users->get($id))->filter()->values()->all();

            return;
        }
        $this->selectedUsers = [];
        foreach ($user_ids as $key => $value) {
            if ($value != null) {
                array_push($this->selectedUsers, User::where('id', $value)->first());
            }
        }
    }

    public function render()
    {
        return view('livewire.users-picker');
    }
}
