<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use App\Shared\Models\Student;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    /**
     * Get a paginated list of enrollments with optional filters.
     *
     * @param int|null $studentId Filter by student ID
     * @param int|null $groupId Filter by academic group ID
     * @param string|null $status Filter by status
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getEnrollments($studentId = null, $groupId = null, $status = null)
    {
        $query = AcademicEnrollment::with(['student.person', 'group.plan', 'payments']);

        if ($studentId) {
            $query->where('student_id', $studentId);
        }

        if ($groupId) {
            $query->where('academic_group_id', $groupId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Enroll a student in an academic group with validation checks.
     *
     * @param array $data Enrollment data including student_id, academic_group_id, and start_date
     * @param string $enrolledBy The user ID performing the enrollment
     * @return AcademicEnrollment
     */
    public function enroll(array $data, string $enrolledBy): AcademicEnrollment
    {
        return DB::transaction(function () use ($data, $enrolledBy) {
            $student = Student::findOrFail($data['student_id']);
            $group = AcademicGroup::findOrFail($data['academic_group_id']);

            if ($group->status !== 'active') {
                throw new \Exception('El grupo no está activo.');
            }

            if ($group->vacancies_available <= 0) {
                throw new \Exception('El grupo no tiene vacantes disponibles.');
            }

            $existingEnrollment = AcademicEnrollment::where('student_id', $student->id)
                ->where('academic_group_id', $group->id)
                ->where('status', 'active')
                ->first();

            if ($existingEnrollment) {
                throw new \Exception('El estudiante ya está matriculado en este grupo.');
            }

            $enrollment = AcademicEnrollment::create([
                'student_id' => $student->id,
                'academic_group_id' => $group->id,
                'academic_plan_id' => $group->plan_id,
                'enrolled_by' => $enrolledBy,
                'status' => 'active',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $group->increment('current_enrollments');

            return $enrollment->load(['student.person', 'group.plan']);
        });
    }

    /**
     * Freeze an active enrollment for a specified period.
     *
     * @param int $enrollmentId The enrollment ID
     * @param string $reason Reason for the freeze
     * @param string $freezeFrom Freeze start date (Y-m-d)
     * @param string $freezeUntil Freeze end date (Y-m-d)
     * @return AcademicEnrollment
     */
    public function freeze(int $enrollmentId, string $reason, string $freezeFrom, string $freezeUntil): AcademicEnrollment
    {
        return DB::transaction(function () use ($enrollmentId, $reason, $freezeFrom, $freezeUntil) {
            $enrollment = AcademicEnrollment::findOrFail($enrollmentId);

            if ($enrollment->status !== 'active') {
                throw new \Exception('Solo se pueden congelar matrículas activas.');
            }

            $freeze = \App\Academy\Models\AcademicFreeze::create([
                'enrollment_id' => $enrollmentId,
                'student_id' => $enrollment->student_id,
                'reason' => $reason,
                'freeze_from' => $freezeFrom,
                'freeze_until' => $freezeUntil,
                'status' => 'active',
            ]);

            $enrollment->update(['status' => 'frozen']);

            return $enrollment->load(['student.person', 'group.plan']);
        });
    }

    /**
     * Transfer an active enrollment from one group to another.
     *
     * @param int $enrollmentId The enrollment ID
     * @param int $newGroupId The destination group ID
     * @param string|null $transferDate Transfer date (Y-m-d), defaults to today
     * @param string|null $notes Optional transfer notes
     * @return AcademicEnrollment
     */
    public function transfer(int $enrollmentId, int $newGroupId, ?string $transferDate, ?string $notes): AcademicEnrollment
    {
        return DB::transaction(function () use ($enrollmentId, $newGroupId, $transferDate, $notes) {
            $enrollment = AcademicEnrollment::findOrFail($enrollmentId);
            $newGroup = AcademicGroup::findOrFail($newGroupId);

            if ($enrollment->status !== 'active') {
                throw new \Exception('Solo se pueden transferir matrículas activas.');
            }

            if ($newGroup->status !== 'active') {
                throw new \Exception('El grupo destino no está activo.');
            }

            $oldGroup = $enrollment->group;

            $enrollment->update([
                'academic_group_id' => $newGroupId,
                'transfer_date' => $transferDate ?? now()->format('Y-m-d'),
                'transfer_notes' => $notes,
            ]);

            $oldGroup->decrement('current_enrollments');
            $newGroup->increment('current_enrollments');

            return $enrollment->load(['student.person', 'group.plan']);
        });
    }
}
