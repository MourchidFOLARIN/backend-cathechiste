<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuditLogResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Journal d'audit
 *
 * Consultation des actions sensibles (connexions, comptes, structure, inscriptions).
 *
 * @authenticated
 */
class AuditLogController extends Controller
{
    /**
     * Lister le journal d'audit
     *
     * Pagination de 50 éléments, du plus récent au plus ancien.
     *
     * @queryParam page int Numéro de page. Example: 1
     * @queryParam action string Filtrer par code d'action. Example: auth.login
     * @queryParam user_id int Filtrer par utilisateur. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "action": "auth.login",
     *       "auditable_type": null,
     *       "auditable_id": null,
     *       "reason": null,
     *       "metadata": null,
     *       "ip_address": "127.0.0.1",
     *       "created_at": "2026-09-01T08:00:00.000000Z"
     *     }
     *   ],
     *   "meta": {"current_page": 1, "per_page": 50, "total": 1}
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AuditLog::class);

        $logs = AuditLog::query()
            ->with('user')
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')))
            ->when($request->integer('user_id'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50);

        return AuditLogResource::collection($logs);
    }
}
