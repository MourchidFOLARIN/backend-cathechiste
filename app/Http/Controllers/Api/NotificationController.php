<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @group Notifications
 *
 * Notifications in-app persistées : liste filtrable, compteur de non-lus, marquage comme lu.
 *
 * @authenticated
 */
class NotificationController extends Controller
{
    /**
     * Lister les notifications
     *
     * @queryParam unread bool Ne retourner que les notifications non lues. Example: true
     * @queryParam type string Filtrer par type de notification. Example: App\Notifications\EvaluationScheduled
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $notifications = $request->user()
            ->notifications()
            ->when($request->boolean('unread'), fn ($query) => $query->whereNull('read_at'))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->orderByDesc('created_at')
            ->paginate(50);

        return NotificationResource::collection($notifications);
    }

    /**
     * Compter les notifications non lues
     *
     * @response 200 {"unread_count": 2}
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Marquer une notification comme lue
     *
     * @urlParam notification string required Identifiant UUID de la notification.
     */
    public function markAsRead(Request $request, string $notification): NotificationResource
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return new NotificationResource($record->fresh());
    }

    /**
     * Tout marquer comme lu
     *
     * @response 200 {"message": "Toutes les notifications ont été marquées comme lues."}
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Toutes les notifications ont été marquées comme lues.']);
    }

    /**
     * État de lecture des notifications d'évaluation
     *
     * Réservé au Directeur paroissial, au Curé et à l'administrateur.
     *
     * @queryParam evaluation_id int Filtrer par évaluation. Example: 1
     */
    public function readStatus(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()->isDirecteurParoissial() || $request->user()->isCurePrincipal() || $request->user()->isAdminTechnique(),
            403,
        );

        $notifications = DatabaseNotification::query()
            ->with('notifiable')
            ->where('type', 'App\\Notifications\\EvaluationScheduled')
            ->when($request->integer('evaluation_id'), function ($query, $evaluationId): void {
                $query->where('data->evaluation_id', $evaluationId);
            })
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json([
            'data' => $notifications->getCollection()->map(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'user_id' => $notification->notifiable_id,
                'user_name' => $notification->notifiable?->name,
                'read_at' => $notification->read_at,
                'created_at' => $notification->created_at,
                'data' => $notification->data,
            ])->values(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }
}
