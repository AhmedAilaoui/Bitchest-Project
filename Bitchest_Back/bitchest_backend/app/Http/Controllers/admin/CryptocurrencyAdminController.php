<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cryptocurrency;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CryptocurrencyAdminController extends Controller
{
    /**
     * Créer une nouvelle crypto
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'          => 'required|string|max:255|unique:cryptocurrencies,name',
            'symbol'        => 'required|string|max:10|unique:cryptocurrencies,symbol',
            'current_price' => 'required|numeric|min:0.00000001',
            'change24h'     => 'nullable|numeric',
            'market_cap'    => 'nullable|numeric|min:0',
            'in_stock'      => 'boolean',
            'image'         => 'nullable|string',
        ]);

        try {
            $crypto = Cryptocurrency::create([
                'name'          => $data['name'],
                'symbol'        => strtoupper($data['symbol']),
                'current_price' => $data['current_price'],
                'change24h'     => $data['change24h'] ?? 0,
                'market_cap'    => $data['market_cap'] ?? 0,
                'in_stock'      => $data['in_stock'] ?? true,
                'image'         => $data['image'] ?? null,
            ]);

            return $this->successResponse(
                ['crypto' => $crypto],
                'Crypto créée avec succès',
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        }
    }

    /**
     * Modifier une crypto
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $crypto = Cryptocurrency::findOrFail($id);

        $data = $request->validate([
            'name'          => 'sometimes|string|max:255|unique:cryptocurrencies,name,' . $id,
            'symbol'        => 'sometimes|string|max:10|unique:cryptocurrencies,symbol,' . $id,
            'current_price' => 'sometimes|numeric|min:0.00000001',
            'change24h'     => 'sometimes|numeric',
            'market_cap'    => 'sometimes|numeric|min:0',
            'in_stock'      => 'boolean',
            'image'         => 'nullable|string',
        ]);

        try {
            if (isset($data['symbol'])) {
                $data['symbol'] = strtoupper($data['symbol']);
            }

            $crypto->update($data);

            return $this->successResponse(
                ['crypto' => $crypto],
                'Crypto modifiée avec succès'
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        }
    }

    /**
     * Supprimer une crypto
     */
    public function destroy(int $id): JsonResponse
    {
        $crypto = Cryptocurrency::findOrFail($id);

        // Optionnel: vérifier si la crypto est utilisée dans des transactions
        if ($crypto->transactions()->exists()) {
            return $this->errorResponse(
                'Impossible de supprimer une crypto avec des transactions',
                null,
                403
            );
        }

        $crypto->delete();

        return $this->successResponse(null, 'Crypto supprimée avec succès');
    }
}
