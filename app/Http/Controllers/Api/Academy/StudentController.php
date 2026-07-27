<?php

namespace App\Http\Controllers\Api\Academy;

use App\Academy\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StudentController extends Controller
{
    public function __construct(private StudentService $studentService) {}

    public function index(Request $request): JsonResponse
    {
        $students = $this->studentService->getStudents(
            $request->search,
            $request->is_active,
            $request->group_by,
            $request->age_range
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $students->items(),
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'person.first_name' => 'required|string|max:100',
            'person.last_name' => 'required|string|max:100',
            'person.ci' => 'required|string|max:20|unique:people,ci',
            'person.born_date' => 'required|date',
            'person.phone' => 'nullable|string|max:20',
            'person.email' => 'nullable|email|max:255|unique:people,email',
            'person.address' => 'nullable|string|max:255',
            'emergency_contact' => 'nullable|array',
            'emergency_contact.name' => 'required_with:emergency_contact|string',
            'emergency_contact.phone' => 'required_with:emergency_contact|string',
            'emergency_contact.relationship' => 'required_with:emergency_contact|string',
            'medical_note' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:500',
        ]);

        $student = $this->studentService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $student,
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $student = $this->studentService->getStudent($id);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'person.first_name' => 'sometimes|string|max:100',
            'person.last_name' => 'sometimes|string|max:100',
            'person.ci' => 'sometimes|string|max:20',
            'person.born_date' => 'sometimes|date',
            'person.phone' => 'nullable|string|max:20',
            'person.email' => 'nullable|email|max:255',
            'person.address' => 'nullable|string|max:255',
            'emergency_contact' => 'nullable|array',
            'medical_note' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
            'photo_url' => 'nullable|string|max:500',
        ]);

        $student = $this->studentService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    public function suspend(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'until' => 'nullable|date',
        ]);

        $student = $this->studentService->suspend($id, $validated['reason'], $validated['until'] ?? null);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }

    public function reactivate(int $id): JsonResponse
    {
        $student = $this->studentService->reactivate($id);

        return response()->json([
            'success' => true,
            'data' => $student,
        ]);
    }
}
