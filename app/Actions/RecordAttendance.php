<?php

namespace App\Actions;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Session;
use Illuminate\Auth\Access\AuthorizationException;

class RecordAttendance
{
    public function handle(
        Session $session,
        Enrollment $enrollment,
        AttendanceStatus|string $status,
        ?string $recordedAt = null,
    ): Attendance {
        $status = $status instanceof AttendanceStatus
            ? $status
            : AttendanceStatus::tryFrom((string) $status);

        if ($status === null) {
            throw new \InvalidArgumentException('Invalid attendance status.');
        }

        if (
            (string) $session->teaching_group_id !== (string) $enrollment->teaching_group_id
            || (string) $session->tenant_id !== (string) $enrollment->tenant_id
        ) {
            throw new AuthorizationException('Attendance must use a session and enrollment from the same teaching group.');
        }

        return Attendance::query()->updateOrCreate(
            [
                'session_id' => $session->getKey(),
                'enrollment_id' => $enrollment->getKey(),
            ],
            [
                'status' => $status,
                'chargeable' => $status->isChargeable(),
                'recorded_at' => $recordedAt ?? now(),
            ],
        );
    }

    public function execute(
        Session $session,
        Enrollment $enrollment,
        AttendanceStatus|string $status,
        ?string $recordedAt = null,
    ): Attendance {
        return $this->handle($session, $enrollment, $status, $recordedAt);
    }

    public function __invoke(
        Session $session,
        Enrollment $enrollment,
        AttendanceStatus|string $status,
        ?string $recordedAt = null,
    ): Attendance {
        return $this->handle($session, $enrollment, $status, $recordedAt);
    }

    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
}
