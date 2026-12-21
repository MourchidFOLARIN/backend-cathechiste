<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePushSubscriptionRequest;
use App\Http\Resources\PushSubscriptionResource;
use App\Models\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Notifications
 *
 * Abonnements Web Push de l'utilisateur authentifié.
 *
 * @authenticated
 */
class PushSubscriptionController extends Controller
{
    /**
     * Lister les abonnements push
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PushSubscription::class);

        return PushSubscriptionResource::collection(
            $request->user()->pushSubscriptions()->orderByDesc('id')->get()
        );
    }

    /**
     * Enregistrer un abonnement push
     *
     * @response 201 {"data": {"id": 1, "endpoint": "https://fcm.googleapis.com/fcm/send/abc", "content_encoding": "aes128gcm"}}
     */
    public function store(StorePushSubscriptionRequest $request): JsonResponse
    {
        $subscription = $request->user()->pushSubscriptions()->updateOrCreate(
            ['endpoint' => $request->validated('endpoint')],
            [
                'public_key' => $request->validated('public_key'),
                'auth_token' => $request->validated('auth_token'),
                'content_encoding' => $request->validated('content_encoding') ?? 'aes128gcm',
            ],
        );

        return (new PushSubscriptionResource($subscription))
            ->response()
            ->setStatusCode($subscription->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Supprimer un abonnement push
     *
     * @response 200 {"message": "Abonnement push supprimé."}
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'endpoint' => ['required', 'string'],
        ], [
            'endpoint.required' => 'L\'endpoint de l\'abonnement à supprimer est obligatoire.',
        ]);

        $subscription = $request->user()->pushSubscriptions()
            ->where('endpoint', $request->string('endpoint'))
            ->firstOrFail();

        $this->authorize('delete', $subscription);
        $subscription->delete();

        return response()->json(['message' => 'Abonnement push supprimé.']);
    }
}
