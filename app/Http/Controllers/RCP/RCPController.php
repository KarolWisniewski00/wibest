<?php

namespace App\Http\Controllers\RCP;

use App\Exports\WorkSessionsExport;
use App\Models\WorkSession;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\DateRequest;
use App\Http\Requests\StoreWorkSessionRequest;
use App\Livewire\CalendarView;
use App\Mail\RcpMailTask;
use App\Models\Event;
use App\Models\SentMessage;
use App\Models\User;
use App\Models\WorkBlock;
use App\Repositories\EventRepository;
use App\Repositories\WorkSessionRepository;
use App\Services\FilterDateService;
use App\Services\Rcp\RcpChanges;
use App\Services\Rcp\RcpReads;
use App\Services\WorkClockAutoStop;
use App\Services\WorkSessionClassification;
use App\Services\UserService;
use App\Services\WorkSessionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\View;
use Spatie\Activitylog\Models\Activity;

class RCPController extends Controller
{
    protected FilterDateService $filterDateService;
    protected WorkSessionService $workSessionService;
    protected EventRepository $eventRepository;
    protected UserService $userService;

    public function __construct(
        FilterDateService $filterDateService,
        WorkSessionService $workSessionService,
        EventRepository $eventRepository,
        UserService $userService,
        private RcpReads $reads,
    ) {
        $this->filterDateService = $filterDateService;
        $this->workSessionService = $workSessionService;
        $this->eventRepository = $eventRepository;
        $this->userService = $userService;
    }

    /**
     * Wyświetla stronę z sesjami pracy.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $request->validate(['page' => ['nullable', 'integer', 'min:1', 'max:1000000']]);
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        if ($request->filled('start_date')) {
            $startDate =  $request->start_date;
        }
        if ($request->filled('end_date')) {
            $endDate =  $request->end_date;
        }
        if (Auth::user()->role == 'admin' || Auth::user()->role == 'właściciel') {
        } else {
            // Zabezpieczenie: jeżeli zaznaczony jest cały rok,
            // ustaw aktualny miesiąc
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);

            if (
                $start->format('m-d') === '01-01' &&
                $end->format('m-d') === '12-31'
            ) {
                $startDate = now()->startOfMonth()->toDateString();
                $endDate = now()->endOfMonth()->toDateString();
                $request->session()->put('start_date', $startDate);
                $request->session()->put('end_date', $endDate);
                $request->session()->flash(
                    'warning',
                    'Zmieniono zakres dat na aktualny miesiąc'
                );
            }
        }

        $viewer = $request->user();
        if (!$viewer->company_id) {
            return view('admin.rcp.index');
        }

        $savedFilters = $request->session()->get('rcp.filters', []);
        $request->mergeIfMissing([
            'classification_filter' => (int) ($savedFilters['active'] ?? false),
            'classifications' => $savedFilters['classifications'] ?? RcpReads::CLASSIFICATIONS,
            'has_task' => (int) ($savedFilters['has_task'] ?? false),
            'has_note' => (int) ($savedFilters['has_note'] ?? false),
        ]);
        $request->merge(['start_date' => $startDate, 'end_date' => $endDate]);
        $filters = $this->reads->filters($request);
        $filteredUser = $filters['filter_user_id'] ? $this->reads->employee($filters['filter_user_id']) : null;

        $complete = $filters['search'] !== '' || $filters['classification_filter'];
        $offset = $complete ? 0 : (max(1, $request->integer('page', 1)) - 1) * 3;
        $initial = $this->snapshotData($request, $filters, $offset, $complete ? null : 3, withSummary: false);
        $countEvents = $initial['countEvents'];
        $context = $this->reads->context($request);
        $audience = $this->reads->audience($viewer);

        return response()->view('admin.rcp.index', compact(
            'initial', 'startDate', 'endDate', 'countEvents', 'filteredUser', 'context', 'audience', 'filters', 'complete', 'offset',
        ))->header('Cache-Control', 'private, no-store');
    }

    public function snapshot(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'start_date' => ['required'],
            'end_date' => ['required'],
            'offset' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'complete' => ['nullable', 'boolean'],
            'persist' => ['nullable', 'boolean'],
        ]);
        $filters = $this->reads->filters($request);
        if ($request->boolean('persist')) {
            $this->persistFilters($request, $filters);
        }

        return $this->reads->response($request, $this->snapshotData(
            $request, $filters, $request->integer('offset'), $request->boolean('complete') ? null : $request->integer('limit', 3),
        ));
    }

    private function snapshotData(Request $request, array $filters, int $offset, ?int $limit, bool $withSummary = true): array
    {
        $viewer = $request->user();
        abort_unless($viewer->company_id, 403);
        $revision = $this->reads->revision($viewer);
        $data = $this->reads->rows($viewer, $filters, $offset, $limit, $revision);
        $dates = [$filters['start_date'], $filters['end_date']];
        $data['revision'] = $revision;
        $data['countEvents'] = $this->cachedTaskCount($viewer, $dates, $revision);
        $data['summary'] = null;
        if ($withSummary && !in_array($viewer->role, ['admin', 'właściciel'], true)) {
            try {
                $data['summary'] = $this->summary($request, $viewer, $revision, $dates);
            } catch (\Throwable $exception) {
                report($exception);
                $data['summaryError'] = true;
            }
        }

        return $data;
    }

    private function summary(Request $request, User $viewer, ?string $revision, array $dates): array
    {
        return $this->reads->remember($viewer, 'summary', $revision, $dates, function () use ($request, $dates, $viewer) {
            $summaryRequest = $request->duplicate(['start_date' => $dates[0], 'end_date' => $dates[1]]);
            $summaryRequest->setLaravelSession(clone $request->session());

            $this->filterDateService->initFilterDate($summaryRequest);
            $user = $this->userService->getByRoleAddEwiByFilterDate($summaryRequest, $viewer->company_id)->first();

            return [
                'workedHours' => $user?->time_in_work_hms_total,
                'overtimeHours' => $user?->time_in_work_hms_extra,
                'plannedHours' => $user?->time_in_work_hms_planned,
                'leaveHours' => $user?->time_in_work_hms_leave,
                'hoursMissing' => $user?->time_in_work_hms_under,
            ];
        });
    }

    private function countEvents(Request $request, string $startDate, string $endDate): int
    {
        $viewer = $request->user();

        return $this->cachedTaskCount($viewer, [$startDate, $endDate], $this->reads->revision($viewer));
    }

    private function cachedTaskCount(User $viewer, array $dates, ?string $revision): int
    {
        if (!RcpChanges::manages($viewer)) {
            return 0;
        }
        return $this->reads->remember($viewer, 'task-count', $revision, $dates,
            fn () => $this->eventRepository->getEventsTasksForCurrentUserCount(...$dates));
    }

    private function persistFilters(Request $request, array $filters): void
    {
        if ($filters['start_date'] && $filters['end_date']) {
            $request->session()->put([
                'start_date' => $filters['start_date'],
                'end_date' => $filters['end_date'],
            ]);
        }
        if ($filters['classification_filter']) {
            $request->session()->put('rcp.filters', [
                'classifications' => $filters['classifications'],
                'has_task' => $filters['has_task'],
                'has_note' => $filters['has_note'],
                'active' => count($filters['classifications']) !== 4 || $filters['has_task'] || $filters['has_note'],
            ]);
        }
    }

    public function calendarUser(Request $request): \Illuminate\View\View
    {
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        if ($request->filled('start_date')) {
            $startDate =  $request->start_date;
        }
        if ($request->filled('end_date')) {
            $endDate =  $request->end_date;
        }
        if (Auth::user()->role == 'admin' || Auth::user()->role == 'właściciel') {
        } else {
            // Zabezpieczenie: jeżeli zaznaczony jest cały rok,
            // ustaw aktualny miesiąc
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);

            if (
                $start->format('m-d') === '01-01' &&
                $end->format('m-d') === '12-31'
            ) {
                $startDate = now()->startOfMonth()->toDateString();
                $endDate = now()->endOfMonth()->toDateString();
                $request->session()->put('start_date', $startDate);
                $request->session()->put('end_date', $endDate);
                $request->session()->flash(
                    'warning',
                    'Zmieniono zakres dat na aktualny miesiąc'
                );
            }
        }
        if ($request->filled('filter_user_id')) {
            $filter_user_id =  $request->filter_user_id;
        } else {
            $filter_user_id = null;
        }
        $work_sessions = $this->workSessionService->paginatedByRoleWithFilterDate($request);
        $countEvents = $this->eventRepository->getEventsTasksForCurrentUserCount($startDate, $endDate);
        $users = $this->userService->paginatedByRoleAddDatesByFilterDate($request);

        return view('admin.rcp.user-calendar', compact('users', 'work_sessions', 'startDate', 'endDate', 'countEvents', 'filter_user_id'));
    }
    public function setDateCalendarUser(DateRequest $request): \Illuminate\Http\JsonResponse
    {
        $this->filterDateService->initFilterDate($request);
        $users = $this->userService->getByRoleAddDatesByFilterDate($request);
        $table = [];
        $rows_list = [];

        foreach ($users as $user) {
            foreach ($user->dates as $dateInfo => $obj_status) {

                $obj = $user->objs[$dateInfo] ?? null;

                $table[$dateInfo] = View::make('components.cell-calendar-user', [
                    'obj' => $obj,
                    'obj_status' => $obj_status,
                    'user' => $user,
                    'dateInfo' => $dateInfo,
                    'startDate' => $request->start_date,
                    'endDate' => $request->end_date,
                ])->render();
            }
        }
        return response()->json([
            'table' => $table,
            'list' => $rows_list,
        ]);
    }
    /**
     * Wyświetla formularz do dodawania sesji pracy.
     *
     * @return \Illuminate\View\View
     */
    public function create(Request $request): \Illuminate\View\View
    {
        $this->authorize('manage-company');
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.create', compact('countEvents'));
    }
    /**
     * Wyświetla formularz do dodawania notatki.
     *
     * @return \Illuminate\View\View
     */
    public function createNote(Request $request, WorkSession $work_session): \Illuminate\View\View
    {
        $this->authorize('update', $work_session);
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.create-note', compact('work_session', 'countEvents'));
    }
    /**
     * Zapisuje nową sesję pracy.
     *
     * @param StoreWorkSessionRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(StoreWorkSessionRequest $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('manage-company');
        $this->reads->employee((int) $request->user_id);
        DB::transaction(fn () => $this->workSessionService->storeWithEvents(
            userId: $request->user_id,
            startTime: $request->start_time,
            endTime: $request->end_time,
        ));
        return redirect()->route('rcp.work-session.index')->with('success', 'Sesja pracy została dodana.');
    }
    /**
     * Zapisuje nową notatkę.
     *
     * @param Request $request
     */
    public function storeNote(WorkSession $work_session, Request $request)
    {
        $this->authorize('update', $work_session);
        $work_session->notes = $request->content;
        $work_session->save();
        return redirect()->route('rcp.work-session.show', $work_session)->with('success', 'Notatka sesji pracy została dodana.');
    }
    public function storeTask(WorkSession $work_session, Request $request)
    {
        $this->authorize('update', $work_session);
        if ($work_session->user->overtime_accept) {
            $status = 'oczekujące';
        } else {
            $status = null;
        }
        $this->changeSession($work_session, function (WorkSession $work_session) use ($status, $request) {
            $task = Event::create([
                'time' => Carbon::now(),
                'location_id' => null,
                'device' => '',
                'event_type' => 'task',
                'status' => $status,
                'note' => $request->content,
                'user_id' => $work_session->user->id,
                'company_id' => $this->get_company_id_by_user_id(Auth::id()),
                'created_user_id' => Auth::id(),
            ]);
            $work_session->update([
                'task_id' => $task->id,
            ]);
        });
        $work_session->refresh();
        if ($work_session->user->overtime_accept) {
            $work_session_mail = new RcpMailTask($work_session);
            try {
                Mail::to($work_session->user->supervisor->email)->send($work_session_mail);
                SentMessage::create([
                    'type'       => 'email',
                    'recipient'  => $work_session->user->supervisor->email,
                    'user_id'    => $work_session->user->id,
                    'company_id' => $work_session->company_id,
                    'subject'    => 'Zadanie',
                    'body'       => 'Pojawiło się nowe zadanie do zatwierdzenia',
                    'status'     => 'SENT',
                    'price'      => 0.00,
                ]);
            } catch (Exception) {
                SentMessage::create([
                    'type'       => 'email',
                    'recipient'  => $work_session->user->supervisor->email,
                    'user_id'    => $work_session->user->id,
                    'company_id' => $work_session->company_id,
                    'subject'    => 'Zadanie',
                    'body'       => 'Pojawiło się nowe zadanie do zatwierdzenia',
                    'status'     => 'FAILED',
                    'price'      => 0.00,
                ]);
            }
        }
        return redirect()->back()->with('success', 'Zadanie sesji pracy zostało dodane.');
    }

    /**
     * Wyświetla formularz do edytowania sesji pracy.
     *
     * @param WorkSession $work_session
     * @return \Illuminate\View\View
     */
    public function edit(Request $request, WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.edit', compact('work_session', 'countEvents'));
    }
    /**
     * Wyświetla formularz do edytowania notatki.
     *
     * @param WorkSession $work_session
     * @return \Illuminate\View\View
     */
    public function editNote(Request $request, WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.edit-note', compact('work_session', 'countEvents'));
    }
    /**
     * Aktualizuje sesję pracy.
     *
     * @param StoreWorkSessionRequest $request
     * @param WorkSession $work_session
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateNote(Request $request, WorkSession $work_session): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('update', $work_session);
        $work_session->notes = $request->content;
        $work_session->save();
        return redirect()->route('rcp.work-session.show', $work_session)->with('success', 'Notatka sesji pracy została zaktualizowana.');
    }

    public function update(StoreWorkSessionRequest $request, WorkSession $work_session): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('manage-company');
        $this->reads->employee((int) $request->user_id);

        return $this->changeSession($work_session, function (WorkSession $locked) use ($request) {
            $this->workSessionService->updateWithEvents($locked, (int) $request->user_id, $request->start_time, $request->end_time);

            return redirect()->route('rcp.work-session.show', $locked)->with('success', 'Operacja zakończona powodzeniem.');
        });
    }
    /**
     * Wyświetla szczegóły sesji pracy.
     *
     * @param WorkSession $work_session
     * @return \Illuminate\View\View
     */
    public function show(Request $request, WorkSession $work_session)
    {
        $this->authorize('view', $work_session);
        $viewer = $request->user();
        $revision = $this->reads->revision($viewer, (int) $work_session->user_id);
        $ttl = $work_session->status === 'W trakcie pracy'
            ? min(config('rcp.cache_ttl'), config('rcp.running_preview_cache_ttl'))
            : config('rcp.cache_ttl');
        $data = $this->reads->remember($viewer, 'preview', $revision, [$work_session->id],
            fn () => $this->previewData($work_session->fresh() ?? abort(404)), $ttl);

        $this->filterDateService->initFilterDateIfNotExist($request);
        $dates = [
            $this->filterDateService->getStartDateDateFilter($request),
            $this->filterDateService->getEndDateDateFilter($request),
        ];
        $countEvents = $this->countEvents($request, ...$dates);
        $context = $this->reads->context($request);
        $audience = $this->reads->audience($viewer);
        if ($request->header('X-Rcp-Preview') === '1') {
            return $this->reads->response($request, [
                'html' => view('admin.rcp.partials.preview', $data)->render(),
                'countEvents' => $countEvents,
            ]);
        }

        return response()->view('admin.rcp.show', $data + compact('countEvents', 'context', 'audience'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function previewData(WorkSession $work_session): array
    {
        $this->authorize('view', $work_session);
        $work_session->loadMissing($this->reads->relations(auth()->user()) + ['created_user', 'eventStart.location', 'eventStop.location']);
        $task = null;
        try {
            $task = $work_session->getAlertTask($work_session->company_id);
        } catch (Exception) {
        }

        $workSessionRepository = new WorkSessionRepository($work_session->company_id);
        $under = '';
        $extra = '';
        $user = $work_session->user;

        if ($work_session->eventStart && $user->exists) {
            $totalDayUnder = $workSessionRepository->getTotalOfDayUnder($work_session->user->id, Carbon::parse($work_session->eventStart->time)->format('d.m.y'));
            if ($totalDayUnder != 0) {
                $under = 'under';
            }
            //liczenie nadgodzin i zadań w rekordzie
            $totalDayExtra = $workSessionRepository->getTotalOfDayExtra($user->id, Carbon::parse($work_session->eventStart->time)->format('d.m.y'));
            $extra = '';
            if ($user->overtime) {
                if ($totalDayExtra > ($user->overtime_threshold * 60)) {
                    if ($user->overtime_task) {
                        if ($user->overtime_accept) {
                            $totalDayExtraWithTaskAccepted = $workSessionRepository->getTotalOfDayExtraWithTaskAccepted($user->id, Carbon::parse($work_session->eventStart->time)->format('d.m.y'));
                            if ($totalDayExtraWithTaskAccepted == 0) {
                                $extra = 'extra';
                            } else {
                                $extra = 'task';
                            }
                        } else {
                            $totalDayExtraWithTask = $workSessionRepository->getTotalOfDayExtraWithTask($user->id, Carbon::parse($work_session->eventStart->time)->format('d.m.y'));
                            if ($totalDayExtraWithTask == 0) {
                                $extra = 'extra';
                            } else {
                                $extra = 'task';
                            }
                        }
                    } else {
                        $user->time_in_work_extra += $totalDayExtra;
                        $extra = 'extra';
                    }
                } else {
                    $totalDayExtra = 0;
                    $extra = '';
                }
            }

        }
        $logs = Activity::where(function ($query) use ($work_session) {
            $query->where('subject_type', WorkSession::class)
                ->where('subject_id', $work_session->id);

            if ($work_session->eventStart) {
                $query->orWhere(function ($q) use ($work_session) {
                    $q->where('subject_type', Event::class)
                        ->where('subject_id', $work_session->event_start_id);
                });
            }

            if ($work_session->eventStop) {
                $query->orWhere(function ($q) use ($work_session) {
                    $q->where('subject_type', Event::class)
                        ->where('subject_id', $work_session->event_stop_id);
                });
            }
            if ($work_session->task) {
                $query->orWhere(function ($q) use ($work_session) {
                    $q->where('subject_type', Event::class)
                        ->where('subject_id', $work_session->task_id);
                });
            }
        })
            ->with('causer')
            ->latest()
            ->get();

        $details = app(WorkSessionClassification::class)->details($work_session);

        return compact('logs', 'work_session', 'task', 'under', 'extra', 'details');
    }
    /**
     * przesuwa stop, do startu dodaje liczbe godzin.
     *
     * @param WorkSession $work_session
     */
    public function startPlus(WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        return $this->changeSession($work_session, function (WorkSession $work_session) {
            $workingHours = (int) $work_session->user->working_hours_custom;
            $newStop = \Carbon\Carbon::parse($work_session->eventStart->time)->addHours($workingHours);
            $work_session->eventStop->time = $newStop;
            $work_session->eventStop->save();
            $timeInWork = Carbon::parse($work_session->eventStart->time)->diff(Carbon::parse($newStop))->format('%H:%I:%S');
            $work_session->time_in_work = $timeInWork;
            $work_session->save();
            return redirect()->route('rcp.work-session.show', $work_session)->with('success', 'Operacja się powiodła.');
        });
    }
    public function startPlusFix(WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        return $this->changeSession($work_session, function (WorkSession $work_session) {
            $workingHours = 1;
            $newStop = \Carbon\Carbon::parse($work_session->eventStart->time)->addHours($workingHours);

            $stopEvent = Event::create([
                'time' => $newStop,
                'device' => '',
                'event_type' => 'stop',
                'user_id' => $work_session->user_id,
                'company_id' => $work_session->company_id,
                'created_user_id' => Auth::id(),
            ]);

            $timeInWork = Carbon::parse($work_session->eventStart->time)->diff(Carbon::parse($newStop))->format('%H:%I:%S');
            $work_session->event_stop_id = $stopEvent->id;
            $work_session->time_in_work = $timeInWork;
            $work_session->save();
            return redirect()->route('rcp.work-session.show', $work_session)->with('success', 'Operacja się powiodła.');
        });
    }
    /**
     * przesuwa start, do stopu odejmuje liczbe godzin.
     *
     * @param WorkSession $work_session
     */
    public function stopMinus(WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        return $this->changeSession($work_session, function (WorkSession $work_session) {
            $workingHours = (int) $work_session->user->working_hours_custom;
            $newStart = \Carbon\Carbon::parse($work_session->eventStop->time)->subHours($workingHours);
            $work_session->eventStart->time = $newStart;
            $work_session->eventStart->save();
            $timeInWork = Carbon::parse($newStart)->diff(Carbon::parse($work_session->eventStop->time))->format('%H:%I:%S');
            $work_session->time_in_work = $timeInWork;
            $work_session->save();
            return redirect()->route('rcp.work-session.show', $work_session)->with('success', 'Operacja się powiodła.');
        });
    }
    public function stop(WorkSession $work_session, WorkClockAutoStop $autoStop)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        return $this->changeSession($work_session, function (WorkSession $work_session) use ($autoStop) {
            if ($work_session->status !== 'W trakcie pracy' || $work_session->event_stop_id) {
                return redirect()->route('rcp.work-session.show', $work_session)->with('fail', 'Brak aktywnej sesji pracy.');
            }
            $now = Carbon::now();
            if ($autoStop->closeIfExpired($work_session, $now)) {
                return redirect()->route('rcp.work-session.show', $work_session)
                    ->with('success', 'Zegar został automatycznie zatrzymany po ' . WorkClockAutoStop::HOURS . ' godzinach.');
            }
            if (!$work_session->eventStart?->time) {
                return redirect()->route('rcp.work-session.show', $work_session)->with('fail', 'Brak rozpoczęcia pracy.');
            }
            $start = Carbon::parse($work_session->eventStart->time);

            // zapisz stop
            $eventStop = Event::create([
                'time' => $now,
                'location_id' => null,
                'device' => '',
                'event_type' => 'stop',
                'user_id' => $work_session->user_id,
                'company_id' => $work_session->company_id,
                'created_user_id' => Auth::id(),
            ]);

            // zapisz czas pracy
            $work_session->time_in_work = gmdate('H:i:s', max(0, (int) $start->diffInSeconds($now, false)));
            $work_session->event_stop_id = $eventStop->id;
            $work_session->status = 'Praca zakończona';
            $work_session->save();

            return redirect()
                ->route('rcp.work-session.show', $work_session)
                ->with('success', 'Operacja się powiodła.');
        });
    }
    /**
     * Usuwa sesję pracy wraz z powiązanymi eventami i lokalizacjami eventów.
     *
     * @param WorkSession $work_session
     * @return \Illuminate\Http\RedirectResponse
     */
    public function delete(WorkSession $work_session): \Illuminate\Http\RedirectResponse
    {
        $this->authorize('delete', $work_session);
        try {
            return $this->changeSession($work_session, function (WorkSession $work_session) {
                // Usuń lokalizacje eventów powiązane z eventStart i eventStop
                if ($work_session->eventStart && $work_session->eventStart->location) {
                    $work_session->eventStart->location->delete();
                }
                if ($work_session->eventStop && $work_session->eventStop->location) {
                    $work_session->eventStop->location->delete();
                }

                // Usuń eventStart i eventStop
                if ($work_session->eventStart) {
                    $work_session->eventStart->delete();
                }
                if ($work_session->eventStop) {
                    $work_session->eventStop->delete();
                }

                // Usuń sesję pracy
                $work_session->delete();

                return redirect()->route('rcp.work-session.index')->with('success', 'Operacja się powiodła.');
            }, 'delete');
        } catch (\Exception $e) {
            return redirect()->back()->with('fail', 'Wystąpił błąd.');
        }
    }
    public function get(Request $request)
    {
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $perPage = $request->integer('per_page', 3);
        $page = $request->integer('page', 1);
        $viewer = $request->user();
        abort_unless($viewer->company_id, 403);
        $data = $this->reads->rows($viewer, $this->reads->filters($request), ($page - 1) * $perPage, $perPage,
            $this->reads->revision($viewer), raw: true);
        $data['next_page_url'] = $data['more'] ? $request->fullUrlWithQuery(['page' => $page + 1]) : null;
        unset($data['more']);

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function setDate(Request $request)
    {
        $request->validate(['start_date' => ['required'], 'end_date' => ['required']]);
        $filters = $this->reads->filters($request);
        $this->persistFilters($request, $filters);
        $viewer = $request->user();
        abort_unless($viewer->company_id, 403);
        $data = $this->reads->rows($viewer, $filters, 0, null, $this->reads->revision($viewer));
        unset($data['more']);

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
    public function exportXlsx(Request $request)
    {
        $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']]);
        $viewer = $request->user();
        $sessions = $this->reads->listScope($viewer)->with($this->reads->relations($viewer))
            ->whereIn('work_sessions.id', $request->ids)->get();

        $data = collect([
            [
                'Nazwa użytkownika' => 'Nazwa użytkownika',
                'Czas rozpoczęcia zdarzenia' => 'Czas rozpoczęcia zdarzenia',
                'Czas zakończenia zdarzenia' => 'Czas zakończenia zdarzenia',
                'Czas w pracy' => 'Czas w pracy',
            ]
        ])->concat(
            $sessions->map(function ($session) {
                return [
                    'Nazwa użytkownika' => (string) ($session->user->name ?? 'Brak danych'),
                    'Czas rozpoczęcia zdarzenia' => $session->eventStart->time ?? 'Brak danych',
                    'Czas zakończenia zdarzenia' => $session->eventStop->time ?? 'Brak danych',
                    'Czas w pracy' => $session->time_in_work ?? 'Brak danych',
                ];
            })
        );

        return Excel::download(new WorkSessionsExport($data), 'eksport_sesji_pracy.xlsx');
    }
    public function createUser(Request $request, User $user, $date)
    {
        $this->authorize('manage-company');
        $this->filterDateService->initFilterDateIfNotExist($request);
        $this->reads->employee($user->id);
        $date_str = $date;
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.create', compact('date_str', 'user', 'countEvents'));
    }
    public function fix(WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        return $this->changeSession($work_session, function (WorkSession $work_session) {
            $workSessionRepository = new WorkSessionRepository();
            $calendar = new CalendarView();

            if ($work_session->user->working_hours_regular == 'zmienny planing') {
                //zamień dzień rozpoczęcia na carbon
                $carbonDate = Carbon::parse($work_session->eventStart->time);
                //pobierasz holidays
                $holidays = $calendar->getPublicHolidays($carbonDate->year);
                //zmieniasz date na string do mapy holidays
                $dateStr = $carbonDate->format('Y-m-d');
                //pobierasz planing zmienny
                $totalDayPlannedVar = WorkBlock::where('user_id', $work_session->user->id)
                    ->whereDate('starts_at', $carbonDate->toDateString())
                    ->first();

                //sprawdzasz czy dziś święto
                if ($carbonDate->month == 1 && $carbonDate->day == 1) {
                    $isHoliday = true; // Nowy Rok
                } elseif ($carbonDate->month == 1 && $carbonDate->day == 6) {
                    $isHoliday = true; // Trzech Króli
                } else {
                    $isHoliday = $holidays->contains($dateStr);
                }

                if (!$isHoliday) {
                    //jeśli nie ma święta
                    $totalDayPlannedVarBufor = $totalDayPlannedVar->duration_seconds ?? 0;
                    if ($totalDayPlannedVarBufor != 0) {
                        //jeśli jest praca pobierz planing i zapisz według planingu
                        $newStart = Carbon::parse($totalDayPlannedVar->starts_at);
                        $newStop = Carbon::parse($totalDayPlannedVar->ends_at);
                        $work_session->eventStart->time = $newStart->format('Y-m-d H:i:s');
                        $work_session->eventStop->time  = $newStop->format('Y-m-d H:i:s');
                        $work_session->eventStart->save();
                        $work_session->eventStop->save();

                        $work_session->time_in_work = gmdate('H:i:s', $totalDayPlannedVarBufor);
                        $work_session->save();
                        return redirect()->route('raport.time-sheet.index')->with('success', 'Operacja zakończona powodzeniem.');
                    } else {
                        return redirect()->route('raport.time-sheet.index')->with('fail', 'Brak zaplanowanej pracy.');
                    }
                } else {
                    return redirect()->route('raport.time-sheet.index')->with('fail', 'Święto.');
                }
            } else {
                //zamień dzień rozpoczęcia na carbon
                $carbonDate = Carbon::parse($work_session->eventStart->time);
                //pobierasz holidays
                $holidays = $calendar->getPublicHolidays($carbonDate->year);
                //zmieniasz date na string do mapy holidays
                $dateStr = $carbonDate->format('Y-m-d');
                //pobierasz planing
                $totalDayPlanned = $workSessionRepository->getTotalOfDayPlanned($work_session->user->id, $carbonDate->format('d.m.y'));

                //sprawdzasz czy dziś święto
                if ($carbonDate->month == 1 && $carbonDate->day == 1) {
                    $isHoliday = true; // Nowy Rok
                } elseif ($carbonDate->month == 1 && $carbonDate->day == 6) {
                    $isHoliday = true; // Trzech Króli
                } else {
                    $isHoliday = $holidays->contains($dateStr);
                }

                if (!$isHoliday) {
                    //jeśli nie ma święta
                    $totalDayPlannedVarBufor = $totalDayPlanned ?? 0;
                    if ($totalDayPlannedVarBufor != 0) {
                        //jeśli jest praca pobierz planing i zapisz według planingu
                        $originalDate = Carbon::parse($work_session->eventStart->time);

                        $from = $work_session->user->working_hours_from;
                        $to   = $work_session->user->working_hours_to;

                        $newStart = $originalDate->copy()->setTime($from->hour, $from->minute, $from->second);
                        $newStop  = $originalDate->copy()->setTime($to->hour, $to->minute, $to->second);

                        $work_session->eventStart->time = $newStart->format('Y-m-d H:i:s');
                        $work_session->eventStop->time  = $newStop->format('Y-m-d H:i:s');

                        $work_session->eventStart->save();
                        $work_session->eventStop->save();

                        $timeInWork = Carbon::parse($work_session->eventStart->time)->diff(Carbon::parse($newStop))->format('%H:%I:%S');
                        $work_session->time_in_work = $timeInWork;
                        $work_session->save();

                        return redirect()->back()->with('success', 'Operacja zakończona powodzeniem.');
                    } else {
                        return redirect()->back()->with('fail', 'Brak zaplanowanej pracy.');
                    }
                } else {
                    return redirect()->back()->with('fail', 'Święto.');
                }
            }
            return redirect()->back()->with('fail', 'Nieznany błąd.');
        });
    }
    public function updateStart(Request $request, WorkSession $work_session)
    {
        $this->authorize('update', $work_session);
        $this->authorize('manage-company');
        return $this->changeSession($work_session, function (WorkSession $work_session) use ($request) {
            $work_session->eventStart->time =
                \Carbon\Carbon::parse($request->editing_start_time)
                ->format('Y-m-d H:i:s');

            $work_session->eventStart->save();

            return redirect()
                ->route('rcp.work-session.show', $work_session)
                ->with('success', 'Czas rozpoczęcia sesji pracy został zaktualizowany.');
        });
    }
    private function changeSession(WorkSession $session, \Closure $change, string $ability = 'update')
    {
        return app(RcpChanges::class)->batch(fn () => DB::transaction(function () use ($session, $change, $ability) {
            $locked = WorkSession::query()->lockForUpdate()->findOrFail($session->id);
            $this->authorize($ability, $locked);

            return $change($locked);
        }));
    }

    public function createStart(Request $request): \Illuminate\View\View
    {
        $this->authorize('manage-company');
        $this->filterDateService->initFilterDateIfNotExist($request);
        $startDate = $this->filterDateService->getStartDateDateFilter($request);
        $endDate = $this->filterDateService->getEndDateDateFilter($request);
        $countEvents = $this->countEvents($request, $startDate, $endDate);
        return view('admin.rcp.create-start', compact('countEvents'));
    }
}
