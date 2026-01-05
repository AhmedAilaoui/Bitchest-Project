<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientRequest;
use App\Models\User;
use App\Services\NotificationService;
use App\Mail\ApprovalMail;
use App\Mail\RejectionMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ClientRequestAdminController extends Controller
{
    private NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function index(): JsonResponse
    {
        $requests = ClientRequest::with('user:id,first_name,last_name,email')
            ->latest()
            ->get();

        return $this->successResponse($requests, 'Demandes récupérées avec succès');
    }

    public function approve(int $id, Request $request): JsonResponse
    {
        try {
            $req = ClientRequest::findOrFail($id);
            
            // Valider les données (user_id et password sont optionnels)
            $data = $request->validate([
                'user_id' => 'sometimes|nullable|integer|exists:users,id',
                'password' => 'sometimes|nullable|string',
            ]);
            
            $updateData = [
                'is_approved' => true, 
                'is_rejected' => false
            ];
            
            // Si un user_id est fourni, l'associer à la demande
            if (isset($data['user_id']) && $data['user_id'] !== null) {
                $updateData['user_id'] = $data['user_id'];
            }
            
            $req->update($updateData);
            
            // Recharger la relation user si elle existe
            $req->load('user:id,first_name,last_name,email');

            // Créer une notification et envoyer un email pour l'utilisateur si la demande est associée à un user
            if ($req->user_id) {
                $user = User::find($req->user_id);
                if ($user) {
                    // Notification
                    $this->notificationService->notify(
                        $req->user_id,
                        "✅ Votre demande d'inscription a été approuvée ! Vous pouvez maintenant vous connecter."
                    );

                    // Email d'approbation (avec mot de passe si fourni)
                    try {
                        $password = $data['password'] ?? '';
                        Mail::to($req->email)->send(new ApprovalMail($req->email, $user->first_name, $password));
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi de l\'email d\'approbation', [
                            'email' => $req->email,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            } else {
                // Si pas de user_id, envoyer quand même un email d'approbation à l'email de la demande
                try {
                    $password = $data['password'] ?? '';
                    Mail::to($req->email)->send(new ApprovalMail($req->email, '', $password));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi de l\'email d\'approbation', [
                        'email' => $req->email,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return $this->successResponse(
                ['request' => $req],
                'Demande approuvée avec succès'
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->errorResponse('Erreur de validation', $e->errors(), 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erreur lors de l\'approbation', [
                'request_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->errorResponse('Erreur lors de l\'approbation: ' . $e->getMessage(), null, 500);
        }
    }

    public function reject(int $id, Request $request): JsonResponse
    {
        $req = ClientRequest::findOrFail($id);
        
        // Récupérer la raison du rejet si fournie
        $reason = $request->input('reason', '');
        
        $req->update(['is_approved' => false, 'is_rejected' => true]);

        // Créer une notification et envoyer un email pour l'utilisateur si la demande est associée à un user
        if ($req->user_id) {
            $user = User::find($req->user_id);
            $firstName = $user ? $user->first_name : '';
            
            // Notification
            $this->notificationService->notify(
                $req->user_id,
                "❌ Votre demande d'inscription a été rejetée. Veuillez contacter le support pour plus d'informations."
            );

            // Email de rejet
            try {
                Mail::to($req->email)->send(new RejectionMail($req->email, $firstName, $reason));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi de l\'email de rejet', [
                    'email' => $req->email,
                    'error' => $e->getMessage()
                ]);
            }
        } else {
            // Si pas de user_id, envoyer quand même un email de rejet à l'email de la demande
            try {
                Mail::to($req->email)->send(new RejectionMail($req->email, '', $reason));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Erreur lors de l\'envoi de l\'email de rejet', [
                    'email' => $req->email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $this->successResponse(
            ['request' => $req],
            'Demande rejetée avec succès'
        );
    }
}
