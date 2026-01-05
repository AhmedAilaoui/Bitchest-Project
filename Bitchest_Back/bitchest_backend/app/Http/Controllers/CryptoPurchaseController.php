<?php

namespace App\Http\Controllers;

use App\Services\CryptoPurchaseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CryptoPurchaseController extends Controller
{
    private CryptoPurchaseService $service;

    public function __construct(CryptoPurchaseService $service)
    {
        $this->service = $service;
    }

    public function buy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crypto_id' => 'required|integer|exists:cryptocurrencies,id',
            'quantity'  => 'required|numeric|min:0.00000001',
        ]);

        try {
            $tx = $this->service->buy($request->user(), $data['crypto_id'], (float)$data['quantity']);
            return $this->successResponse(
                ['transaction' => $tx],
                'Achat effectué avec succès',
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }

    public function sell(Request $request): JsonResponse
    {
        $data = $request->validate([
            'crypto_id' => 'required|integer|exists:cryptocurrencies,id',
            'quantity'  => 'required|numeric|min:0.00000001',
        ]);

        try {
            $tx = $this->service->sell($request->user(), $data['crypto_id'], (float)$data['quantity']);
            return $this->successResponse(
                ['transaction' => $tx],
                'Vente effectuée avec succès',
                201
            );
        } catch (ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), null, 422);
        }
    }
}
