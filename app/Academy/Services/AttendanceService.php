<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use App\Shared\Models\Student;
use App\Shared\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Process a student attendance scan by student ID or card number.
     *
     * @param array $data Scan data containing student_id or card_number, and group_id
     * @param string $scannedBy The user ID performing the scan
     * @return StudentAttendance
     */
    public function scan($data, string $scannedBy): StudentAttendance
    {
        return DB::transaction(function () use ($data, $scannedBy) {
            if (! empty($data['student_id'])) {
                $student = Student::findOrFail($data['student_id']);
            } elseif (! empty($data['card_number'])) {
                $card = \App\Shared\Models\Card::where('card_number', $data['card_number'])->firstOrFail();
                $student = $card->student;
            } else {
                throw new \Exception('Se requiere student_id o card_number.');
            }

            $group = AcademicGroup::findOrFail($data['group_id']);

            $enrollment = AcademicEnrollment::where('student_id', $student->id)
                ->where('academic_group_id', $group->id)
                ->where('status', 'active')
                ->first();

            if (! $enrollment) {
                throw new \Exception('El estudiante no está matriculado en este grupo.');
            }

            $today = Carbon::today();
            $attendanceTime = now();

            $groupTime = Carbon::parse($group->start_time);
            $lateMinutes = max(0, $attendanceTime->diffInMinutes($groupTime) - 5);

            $attendance = StudentAttendance::create([
                'student_id' => $student->id,
                'academic_group_id' => $group->id,
                'academic_plan_id' => $group->plan_id,
                'date' => $today,
                'entry_time' => $attendanceTime,
                'status' => 'inside',
                'late_minutes' => $lateMinutes,
                'method' => $data['method'] ?? 'barcode',
                'scanned_by' => $scannedBy,
            ]);

            return $attendance->load(['student.person', 'group']);
        });
    }

    /**
     * Bulk close all open attendance records for a group today.
     *
     * @param int $groupId The academic group ID
     * @param string $closedBy The user ID closing the records
     * @return int Number of records updated
     */
    public function bulkClose(int $groupId, string $closedBy): int
    {
        return StudentAttendance::where('academic_group_id', $groupId)
            ->whereDate('date', Carbon::today())
            ->where('status', 'inside')
            ->update([
                'status' => 'completed',
                'exit_time' => now(),
            ]);
    }

    /**
     * Get paginated attendance history for a student.
     *
     * @param int $studentId The student ID
     * @param int $page Page number
     * @param int $perPage Items per page
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getStudentHistory(int $studentId, int $page = 1, int $perPage = 15)
    {
        return StudentAttendance::with(['group.plan'])
            ->where('student_id', $studentId)
            ->orderByDesc('date')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Get attendance records for a group within a date range.
     *
     * @param int $groupId The academic group ID
     * @param string $dateFrom Start date (Y-m-d)
     * @param string $dateTo End date (Y-m-d)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getGroupReport(int $groupId, string $dateFrom, string $dateTo)
    {
        return StudentAttendance::with('student.person')
            ->where('academic_group_id', $groupId)
            ->whereDate('date', '>=', $dateFrom)
            ->whereDate('date', '<=', $dateTo)
            ->orderBy('date')
            ->get();
    }

    /**
     * Get groups scheduled for today that have no attendance records yet.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPending()
    {
        $today = Carbon::today();

        return AcademicGroup::with(['plan', 'professor.person'])
            ->where('status', 'active')
            ->where('day_of_week', $today->dayOfWeek)
            ->whereDoesntHave('studentAttendances', function ($q) use ($today) {
                $q->whereDate('date', $today);
            })
            ->get();
    }
}
