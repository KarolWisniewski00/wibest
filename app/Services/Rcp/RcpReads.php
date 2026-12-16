<?php

namespace App\Services\Rcp;

use App\Models\User;
use App\Models\WorkSession;
use App\Support\ReadCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RcpReads
{
    public const CLASSIFICATIONS = ['under', 'normal', 'overtime', 'in_progress'];

    public function __construct(private ReadCache $cache) {}

    public function identity(User $user): array
    {
        return [$user->company_id, $user->id, $user->role, $user->supervisor_id];
    }

    public function context(Request $request): string
    {
        return hash_hmac('sha256', serialize([$this->identity($request->user()), $request->session()->getId()]), config('app.key'));
    }

    public function audience(User $user): string
    {
        return RcpChanges::manages($user)
            ? RcpChanges::company($user->company_id)
            : RcpChanges::person($user->company_id, $user->id);
    }

    public function revision(User $user, ?int $employee = null, bool $referenceOnly = false): ?string
    {
        $reference = RcpChanges::reference($user->company_id);
        $audience = $employee ? RcpChanges::person($user->company_id, $employee) : $this->audience($user);

        return $this->cache->revision(DB::connection(), $referenceOnly ? [$reference] : [$reference, $audience]);
    }

    public function remember(User $user, string $kind, ?string $revision, array $parameters, \Closure $load, ?int $ttl = null): mixed
    {
        $version = $revision === null ? null : $revision.'|'.now()->toDateString();

        return $this->cache->remember("rcp:v1:$kind", $version, [
            $this->identity($user), app()->getLocale(),
            request()->getSchemeAndHttpHost(), $parameters,
        ], $ttl ?? config('rcp.cache_ttl'), config('rcp.cache_max_entry_bytes'), $load);
    }

    public function filters(Request $request): array
    {
        $data = $request->validate([
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'filter_user_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:255'],
            'has_task' => ['nullable', 'boolean'],
            'has_note' => ['nullable', 'boolean'],
            'classification_filter' => ['nullable', 'boolean'],
            'classifications' => ['nullable', 'array', 'max:4'],
            'classifications.*' => [Rule::in(self::CLASSIFICATIONS)],
        ]);
        $classification = $request->boolean('classification_filter');
        $selected = $classification
            ? array_values(array_intersect(self::CLASSIFICATIONS, $data['classifications'] ?? []))
            : self::CLASSIFICATIONS;

        return [
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'filter_user_id' => (int) ($data['filter_user_id'] ?? 0),
            'search' => $data['search'] ?? '',
            'has_task' => $request->boolean('has_task'),
            'has_note' => $request->boolean('has_note'),
            'classification_filter' => $classification,
            'classifications' => $selected,
        ];
    }

    public function listScope(User $user): Builder
    {
        $query = WorkSession::query()->where('work_sessions.company_id', $user->company_id);
        abort_unless($user->company_id, 403);
        if ($user->role === 'menedżer') {
            $query->whereHas('user', fn (Builder $employee) => $employee
                ->where('company_id', $user->company_id)->where('supervisor_id', $user->supervisor_id));
        } elseif (!RcpChanges::manages($user)) {
            $query->where('work_sessions.user_id', $user->id);
        }

        return $query;
    }

    public function employee(int $id, bool $lock = false): User
    {
        $viewer = auth()->user();
        abort_unless($viewer?->company_id, 403);

        return User::query()->where('company_id', $viewer->company_id)
            ->when(!RcpChanges::manages($viewer), fn ($query) => $query->whereKey($viewer->id))
            ->when($viewer->role === 'menedżer', fn ($query) => $query->where('supervisor_id', $viewer->supervisor_id))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->findOrFail($id);
    }

    public function wizardUsers(): \Illuminate\Support\Collection
    {
        $viewer = auth()->user();
        abort_unless($viewer?->company_id, 403);
        $repository = app(\App\Repositories\UserRepository::class);

        return $this->remember($viewer, 'wizard-users', $this->revision($viewer, referenceOnly: true), [],
            fn () => match ($viewer->role) {
                'menedżer' => $repository->getByManager(),
                'admin', 'właściciel' => $repository->getByAdmin(),
                default => $repository->getByUser(),
            });
    }

    public function relations(User $viewer): array
    {
        return array_fill_keys(['user', 'eventStart', 'eventStop', 'task'],
            fn ($query) => $query->where('company_id', $viewer->company_id));
    }

    public function rows(User $user, array $filters, int $offset, ?int $limit, ?string $revision, bool $raw = false): array
    {
        return $this->remember($user, 'rows', $revision, [
            $filters, 'start_desc_id_desc', $offset, $limit, $raw,
        ], function () use ($user, $filters, $offset, $limit, $raw) {
            $query = $this->listScope($user)
                ->with($this->relations($user))
                ->select('work_sessions.*')
                ->join('events as event_start', 'work_sessions.event_start_id', '=', 'event_start.id')
                ->where('event_start.company_id', $user->company_id)
                ->join('users', 'work_sessions.user_id', '=', 'users.id')
                ->where('users.company_id', $user->company_id)
                ->when($filters['filter_user_id'], fn ($q, $id) => $q->where('work_sessions.user_id', $id))
                ->when($filters['search'] !== '', fn ($q) => $q->where('users.name', 'like', '%'.$filters['search'].'%'))
                ->when($filters['start_date'], fn ($q, $date) => $q->where('event_start.time', '>=', $date.' 00:00:00'))
                ->when($filters['end_date'], fn ($q, $date) => $q->where('event_start.time', '<', \Carbon\Carbon::parse($date)->addDay()->toDateString().' 00:00:00'))
                ->when($filters['has_task'], fn ($q) => $q->whereHas('task', fn ($task) => $task->where('company_id', $user->company_id)))
                ->when($filters['has_note'], fn ($q) => $q->whereNotNull('work_sessions.notes')->whereRaw("TRIM(work_sessions.notes) <> ''"))
                ->orderByDesc('event_start.time')
                ->orderByDesc('work_sessions.id');

            if ($filters['classification_filter']) {
                $classifier = app(\App\Services\WorkSessionClassification::class);
                $sessions = $filters['classifications'] ? $query->get()->filter(fn (WorkSession $session) =>
                    in_array($classifier->details($session)['category'], $filters['classifications'], true)) : collect();
                $sessions = $sessions->slice($offset, $limit === null ? null : $limit + 1);
            } elseif ($limit === null) {
                $sessions = $query->get()->slice($offset);
            } else {
                $sessions = $query->offset($offset)->limit($limit + 1)->get();
            }

            $more = $limit !== null && $sessions->count() > $limit;
            $sessions = $more ? $sessions->take($limit) : $sessions;
            $result = ['table' => [], 'list' => [], 'more' => $more];
            foreach ($sessions as $session) {
                $viewData = ['work_session' => $session, 'companyScope' => $user->company_id];
                $result['table'][] = view('components.row-work-session', $viewData)->render();
                $result['list'][] = view('components.card-work-session', $viewData)->render();
            }
            if ($raw) {
                $result['data'] = $sessions->each(fn ($session) => $session->unsetRelation('task'))->values()->toArray();
            }

            return $result;
        });
    }

    public function response(Request $request, array $data): JsonResponse
    {
        $response = response()->json($data, 200, [
            'Cache-Control' => 'private, no-store',
            'X-Wibest-Context' => $this->context($request),
        ]);
        $response->setEtag(hash('sha256', $this->context($request).'|'.$response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
