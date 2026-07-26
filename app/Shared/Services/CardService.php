<?php

namespace App\Shared\Services;

use App\Shared\Models\Card;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CardService
{
    /**
     * Get a card by the associated person ID.
     *
     * @param int $personId The person ID to look up
     *
     * @return Card|null
     */
    public function getByPersonId(int $personId): ?Card
    {
        return Card::where('person_id', $personId)->first();
    }

    /**
     * Generate a new card for a person, or return existing one.
     *
     * @param int $personId The person ID to generate a card for
     *
     * @return Card
     */
    public function generate(int $personId): Card
    {
        $existing = $this->getByPersonId($personId);
        if ($existing) {
            return $existing;
        }

        $barcode = $this->generateBarcode();

        return Card::create([
            'person_id' => $personId,
            'barcode' => $barcode,
            'barcode_type' => 'code128',
            'is_active' => true,
            'issued_at' => now(),
        ]);
    }

    /**
     * Reprint an existing card, or generate a new one if none exists.
     *
     * @param int $personId The person ID
     *
     * @return Card
     */
    public function reprint(int $personId): Card
    {
        $card = $this->getByPersonId($personId);
        if (! $card) {
            $card = $this->generate($personId);
        }
        return $card;
    }

    private function generateBarcode(): string
    {
        do {
            $barcode = 'ACAD-' . strtoupper(Str::random(6));
        } while (Card::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
