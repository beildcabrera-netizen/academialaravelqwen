<?php

namespace App\Academy\Services;

use App\Shared\Models\Student;
use App\Shared\Models\Person;
use Illuminate\Support\Facades\DB;

class StudentService
{
    /**
     * Get a paginated list of students with optional filters.
     *
     * @param string|null $search Search by name or CI
     * @param bool|null $isActive Filter by active status
     * @param int|null $groupBy Filter by academic group ID
     * @param array|null $ageRange Filter by age range [min, max]
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getStudents($search = null, $isActive = null, $groupBy = null, $ageRange = null)
    {
        $query = Student::with(['person', 'academicEnrollments.group.plan']);

        if ($search) {
            $query->whereHas('person', function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('ci', 'like', "%{$search}%");
            });
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        if (! empty($groupBy)) {
            $query->whereHas('academicEnrollments', function ($q) use ($groupBy) {
                $q->where('academic_group_id', $groupBy);
            });
        }

        if (! empty($ageRange)) {
            $query->whereRaw('TIMESTAMPDIFF(YEAR, person.born_date, CURDATE()) BETWEEN ? AND ?', [$ageRange[0], $ageRange[1]]);
        }

        return $query->orderBy('id', 'desc')->paginate(15);
    }

    /**
     * Get a single student by ID with all related data.
     *
     * @param int $id The student ID
     * @return Student
     */
    public function getStudent(int $id): Student
    {
        return Student::with([
            'person',
            'academicEnrollments.group.plan',
            'academicEnrollments.payments',
            'academicFreezes',
            'creditAdjustments',
        ])->findOrFail($id);
    }

    /**
     * Create a new student with their person record.
     *
     * @param array $data Student data including person sub-array
     * @return Student
     */
    public function create(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $person = Person::create($data['person']);

            $student = Student::create([
                'person_id' => $person->id,
                'birth_date' => $data['person']['born_date'],
                'emergency_contact' => $data['emergency_contact'] ?? null,
                'medical_note' => $data['medical_note'] ?? null,
                'notes' => $data['notes'] ?? null,
                'photo_url' => $data['photo_url'] ?? null,
            ]);

            return $student->load('person');
        });
    }

    /**
     * Update a student and their person record.
     *
     * @param int $id The student ID
     * @param array $data Updated student data
     * @return Student
     */
    public function update(int $id, array $data): Student
    {
        $student = Student::findOrFail($id);

        DB::transaction(function () use ($student, $data) {
            if (! empty($data['person'])) {
                $student->person->update($data['person']);
            }

            if (! empty($data['emergency_contact'])) {
                $student->update(['emergency_contact' => $data['emergency_contact']]);
            }

            if (array_key_exists('medical_note', $data)) {
                $student->update(['medical_note' => $data['medical_note']]);
            }

            if (array_key_exists('notes', $data)) {
                $student->update(['notes' => $data['notes']]);
            }

            if (! empty($data['photo_url'])) {
                $student->update(['photo_url' => $data['photo_url']]);
            }
        });

        return $student->fresh()->load('person');
    }

    /**
     * Suspend a student account with a reason and optional end date.
     *
     * @param int $id The student ID
     * @param string $reason Reason for suspension
     * @param string|null $until Suspension end date (Y-m-d), null for indefinite
     * @return Student
     */
    public function suspend(int $id, string $reason, ?string $until): Student
    {
        $student = Student::findOrFail($id);

        $student->update([
            'is_active' => false,
            'suspension_reason' => $reason,
            'suspended_until' => $until,
        ]);

        return $student->fresh()->load('person');
    }

    /**
     * Reactivate a suspended student account.
     *
     * @param int $id The student ID
     * @return Student
     */
    public function reactivate(int $id): Student
    {
        $student = Student::findOrFail($id);

        $student->update([
            'is_active' => true,
            'suspension_reason' => null,
            'suspended_until' => null,
        ]);

        return $student->fresh()->load('person');
    }
}
