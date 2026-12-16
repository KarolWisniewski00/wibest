<?php

namespace App\Support;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class ReadCache
{
    public function revision(Connection $connection, array $scopes): ?string
    {
        try {
            return hash('sha256', json_encode($connection->table('read_revisions')->useWritePdo()
                ->whereIn('scope', $scopes)->orderBy('scope')->pluck('revision', 'scope')));
        } catch (QueryException $exception) {
            if ($this->missingRevisionTable($exception)) {
                return null;
            }
            report($exception);

            return null;
        }
    }

    public function advance(Connection $connection, array $scopes): ?string
    {
        $revision = (string) Str::uuid();
        $scopes = array_values(array_unique($scopes));
        sort($scopes);
        try {
            $connection->table('read_revisions')->upsert(
                array_map(fn ($scope) => ['scope' => $scope, 'revision' => $revision], $scopes),
                ['scope'],
                ['revision'],
            );
        } catch (QueryException $exception) {
            if ($this->missingRevisionTable($exception)) {
                return null;
            }
            throw $exception;
        }

        return $revision;
    }

    public function remember(string $namespace, ?string $revision, array $parameters, int $ttl, int $maxBytes, Closure $load): mixed
    {
        if ($revision === null || $ttl <= 0) {
            return $load();
        }

        $key = $namespace.':'.hash('sha256', serialize($parameters));
        try {
            $cached = Cache::get($key);
        } catch (Throwable $exception) {
            report($exception);

            return $load();
        }
        if (($cached['revision'] ?? null) === $revision) {
            return $cached['data'];
        }

        $lock = null;
        try {
            $store = Cache::getStore();
            if ($store instanceof LockProvider) {
                $lock = $store->lock($key.':lock', 10);
                $lock->block(1);
                $cached = Cache::get($key);
            }
        } catch (Throwable $exception) {
            if (!$exception instanceof \Illuminate\Contracts\Cache\LockTimeoutException) {
                report($exception);
            }
        }

        try {
            if (($cached['revision'] ?? null) === $revision) {
                return $cached['data'];
            }
            $data = $load();
            try {
                if (strlen(serialize($data)) <= $maxBytes) {
                    Cache::put($key, ['revision' => $revision, 'data' => $data], $ttl);
                }
            } catch (Throwable $exception) {
                report($exception);
            }

            return $data;
        } finally {
            try {
                $lock?->release();
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function missingRevisionTable(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['42S02', '42P01'], true)
            || str_contains($exception->getMessage(), 'no such table: read_revisions');
    }
}
