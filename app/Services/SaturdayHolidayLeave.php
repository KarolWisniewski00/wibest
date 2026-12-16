<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaturdayHolidayLeave
{
    public const TYPE = 'wolne za święto w sobotę';
    private const REPLACEABLE_STATUSES = ['anulowane', 'odrzucone', 'zablokowane'];

    public static function date(mixed $value): ?Carbon
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            ? Carbon::parse($value)
            : null;
    }

    public static function holiday(mixed $value): ?Carbon
    {
        $date = self::date($value);

        return $date?->isSaturday() && PolishHoliday::name($date) ? $date : null;
    }

    public static function inMonth(mixed $month): ?Carbon
    {
        $start = is_string($month) ? self::date($month.'-01') : null;
        if (!$start) {
            return null;
        }

        $saturday = $start->copy()->addDays((Carbon::SATURDAY - $start->dayOfWeek + 7) % 7);
        while ($saturday->isSameMonth($start)) {
            if (PolishHoliday::name($saturday)) {
                return $saturday;
            }
            $saturday->addWeek();
        }

        return null;
    }

    public static function note(Carbon $holiday): string
    {
        return 'Wolne za święto z dnia '.$holiday->format('d.m.Y').' – '.PolishHoliday::name($holiday).'.';
    }

    public static function next(): Carbon
    {
        $month = today()->startOfMonth();
        $holiday = self::inMonth($month->format('Y-m'));
        while (!$holiday) {
            $holiday = self::inMonth($month->addMonth()->format('Y-m'));
        }

        return $holiday;
    }

    public static function isOpen(Carbon $holiday): bool
    {
        return today()->isSameMonth($holiday);
    }

    private static function forUser(int $companyId, int $userId): Builder
    {
        return Leave::query()
            ->where('company_id', $companyId)
            ->where('user_id', $userId);
    }

    private static function forHoliday(int $companyId, int $userId, Carbon $holiday): Builder
    {
        return self::forUser($companyId, $userId)
            ->where('type', self::TYPE)
            ->where(function (Builder $query) use ($holiday) {
                $query->where('saturday_holiday_date', $holiday->toDateString())
                    ->orWhere(function (Builder $legacy) use ($holiday) {
                        $legacy->whereNull('saturday_holiday_date')
                            ->where('start_date', '<=', $holiday->copy()->endOfMonth()->toDateString())
                            ->where('end_date', '>=', $holiday->copy()->startOfMonth()->toDateString());
                    });
            });
    }

    public static function requested(User $user, Carbon $holiday): bool
    {
        return self::requestStatus($user, $holiday) !== null;
    }

    public static function requestStatus(User $user, Carbon $holiday): ?string
    {
        return self::forHoliday($user->company_id, $user->id, $holiday)
            ->whereNotIn('status', self::REPLACEABLE_STATUSES)
            ->latest('id')
            ->value('status');
    }

    public static function blockingStatus(int $companyId, int $userId, Carbon $holiday, ?Leave $edited = null): ?string
    {
        $editedId = $edited?->getKey();
        $holidayRequests = self::forHoliday($companyId, $userId, $holiday)
            ->when($editedId, fn (Builder $query) => $query->whereKeyNot($editedId));
        $approved = (clone $holidayRequests)->whereIn('status', ['zaakceptowane', 'zrealizowane'])->latest('id')->value('status');
        if ($approved) {
            return $approved;
        }

        $editingExistingRequest = $edited?->getOriginal('type') === self::TYPE
            && (int) $edited->getOriginal('user_id') === $userId;
        $pending = $editingExistingRequest
            ? $holidayRequests
            : self::forUser($companyId, $userId)
                ->where('type', self::TYPE)
                ->when($editedId, fn (Builder $query) => $query->whereKeyNot($editedId));

        return $pending->whereIn('status', ['oczekujące', 'odblokowane'])->latest('id')->value('status');
    }

    public static function blockMessage(?string $status): ?string
    {
        return match ($status) {
            'oczekujące', 'odblokowane' => 'Wcześniejszy wniosek o wolne za święto w sobotę oczekuje na rozpatrzenie.',
            'zaakceptowane', 'zrealizowane' => 'Za to święto zaakceptowano już wniosek o dzień wolny.',
            default => null,
        };
    }

    public static function save(Leave $leave, Carbon $holiday): void
    {
        DB::transaction(function () use ($leave, $holiday) {
            User::where('company_id', $leave->company_id)->lockForUpdate()->findOrFail($leave->user_id);
            if (!self::isOpen($holiday)) {
                throw ValidationException::withMessages([
                    'state.start_time' => 'Wnioski można składać tylko w miesiącu, w którym przypada święto.',
                ]);
            }

            $block = self::blockMessage(self::blockingStatus($leave->company_id, $leave->user_id, $holiday, $leave));
            if ($block) {
                throw ValidationException::withMessages(['state.type' => $block]);
            }

            $leave->saturday_holiday_date = $holiday->toDateString();
            $leave->note = self::note($holiday);
            $leave->save();
        });
    }

    public static function approve(Leave $leave): bool
    {
        $holiday = self::holiday($leave->saturday_holiday_date)
            ?? self::inMonth(substr($leave->start_date, 0, 7));
        if (!$holiday) {
            return $leave->save();
        }

        return DB::transaction(function () use ($leave, $holiday) {
            User::where('company_id', $leave->company_id)->lockForUpdate()->findOrFail($leave->user_id);
            $approved = self::forHoliday($leave->company_id, $leave->user_id, $holiday)
                ->whereKeyNot($leave->id)
                ->whereIn('status', ['zaakceptowane', 'zrealizowane'])
                ->exists();

            return !$approved && $leave->save();
        });
    }
}
