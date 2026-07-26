<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\CashService;
use App\Shared\Models\CashSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CashController extends Controller
{
    public function __construct(private CashService $cashService) {}

    public function index(Request $request): JsonResponse
    {
        $sessions = $this->cashService->getSessions(
            $request->user(),
            $request->status
        );

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $sessions->items(),
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_amount' => 'required|numeric|min:0',
            'shift' => 'required|in:morning,afternoon,evening',
        ]);

        $session = $this->cashService->openSession(
            $request->user(),
            $validated['opening_amount'],
            $validated['shift']
        );

        return response()->json([
            'success' => true,
            'data' => $session->load('user.person'),
        ], 201);
    }

    public function show(CashSession $cashSession): JsonResponse
    {
        $session = $this->cashService->getSession($cashSession->id);

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    public function close(Request $request, CashSession $cashSession): JsonResponse
    {
        $validated = $request->validate([
            'closing_amount' => 'required|numeric|min:0',
        ]);

        $session = $this->cashService->closeSession(
            $cashSession,
            $validated['closing_amount'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    public function forceClose(Request $request, CashSession $cashSession): JsonResponse
    {
        $validated = $request->validate([
            'closing_amount' => 'required|numeric|min:0',
            'notes' => 'required|string|min:10|max:500',
        ]);

        $session = $this->cashService->forceClose(
            $cashSession,
            $validated['closing_amount'],
            $request->user(),
            $validated['notes']
        );

        return response()->json([
            'success' => true,
            'data' => $session,
        ]);
    }

    public function movements(CashSession $cashSession): JsonResponse
    {
        $session = $this->cashService->getSession($cashSession->id);

        return response()->json([
            'success' => true,
            'data' => [
                'movements' => $session->movements,
                'expected' => $this->cashService->calculateExpected($session),
            ],
        ]);
    }

    public function addMovement(Request $request, CashSession $cashSession): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            'module' => 'required|in:academy,store,general',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:255',
        ]);

        $movement = $this->cashService->addMovement(
            $cashSession,
            $validated['type'],
            $validated['module'],
            $validated['amount'],
            $validated['description'],
            $request->user()
        );

        return response()->json([
            'success' => true,
            'data' => $movement,
        ], 201);
    }
}
