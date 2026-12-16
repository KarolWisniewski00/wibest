<?php

namespace App\Observers;

use App\Models\Event;
use App\Models\Location;
use App\Models\User;
use App\Services\Rcp\RcpChanges;
use Illuminate\Database\Eloquent\Model;

class RcpReadObserver
{
    private static ?\WeakMap $locationOwners = null;

    public function __construct(private RcpChanges $changes) {}

    public function created(Model $model): void
    {
        if ($model instanceof Location || ($model instanceof Event && $model->event_type !== 'task')) {
            return;
        }
        $this->record($model);
    }

    public function updated(Model $model): void
    {
        if ($model instanceof User && !array_diff(array_keys($model->getChanges()), [
            'updated_at', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
        ])) {
            return;
        }
        $this->record($model);
    }

    public function deleted(Model $model): void
    {
        if ($model instanceof Location) {
            $owners = self::$locationOwners[$model] ?? [];
            unset(self::$locationOwners[$model]);
            $this->changes->changed($model->getConnection(), $owners);

            return;
        }
        $this->record($model);
    }

    public function deleting(Model $model): void
    {
        if ($model instanceof Location) {
            self::$locationOwners ??= new \WeakMap();
            self::$locationOwners[$model] = $this->locationOwners($model);
        }
    }

    private function record(Model $model): void
    {
        if ($model instanceof Location) {
            $this->changes->changed($model->getConnection(), $this->locationOwners($model));

            return;
        }

        $owner = $model instanceof User ? 'id' : 'user_id';
        $this->changes->modelChanged($model, $owner, $model instanceof User);
    }

    private function locationOwners(Location $location): array
    {
        return Event::query()->where('location_id', $location->getKey())
            ->whereIn('event_type', ['start', 'stop'])->distinct()->get(['company_id', 'user_id'])
            ->map(fn (Event $event) => [$event->company_id, $event->user_id])->all();
    }
}
