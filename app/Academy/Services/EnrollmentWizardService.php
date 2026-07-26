<?php

namespace App\Academy\Services;

use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use App\Shared\Models\Student;
use Illuminate\Support\Facades\DB;

class EnrollmentWizardService
{
    /**
     * Get the wizard step definitions for the enrollment process.
     *
     * @return array<string, array{title: string, description: string}>
     */
    public function getSteps(): array
    {
        return [
            'personal_data' => [
                'title' => 'Datos Personales',
                'description' => 'Información básica del estudiante',
            ],
            'plan_selection' => [
                'title' => 'Selección de Plan y Grupo',
                'description' => 'Elegir plan, grupo y verificar disponibilidad',
            ],
            'payment' => [
                'title' => 'Pago de Inscripción',
                'description' => 'Registrar pago de matrícula',
            ],
            'card' => [
                'title' => 'Generación de Tarjeta',
                'description' => 'Generar tarjeta con código de barras',
            ],
        ];
    }

    /**
     * Get available groups for a plan that have open capacity.
     *
     * @param int $planId The academic plan ID
     * @param int|null $studentId Optionally exclude groups the student is already enrolled in
     * @return \Illuminate\Support\Collection
     */
    public function getAvailableGroups(int $planId, ?int $studentId = null): \Illuminate\Support\Collection
    {
        $query = AcademicGroup::with(['plan', 'professor.person'])
            ->where('plan_id', $planId)
            ->where('status', 'active')
            ->whereRaw('current_enrollments < max_capacity');

        if ($studentId) {
            $query->whereDoesntHave('academicEnrollments', function ($q) use ($studentId) {
                $q->where('student_id', $studentId)
                    ->where('status', 'active');
            });
        }

        return $query->get();
    }

    /**
     * Validate whether a student can be enrolled in a specific group.
     *
     * @param int $studentId The student ID
     * @param int $groupId The academic group ID
     * @return string[] List of validation errors (empty if valid)
     */
    public function validateEnrollment(int $studentId, int $groupId): array
    {
        $errors = [];

        $group = AcademicGroup::findOrFail($groupId);
        $student = Student::findOrFail($studentId);

        if ($group->status !== 'active') {
            $errors[] = 'El grupo no está activo.';
        }

        if ($group->vacancies_available <= 0) {
            $errors[] = 'El grupo no tiene vacantes disponibles.';
        }

        $existingEnrollment = AcademicEnrollment::where('student_id', $studentId)
            ->where('academic_group_id', $groupId)
            ->where('status', 'active')
            ->first();

        if ($existingEnrollment) {
            $errors[] = 'El estudiante ya está matriculado en este grupo.';
        }

        if (! is_null($group->min_age) && ! is_null($group->max_age)) {
            $age = $student->birth_date ? now()->diffInYears($student->birth_date) : null;
            if ($age !== null && ($age < $group->min_age || $age > $group->max_age)) {
                $errors[] = "El estudiante no cumple con el rango de edad del grupo ({$group->min_age}-{$group->max_age} años).";
            }
        }

        return $errors;
    }

    /**
     * Complete a full enrollment including validation, enrollment creation, and card generation.
     *
     * @param array $data Enrollment data including student_id, group_id, and start_date
     * @param string $enrolledBy The user ID performing the enrollment
     * @return array{enrollment: AcademicEnrollment, card: Card}
     */
    public function completeEnrollment(array $data, string $enrolledBy): array
    {
        return DB::transaction(function () use ($data, $enrolledBy) {
            $studentId = $data['student_id'];
            $groupId = $data['group_id'];

            $validationErrors = $this->validateEnrollment($studentId, $groupId);
            if (! empty($validationErrors)) {
                throw new \Exception(implode(' ', $validationErrors));
            }

            $student = Student::findOrFail($studentId);
            $group = AcademicGroup::with('plan')->findOrFail($groupId);

            $enrollment = AcademicEnrollment::create([
                'student_id' => $studentId,
                'academic_group_id' => $groupId,
                'academic_plan_id' => $group->plan_id,
                'enrolled_by' => $enrolledBy,
                'status' => 'active',
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $group->increment('current_enrollments');

            $cardService = new \App\Shared\Services\CardService();
            $card = $cardService->generate($student->person_id);

            return [
                'enrollment' => $enrollment->load(['student.person', 'group.plan']),
                'card' => $card,
            ];
        });
    }
}
