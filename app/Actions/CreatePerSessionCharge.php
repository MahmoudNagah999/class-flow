<?php

namespace App\Actions;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Session;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreatePerSessionCharge
{
    public function handle(
        Attendance|Session $attendanceOrSession,
        ?Enrollment $enrollment = null,
    ): ?Charge {
        if ($attendanceOrSession instanceof Session) {
            if ($enrollment === null) {
                throw new InvalidArgumentException('An enrollment is required when creating from a session.');
            }

            $attendance = Attendance::query()
                ->where('session_id', $attendanceOrSession->getKey())
                ->where('enrollment_id', $enrollment->getKey())
                ->first();

            if ($attendance === null) {
                throw new InvalidArgumentException('No attendance record exists for this session and enrollment.');
            }
        } else {
            $attendance = $attendanceOrSession;
            $enrollment = Enrollment::query()->find($attendance->enrollment_id);
        }

        if (! $attendance->chargeable) {
            return null;
        }

        if ($enrollment === null) {
            throw new InvalidArgumentException('The attendance must be linked to an enrollment.');
        }

        return DB::transaction(function () use ($attendance, $enrollment): Charge {
            return Charge::query()->firstOrCreate(
                ['attendance_id' => $attendance->getKey()],
                [
                    'student_id' => $enrollment->student_id,
                    'enrollment_id' => $enrollment->getKey(),
                    'session_id' => $attendance->session_id,
                    'charge_type' => ChargeType::PerSession,
                    'status' => ChargeStatus::Valid,
                    'amount' => $enrollment->agreed_price,
                ],
            );
        });
    }

    public function execute(
        Attendance|Session $attendanceOrSession,
        ?Enrollment $enrollment = null,
    ): ?Charge {
        return $this->handle($attendanceOrSession, $enrollment);
    }

    public function __invoke(
        Attendance|Session $attendanceOrSession,
        ?Enrollment $enrollment = null,
    ): ?Charge {
        return $this->handle($attendanceOrSession, $enrollment);
    }
}
