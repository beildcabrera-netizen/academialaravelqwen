<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\CardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CardController extends Controller
{
    public function __construct(private CardService $cardService) {}

    public function show(int $personId): JsonResponse
    {
        $card = $this->cardService->getByPersonId($personId);

        return response()->json([
            'success' => true,
            'data' => $card,
        ]);
    }

    public function reprint(int $personId): JsonResponse
    {
        $card = $this->cardService->reprint($personId);

        return response()->json([
            'success' => true,
            'data' => $card,
        ]);
    }
}
