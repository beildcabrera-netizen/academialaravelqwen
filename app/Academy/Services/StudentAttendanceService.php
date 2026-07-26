<?php

namespace App\Academy\Services;

use App\Shared\Models\Student;
use App\Shared\Models\Card;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicEnrollment;
use App\Shared\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StudentAttendanceService
{
    /**
     * Process a barcode scan to register student entry or exit.
     *
     * @param string $barcode The barcode scanned from the student's card
     * @return array{type: string, student: Student, group: AcademicGroup, attendance: StudentAttendance, message: string}
     */
    public function processScan(string $barcode): array
    {
        $card = Card::where('barcode', $barcode)->first();
        if (! $card) {
            throw new \Exception('Tarjeta no encontrada.');
        }

        $student = Student::where('person_id', $card->person_id)->first();
        if (! $student) {
            throw new \Exception('Estudiante no encontrado.');
        }

        if (! $student->is_active) {
            throw new \Exception('El estudiante no está activo.');
        }

        $today = Carbon::today();
        $now = now();

        $enrollments = AcademicEnrollment::with('group')
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->get();

        $group = null;
        foreach ($enrollments as $enrollment) {
            $g = $enrollment->group;
            if ($g->status === 'active' && $g->day_of_week === $today->dayOfWeek) {
                $group = $g;
                break;
            }
        }

        if (! $group) {
            throw new \Exception('El estudiante no tiene grupo programado para hoy.');
        }

        $toleranceMinutes = $group->tolerance_minutes ?? 15;
        $groupStartTime = Carbon::parse($group->start_time);
        $lateMinutes = max(0, $now->diffInMinutes($groupStartTime) - $toleranceMinutes);

        $existingAttendance = StudentAttendance::where('student_id', $student->id)
            ->where('academic_group_id', $group->id)
            ->whereDate('date', $today)
            ->where('status', 'inside')
            ->first();

        if ($existingAttendance) {
            $existingAttendance->update([
                'status' => 'completed',
                'exit_time' => $now,
            ]);

            return [
                'type' => 'exit',
                'student' => $student->load('person'),
                'group' => $group,
                'attendance' => $existingAttendance,
                'message' => "Salida registrada para {$student->person->first_name} {$student->person->last_name}",
            ];
        }

        $attendance = StudentAttendance::create([
            'student_id' => $student->id,
            'academic_group_id' => $group->id,
            'academic_plan_id' => $group->plan_id,
            'date' => $today,
            'entry_time' => $now,
            'schedule_start_time' => $groupStartTime,
            'schedule_end_time' => Carbon::parse($group->end_time),
            'tolerance_minutes' => $toleranceMinutes,
            'minutes_late' => $lateMinutes,
            'is_within_window' => $lateMinutes === 0,
            'status' => 'inside',
            'method' => 'barcode',
            'registered_by' => auth()->id(),
        ]);

        return [
            'type' => 'entry',
            'student' => $student->load('person'),
            'group' => $group,
            'attendance' => $attendance,
            'late_minutes' => $lateMinutes,
            'message' => $lateMinutes > 0
                ? "Entrada tardía ({$lateMinutes} minutos) para {$student->person->first_name} {$student->person->last_name}"
                : "Entrada registrada para {$student->person->first_name} {$student->person->last_name}",
        ];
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
     * Bulk close all open attendance records for a group today.
     *
     * @param int $groupId The academic group ID
     * @return int Number of records updated
     */
    public function bulkClose(int $groupId): int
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
     * Get groups scheduled for today that have no attendance records yet.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getPending(): \Illuminate\Support\Collection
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
