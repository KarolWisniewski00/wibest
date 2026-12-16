<?php

namespace App\Services\Rcp;

use App\Events\RcpDataChanged;
use App\Models\User;
use App\Support\ReadCache;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class RcpChanges
{
    private bool $batching = false;
    private array $pending = [];

    public function __construct(private ReadCache $cache) {}

    public static function manages(User $user): bool
    {
        return in_array($user->role, ['admin', 'właściciel', 'menedżer'], true);
    }

    public static function company(int $id): string
    {
        return "rcp.company.$id";
    }

    public static function person(int $company, int $user): string
    {
        return "rcp.person.$company.$user";
    }

    public static function reference(int $company): string
    {
        return "rcp.reference.$company";
    }

    public function modelChanged(Model $model, string $userKey = 'user_id', bool $reference = false): void
    {
        $this->changed($model->getConnection(), [
            [$model->company_id, $model->getAttribute($userKey)],
            [$model->getOriginal('company_id'), $model->getOriginal($userKey)],
        ], $reference);
    }

    public function changed(Connection $connection, iterable $owners, bool $reference = false): void
    {
        $channels = [];
        $scopes = [];
        foreach ($owners as [$company, $user]) {
            if (!$company) {
                continue;
            }
            $channels[] = self::company($company);
            if ($user) {
                $channels[] = self::person($company, $user);
            }
            if ($reference) {
                $scopes[] = self::reference($company);
            }
        }
        if (!$channels) {
            return;
        }

        $channels = array_values(array_unique($channels));
        $revision = $this->cache->advance($connection, array_merge($channels, $scopes)) ?? (string) Str::uuid();
        $notify = function () use ($channels, $revision) {
            if ($this->batching) {
                foreach ($channels as $channel) {
                    $this->pending[$channel] = true;
                }
            } else {
                $this->broadcast($channels, $revision);
            }
        };
        if ($connection->transactionLevel() > 0) {
            $connection->afterCommit($notify);
        } else {
            $notify();
        }
    }

    public function batch(Closure $operation): mixed
    {
        if ($this->batching) {
            return $operation();
        }
        $this->batching = true;
        try {
            return $operation();
        } finally {
            $channels = array_keys($this->pending);
            $this->pending = [];
            $this->batching = false;
            foreach (array_chunk($channels, 50) as $group) {
                $this->broadcast($group, (string) Str::uuid());
            }
        }
    }

    private function broadcast(array $channels, string $revision): void
    {
        try {
            event(new RcpDataChanged($channels, $revision));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
