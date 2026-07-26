<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use Illuminate\Support\Facades\DB;

class PlanService
{
    /**
     * Get a paginated list of active academic plans.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getAll(): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return AcademicPlan::where('is_active', true)
            ->orderByDesc('created_at')
            ->paginate(15);
    }

    /**
     * Get a single academic plan by ID with group count.
     *
     * @param int $id The plan ID
     * @return AcademicPlan
     */
    public function get(int $id): AcademicPlan
    {
        return AcademicPlan::withCount('academicGroups')->findOrFail($id);
    }

    /**
     * Create a new academic plan.
     *
     * @param array $data Plan data
     * @return AcademicPlan
     */
    public function create(array $data): AcademicPlan
    {
        return AcademicPlan::create($data);
    }

    /**
     * Update an existing academic plan.
     *
     * @param int $id The plan ID
     * @param array $data Updated plan data
     * @return AcademicPlan
     */
    public function update(int $id, array $data): AcademicPlan
    {
        $plan = AcademicPlan::findOrFail($id);
        $plan->update($data);
        return $plan->fresh();
    }

    /**
     * Soft-delete a plan by setting it to inactive.
     *
     * @param int $id The plan ID
     * @return bool
     */
    public function delete(int $id): bool
    {
        $plan = AcademicPlan::findOrFail($id);

        if ($plan->academicGroups()->where('status', 'active')->exists()) {
            throw new \Exception('No se puede eliminar un plan con grupos activos.');
        }

        $plan->update(['is_active' => false]);
        return true;
    }
}
