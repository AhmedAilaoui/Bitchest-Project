<?php

namespace App\Http\Controllers;

use App\Models\ClientRequest;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientRequestController extends Controller
{
    private NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Un utilisateur non authentifié soumet une demande d'inscription.
     * On stocke l'email fourni sans user_id (sera créé lors de l'approbation).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => 'required|email|unique:users,email', // Vérifier que l'email n'existe pas déjà
        ]);

        // Normaliser l'email
        $email = trim(strtolower($data['email']));

        // Empêcher plusieurs demandes en attente pour le même email
        $alreadyPending = ClientRequest::where('email', $email)
            ->where('is_approved', false)
            ->where('is_rejected', false)
            ->exists();

        if ($alreadyPending) {
            return $this->errorResponse(
                'Une demande est déjà en attente pour cet email.',
                null,
                422
            );
        }

        $req = ClientRequest::create([
            'user_id'     => null, // Pas d'utilisateur encore, sera créé lors de l'approbation
            'email'       => $email,
            'is_approved' => false,
            'is_rejected' => false,
        ]);

        // Notifier tous les admins de la nouvelle demande
        $this->notificationService->notifyAdmins(
            "📋 Nouvelle demande d'inscription de : {$email}"
        );

        return $this->successResponse(
            ['request' => $req],
            'Demande d\'inscription soumise avec succès. L\'administrateur examinera votre demande.',
            201
        );
    }
}
