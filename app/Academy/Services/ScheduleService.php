<?php

namespace App\Academy\Services;

use App\Shared\Models\TeacherSchedule;
use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ScheduleService
{
    /**
     * Get a paginated list of groups with optional filters.
     *
     * @param int|null $professorId Filter by professor ID
     * @param int|null $dayOfWeek Filter by day of week
     * @param array|null $ageRange Filter by age range [min, max]
     * @param int|null $planId Filter by academic plan ID
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getGroups($professorId = null, $dayOfWeek = null, $ageRange = null, $planId = null)
    {
        $query = AcademicGroup::with(['plan', 'professor.person', 'enrollments.student.person']);

        if ($professorId) {
            $query->where('professor_id', $professorId);
        }

        if ($dayOfWeek !== null) {
            $query->whereRaw("FIND_IN_SET(?, days_of_week)", [$dayOfWeek]);
        }

        if ($ageRange) {
            $query->whereBetween('min_age', [$ageRange[0], $ageRange[1]]);
        }

        if ($planId) {
            $query->where('plan_id', $planId);
        }

        return $query->orderBy('name')->paginate(15);
    }

    /**
     * Get a single group by ID with all related data.
     *
     * @param int $id The group ID
     * @return AcademicGroup
     */
    public function getGroup(int $id): AcademicGroup
    {
        return AcademicGroup::with(['plan', 'professor.person', 'enrollments.student.person'])->findOrFail($id);
    }

    /**
     * Create a new academic group.
     *
     * @param array $data Group data
     * @return AcademicGroup
     */
    public function create(array $data): AcademicGroup
    {
        return AcademicGroup::create($data)->load(['plan', 'professor.person']);
    }

    /**
     * Update an existing academic group.
     *
     * @param int $id The group ID
     * @param array $data Updated group data
     * @return AcademicGroup
     */
    public function update(int $id, array $data): AcademicGroup
    {
        $group = AcademicGroup::findOrFail($id);
        $group->update($data);
        return $group->fresh()->load(['plan', 'professor.person']);
    }

    /**
     * Get all active students enrolled in a group.
     *
     * @param int $groupId The academic group ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getGroupStudents(int $groupId)
    {
        return AcademicEnrollment::with('student.person')
            ->where('group_id', $groupId)
            ->where('status', 'active')
            ->get();
    }

    /**
     * Update the active status of a group.
     *
     * @param int $id The group ID
     * @param string $status The new status ('active' or 'inactive')
     * @return AcademicGroup
     */
    public function updateStatus(int $id, string $status): AcademicGroup
    {
        $group = AcademicGroup::findOrFail($id);
        $isActive = $status === 'active';
        $group->update(['is_active' => $isActive]);
        return $group->fresh()->load(['plan', 'professor.person']);
    }

    /**
     * Create a teacher schedule block with overlap validation.
     *
     * @param array $data Teacher schedule block data
     * @return TeacherSchedule
     */
    public function storeTeacherBlock(array $data): TeacherSchedule
    {
        $this->validateOverlap(
            $data['employee_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time']
        );

        return TeacherSchedule::create($data)->load('employee.person');
    }

    /**
     * Update a teacher schedule block with overlap validation.
     *
     * @param int $id The teacher schedule block ID
     * @param array $data Updated block data
     * @return TeacherSchedule
     */
    public function updateTeacherBlock(int $id, array $data): TeacherSchedule
    {
        $block = TeacherSchedule::findOrFail($id);

        $employeeId = $data['employee_id'] ?? $block->employee_id;
        $dayOfWeek = $data['day_of_week'] ?? $block->day_of_week;
        $startTime = $data['start_time'] ?? $block->start_time;
        $endTime = $data['end_time'] ?? $block->end_time;

        $this->validateOverlap($employeeId, $dayOfWeek, $startTime, $endTime, $id);

        $block->update($data);

        return $block->fresh()->load('employee.person', 'group');
    }

    /**
     * Delete a teacher schedule block.
     *
     * @param int $id The teacher schedule block ID
     * @return bool
     */
    public function deleteTeacherBlock(int $id): bool
    {
        $block = TeacherSchedule::findOrFail($id);
        return $block->delete();
    }

    /**
     * Get teacher schedule blocks for an employee, optionally filtered by day.
     *
     * @param int $employeeId The employee ID
     * @param int|null $dayOfWeek Filter by day of week
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getTeacherBlocks(int $employeeId, ?int $dayOfWeek = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = TeacherSchedule::where('employee_id', $employeeId)->with('group');

        if ($dayOfWeek !== null) {
            $query->where('day_of_week', $dayOfWeek);
        }

        return $query->orderBy('day_of_week')->orderBy('start_time')->get();
    }

    /**
     * Get merged continuous shifts for a teacher on a given date.
     *
     * @param int $employeeId The employee ID
     * @param string $date The date (Y-m-d)
     * @return array List of merged shifts with start, end, duration, and blocks
     */
    public function getContinuousShifts(int $employeeId, string $date): array
    {
        $carbon = Carbon::parse($date);
        $dayOfWeek = $carbon->dayOfWeek;

        $blocks = TeacherSchedule::where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->orderBy('start_time')
            ->get();

        if ($blocks->isEmpty()) {
            return [];
        }

        $shifts = [];
        $currentShift = [
            'start' => $blocks->first()->start_time,
            'end' => $blocks->first()->end_time,
            'blocks' => [$blocks->first()],
        ];

        for ($i = 1; $i < $blocks->count(); $i++) {
            $prevEnd = Carbon::parse($currentShift['end']);
            $nextStart = Carbon::parse($blocks[$i]->start_time);

            $gapMinutes = $prevEnd->diffInMinutes($nextStart);

            if ($gapMinutes <= 30) {
                $currentShift['end'] = $blocks[$i]->end_time;
                $currentShift['blocks'][] = $blocks[$i];
            } else {
                $currentShift['duration_minutes'] = Carbon::parse($currentShift['start'])
                    ->diffInMinutes(Carbon::parse($currentShift['end']));
                $shifts[] = $currentShift;

                $currentShift = [
                    'start' => $blocks[$i]->start_time,
                    'end' => $blocks[$i]->end_time,
                    'blocks' => [$blocks[$i]],
                ];
            }
        }

        $currentShift['duration_minutes'] = Carbon::parse($currentShift['start'])
            ->diffInMinutes(Carbon::parse($currentShift['end']));
        $shifts[] = $currentShift;

        return $shifts;
    }

    private function validateOverlap(int $employeeId, int $dayOfWeek, string $startTime, string $endTime, ?int $excludeId = null): void
    {
        $query = TeacherSchedule::where('employee_id', $employeeId)
            ->where('day_of_week', $dayOfWeek)
            ->where(function ($q) use ($startTime, $endTime) {
                $q->whereBetween('start_time', [$startTime, $endTime])
                    ->orWhereBetween('end_time', [$startTime, $endTime])
                    ->orWhere(function ($q2) use ($startTime, $endTime) {
                        $q2->where('start_time', '<', $startTime)
                            ->where('end_time', '>', $endTime);
                    });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw new \Exception('El bloque horario se superpone con otro existente para este empleado.');
        }
    }
}
