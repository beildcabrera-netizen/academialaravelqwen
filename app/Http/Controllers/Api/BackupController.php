<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\BackupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class BackupController extends Controller
{
    public function __construct(private BackupService $backupService) {}

    public function index(): JsonResponse
    {
        $backups = $this->backupService->getHistory();

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $backups->items(),
                'current_page' => $backups->currentPage(),
                'last_page' => $backups->lastPage(),
                'per_page' => $backups->perPage(),
                'total' => $backups->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $backup = $this->backupService->createManual(
            $validated['notes'] ?? null,
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'data' => $backup,
        ], 201);
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $backup = $this->backupService->restore($id, $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => $backup,
            'message' => 'Backup restaurado correctamente.',
        ]);
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:zip,sql,gz|max:102400',
            'notes' => 'nullable|string|max:500',
        ]);

        $file = $request->file('file');
        $tempPath = $file->store('backups/temp');

        try {
            $backup = $this->backupService->import(
                storage_path("app/{$tempPath}"),
                $validated['notes'] ?? "Importacion de {$file->getClientOriginalName()}",
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'data' => $backup,
                'message' => 'Backup importado correctamente.',
            ]);
        } finally {
            @unlink(storage_path("app/{$tempPath}"));
        }
    }
}
