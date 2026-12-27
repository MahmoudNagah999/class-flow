<?php

namespace App\Actions;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Models\Schedule;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class GenerateSessions
{
    public function handle(
        Schedule $schedule,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $through = null,
    ): Collection {
        $timezone = $schedule->tenant->timezone;
        $fromDate = $from?->toDateString() ?? $schedule->starts_on->toDateString();
        $throughDate = $through?->toDateString()
            ?? $schedule->ends_on?->toDateString()
            ?? CarbonImmutable::now($timezone)->addDays(84)->toDateString();

        if ($throughDate < $fromDate) {
            throw ValidationException::withMessages([
                'through' => __('app.messages.validation.end_date_on_or_after_start'),
            ]);
        }

        if ($schedule->status !== ScheduleStatus::Active || $schedule->validationErrors() !== []) {
            return collect();
        }

        $effectiveStart = CarbonImmutable::parse($schedule->starts_on->toDateString(), $timezone)
            ->startOfDay();
        $effectiveStartDate = CarbonImmutable::parse($schedule->starts_on->toDateString(), 'UTC')
            ->startOfDay();
        $rangeStart = CarbonImmutable::parse($fromDate, $timezone)->startOfDay();

        if ($rangeStart->lt($effectiveStart)) {
            $rangeStart = $effectiveStart;
        }

        $rangeEnd = CarbonImmutable::parse($throughDate, $timezone)->startOfDay();
        if ($schedule->ends_on !== null) {
            $effectiveEnd = CarbonImmutable::parse($schedule->ends_on->toDateString(), $timezone)
                ->startOfDay();

            if ($effectiveEnd->lt($rangeEnd)) {
                $rangeEnd = $effectiveEnd;
            }
        }

        if ($rangeEnd->lt($rangeStart)) {
            return collect();
        }

        $rangeStartDate = CarbonImmutable::parse($rangeStart->toDateString(), 'UTC')->startOfDay();
        $rangeEndDate = CarbonImmutable::parse($rangeEnd->toDateString(), 'UTC')->startOfDay();
        $date = $rangeStartDate;
        $weekdays = collect($schedule->weekdays ?? [])
            ->map(fn (mixed $day): int => is_numeric($day) ? (int) $day : 0)
            ->filter(fn (int $day): bool => $day >= 0 && $day <= 6);

        $created = collect();

        while ($date->lte($rangeEndDate)) {
            $daysSinceEffectiveStart = $effectiveStartDate->diffInDays($date, false);
            $weekIndex = (int) floor($daysSinceEffectiveStart / 7);

            $matchesRecurrence = match ($schedule->recurrence) {
                ScheduleRecurrence::Daily => (int) $daysSinceEffectiveStart % max(1, $schedule->interval) === 0,
                ScheduleRecurrence::Weekly => $weekIndex % max(1, $schedule->interval) === 0
                    && $weekdays->contains((int) $date->dayOfWeek),
            };

            if ($matchesRecurrence) {
                $startsAt = CarbonImmutable::parse(
                    $date->toDateString().' '.$schedule->start_time,
                    $timezone,
                )->utc();

                $endsAt = null;
                if ($schedule->end_time !== null) {
                    $endsAt = CarbonImmutable::parse(
                        $date->toDateString().' '.$schedule->end_time,
                        $timezone,
                    )->utc();
                }

                $session = Session::query()->firstOrCreate(
                    [
                        'schedule_id' => $schedule->getKey(),
                        'starts_at' => $startsAt,
                    ],
                    [
                        'teaching_group_id' => $schedule->teaching_group_id,
                        'ends_at' => $endsAt,
                        'status' => SessionStatus::Scheduled,
                        'type' => SessionType::Regular,
                    ],
                );

                $created->push($session);
            }

            $date = $date->addDay();
        }

        return $created;
    }

    public function execute(
        Schedule $schedule,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $through = null,
    ): Collection {
        return $this->handle($schedule, $from, $through);
    }

    public function __invoke(
        Schedule $schedule,
        ?CarbonImmutable $from = null,
        ?CarbonImmutable $through = null,
    ): Collection {
        return $this->handle($schedule, $from, $through);
    }
}
