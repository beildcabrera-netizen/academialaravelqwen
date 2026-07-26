<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use App\Shared\Models\Employee;
use Illuminate\Support\Facades\DB;

class GroupService
{
    /**
     * Get a paginated list of groups with optional filters.
     *
     * @param int|null $planId Filter by academic plan ID
     * @param int|null $professorId Filter by professor ID
     * @param string|null $status Filter by status
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll($planId = null, $professorId = null, $status = null): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = AcademicGroup::with(['plan', 'professor.person']);

        if ($planId) {
            $query->where('plan_id', $planId);
        }

        if ($professorId) {
            $query->where('professor_id', $professorId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('created_at')->paginate(15);
    }

    /**
     * Get a single group by ID with related data.
     *
     * @param int $id The group ID
     * @return AcademicGroup
     */
    public function get(int $id): AcademicGroup
    {
        return AcademicGroup::with(['plan', 'professor.person', 'academicEnrollments.student.person'])->findOrFail($id);
    }

    /**
     * Create a new group with schedule overlap validation.
     *
     * @param array $data Group data
     * @return AcademicGroup
     */
    public function create(array $data): AcademicGroup
    {
        $this->validateScheduleOverlap($data);

        return AcademicGroup::create($data)->load(['plan', 'professor.person']);
    }

    /**
     * Update an existing group with schedule overlap validation.
     *
     * @param int $id The group ID
     * @param array $data Updated group data
     * @return AcademicGroup
     */
    public function update(int $id, array $data): AcademicGroup
    {
        $group = AcademicGroup::findOrFail($id);

        if (isset($data['day_of_week']) || isset($data['start_time']) || isset($data['end_time'])) {
            $this->validateScheduleOverlap($data, $id);
        }

        $group->update($data);
        return $group->fresh()->load(['plan', 'professor.person']);
    }

    /**
     * Soft-delete a group by setting it to inactive.
     *
     * @param int $id The group ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        $group = AcademicGroup::findOrFail($id);

        if ($group->academicEnrollments()->where('status', 'active')->exists()) {
            throw new \Exception('No se puede eliminar un grupo con matrículas activas.');
        }

        $group->update(['status' => 'inactive']);
        return true;
    }

    private function validateScheduleOverlap(array $data, ?int $excludeId = null): void
    {
        $query = AcademicGroup::where('professor_id', $data['professor_id'])
            ->where('day_of_week', $data['day_of_week'])
            ->where('status', 'active')
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                    ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                    ->orWhere(function ($q2) use ($data) {
                        $q2->where('start_time', '<=', $data['start_time'])
                            ->where('end_time', '>=', $data['end_time']);
                    });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        if ($query->exists()) {
            throw new \Exception('El profesor ya tiene un grupo en ese horario.');
        }
    }
}
