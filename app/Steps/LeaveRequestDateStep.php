<?php

namespace App\Steps;

use App\Models\Leave;
use App\Services\PolishHoliday;
use App\Services\SaturdayHolidayLeave;
use Carbon\Carbon;
use Vildanbina\LivewireWizard\Components\Step;

abstract class LeaveRequestDateStep extends Step
{
    protected string $view = 'livewire.steps.leave-date-step';
    protected bool $onBehalf = false;

    public function isSaturdayHoliday(): bool
    {
        return ($this->livewire->state['type'] ?? null) === SaturdayHolidayLeave::TYPE;
    }

    public function holiday(): Carbon
    {
        if ($this->model?->getOriginal('type') === SaturdayHolidayLeave::TYPE) {
            $linked = SaturdayHolidayLeave::holiday($this->model->saturday_holiday_date)
                ?? SaturdayHolidayLeave::inMonth(substr($this->model->getOriginal('start_date'), 0, 7));
            if ($linked) {
                return $linked;
            }
        }

        return SaturdayHolidayLeave::next();
    }

    public function submissionLocked(): bool
    {
        return $this->isSaturdayHoliday()
            && (!SaturdayHolidayLeave::isOpen($this->holiday()) || $this->submissionBlock() !== null);
    }

    public function submissionBlock(): ?string
    {
        return $this->isSaturdayHoliday() ? SaturdayHolidayLeave::blockMessage($this->saturdayHolidayStatus()) : null;
    }

    public function saturdayHolidayStatus(): ?string
    {
        $holiday = $this->holiday();
        if (!SaturdayHolidayLeave::isOpen($holiday)) {
            return null;
        }

        $companyId = $this->model?->company_id ?? auth()->user()?->company_id;
        $userId = $this->onBehalf ? filter_var($this->livewire->state['user_id'] ?? null, FILTER_VALIDATE_INT) : auth()->id();

        return $companyId && $userId
            ? SaturdayHolidayLeave::blockingStatus($companyId, $userId, $holiday, $this->model)
            : null;
    }

    public function onStepIn(): void
    {
        if (!$this->isSaturdayHoliday() || $this->submissionLocked()) {
            return;
        }

        $state = $this->livewire->state;
        $start = SaturdayHolidayLeave::date($state['start_time'] ?? null);
        $end = SaturdayHolidayLeave::date($state['end_time'] ?? null);
        if ($start && (!$end || !$start->isSameDay($end) || !$start->isSameMonth($this->holiday()))) {
            $this->mergeState(['start_time' => null, 'end_time' => null]);
            $this->livewire->getLeaveChecked();
            $this->livewire->getDateStartEndChecked();
        }
    }

    protected function dateRules(): array
    {
        $rules = [
            'state.start_time' => ['required', 'date_format:Y-m-d'],
            'state.end_time' => ['required', 'date_format:Y-m-d', 'after_or_equal:state.start_time'],
        ];
        if ($this->isSaturdayHoliday()) {
            $rules['state.start_time'][] = function ($attribute, $value, $fail) {
                $holiday = $this->holiday();
                $day = SaturdayHolidayLeave::date($value);
                if (!SaturdayHolidayLeave::isOpen($holiday)) {
                    $fail('Wnioski można składać tylko w miesiącu, w którym przypada święto.');
                } elseif (!$day?->isSameMonth($holiday)) {
                    $fail('Wybierz dzień wolny w miesiącu, którego dotyczy święto.');
                } elseif (PolishHoliday::name($day)) {
                    $fail('Wybierz termin przypadający poza świętem ustawowo wolnym.');
                }
            };
            $rules['state.end_time'][] = 'same:state.start_time';
        }

        return $rules;
    }

    protected function canCheckCollisions(?Carbon $start, ?Carbon $end): bool
    {
        if (!$start || !$end) {
            return false;
        }

        return !$this->isSaturdayHoliday()
            || ($start->isSameDay($end) && $start->isSameMonth($holiday = $this->holiday()) && SaturdayHolidayLeave::isOpen($holiday));
    }

    protected function saveLeave(Leave $leave): void
    {
        if ($this->isSaturdayHoliday()) {
            SaturdayHolidayLeave::save($leave, $this->holiday());

            return;
        }

        if ($leave->getOriginal('type') === SaturdayHolidayLeave::TYPE && $leave->saturday_holiday_date) {
            $leave->saturday_holiday_date = null;
            $leave->note = null;
        }
        $leave->save();
    }
}
