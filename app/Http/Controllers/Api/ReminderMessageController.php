<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\ReminderMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReminderMessageController extends Controller
{
    public function __construct(private ReminderMessageService $reminderService) {}

    public function index(Request $request): JsonResponse
    {
        $messages = $this->reminderService->getAll(
            $request->type,
            $request->is_active
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $messages->items(),
                'current_page' => $messages->currentPage(),
                'last_page' => $messages->lastPage(),
                'per_page' => $messages->perPage(),
                'total' => $messages->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:payment_due,attendance',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'recipient' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $message = $this->reminderService->create($validated);

        return response()->json([
            'success' => true,
            'data' => $message,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'sometimes|in:payment_due,attendance',
            'title' => 'sometimes|string|max:255',
            'message' => 'sometimes|string',
            'recipient' => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $message = $this->reminderService->update($id, $validated);

        return response()->json([
            'success' => true,
            'data' => $message,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->reminderService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Mensaje desactivado correctamente.',
        ]);
    }
}
