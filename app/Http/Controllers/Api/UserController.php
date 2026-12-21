<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeactivateUserRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TemporaryPasswordGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @group Utilisateurs
 *
 * Gestion des comptes (création, consultation, mise à jour, activation). La suppression définitive n'est pas autorisée.
 *
 * @authenticated
 */
class UserController extends Controller
{
    /**
     * Lister les utilisateurs
     *
     * Retourne les comptes visibles selon le rôle et le périmètre de l'utilisateur connecté. Pagination de 50 éléments.
     *
     * @queryParam page int Numéro de page. Example: 1
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Curé principal",
     *       "username": "cure",
     *       "email": "cure@paroisse.test",
     *       "role": "cure_principal",
     *       "role_label": "Curé principal",
     *       "is_active": true,
     *       "must_change_password": false,
     *       "last_login_at": "2026-09-01T08:00:00.000000Z",
     *       "deactivated_at": null,
     *       "created_at": "2026-01-15T10:00:00.000000Z"
     *     }
     *   ],
     *   "links": {"first": "http://localhost/api/users?page=1", "last": "http://localhost/api/users?page=1", "prev": null, "next": null},
     *   "meta": {"current_page": 1, "per_page": 50, "total": 1}
     * }
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->user()->isResponsableLocal() && ! $request->user()->role->canManageAccounts(), function ($query) use ($request) {
                $siteIds = $request->user()->assignedSiteIds();
                $query->where(function ($inner) use ($siteIds, $request) {
                    $inner->where('id', $request->user()->id)
                        ->orWhereHas('assignments', fn ($assignments) => $assignments
                            ->where('is_active', true)
                            ->whereHas('catechesisClass', fn ($class) => $class->whereIn('site_id', $siteIds)))
                        ->orWhereHas('catechumen.enrollments.catechesisClass', fn ($class) => $class->whereIn('site_id', $siteIds));
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(50);

        return UserResource::collection($users);
    }

    /**
     * Créer un utilisateur
     *
     * Crée un compte avec un mot de passe temporaire. Les comptes catéchumènes sont créés à l'inscription, pas via cet endpoint.
     *
     * @response 201 {
     *   "user": {
     *     "id": 12,
     *     "name": "Marie Catéchiste",
     *     "username": "marie.catechiste",
     *     "email": "marie@paroisse.test",
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": true,
     *     "must_change_password": true,
     *     "last_login_at": null,
     *     "deactivated_at": null,
     *     "created_at": "2026-09-01T08:00:00.000000Z"
     *   },
     *   "temporary_password": "Temp-Pass-123"
     * }
     */
    public function store(StoreUserRequest $request, TemporaryPasswordGenerator $passwordGenerator, AuditLogger $auditLogger): JsonResponse
    {
        $temporaryPassword = $passwordGenerator->generate();

        $user = User::query()->create([
            ...$request->safe()->only(['name', 'username', 'email', 'role']),
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'is_active' => true,
        ]);

        $auditLogger->log('user.created', $request->user(), $user, $request->validated('reason'));

        return response()->json([
            'user' => new UserResource($user),
            'temporary_password' => $temporaryPassword,
        ], 201);
    }

    /**
     * Afficher un utilisateur
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 1,
     *     "name": "Curé principal",
     *     "username": "cure",
     *     "email": "cure@paroisse.test",
     *     "role": "cure_principal",
     *     "role_label": "Curé principal",
     *     "is_active": true,
     *     "must_change_password": false,
     *     "last_login_at": "2026-09-01T08:00:00.000000Z",
     *     "deactivated_at": null,
     *     "created_at": "2026-01-15T10:00:00.000000Z"
     *   }
     * }
     */
    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user);
    }

    /**
     * Mettre à jour un utilisateur
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 12,
     *     "name": "Marie Catéchiste",
     *     "username": "marie.catechiste",
     *     "email": "marie@paroisse.test",
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": true,
     *     "must_change_password": false,
     *     "last_login_at": null,
     *     "deactivated_at": null,
     *     "created_at": "2026-09-01T08:00:00.000000Z"
     *   }
     * }
     */
    public function update(UpdateUserRequest $request, User $user, AuditLogger $auditLogger): UserResource
    {
        $user->update($request->safe()->only(['name', 'username', 'email', 'role']));

        $auditLogger->log('user.updated', $request->user(), $user, $request->validated('reason'));

        return new UserResource($user->fresh());
    }

    /**
     * Supprimer un utilisateur
     *
     * La suppression définitive est refusée. Désactivez le compte à la place.
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @response 405 {
     *   "message": "La suppression définitive d'un compte n'est pas autorisée. Désactivez le compte."
     * }
     */
    public function destroy(User $user): JsonResponse
    {
        abort(405, 'La suppression définitive d\'un compte n\'est pas autorisée. Désactivez le compte.');
    }

    /**
     * Réinitialiser le mot de passe
     *
     * Génère un mot de passe temporaire, force le changement à la prochaine connexion et révoque les jetons existants.
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @response 200 {
     *   "user": {
     *     "id": 12,
     *     "name": "Marie Catéchiste",
     *     "username": "marie.catechiste",
     *     "email": "marie@paroisse.test",
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": true,
     *     "must_change_password": true,
     *     "last_login_at": null,
     *     "deactivated_at": null,
     *     "created_at": "2026-09-01T08:00:00.000000Z"
     *   },
     *   "temporary_password": "Temp-Pass-456",
     *   "must_change_password": true
     * }
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        User $user,
        TemporaryPasswordGenerator $passwordGenerator,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $temporaryPassword = $passwordGenerator->generate();

        $user->forceFill([
            'password' => $temporaryPassword,
            'must_change_password' => true,
        ])->save();

        $user->tokens()->delete();

        $auditLogger->log('user.password_reset', $request->user(), $user, $request->validated('reason'));

        return response()->json([
            'user' => new UserResource($user->fresh()),
            'temporary_password' => $temporaryPassword,
            'must_change_password' => true,
        ]);
    }

    /**
     * Désactiver un utilisateur
     *
     * Désactive le compte et révoque ses jetons. Un motif est obligatoire.
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @response 200 {
     *   "data": {
     *     "id": 12,
     *     "name": "Marie Catéchiste",
     *     "username": "marie.catechiste",
     *     "email": "marie@paroisse.test",
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": false,
     *     "must_change_password": true,
     *     "last_login_at": null,
     *     "deactivated_at": "2026-09-15T10:00:00.000000Z",
     *     "created_at": "2026-09-01T08:00:00.000000Z"
     *   }
     * }
     */
    public function deactivate(DeactivateUserRequest $request, User $user, AuditLogger $auditLogger): UserResource
    {
        $user->forceFill([
            'is_active' => false,
            'deactivated_at' => now(),
        ])->save();

        $user->tokens()->delete();

        $auditLogger->log('user.deactivated', $request->user(), $user, $request->validated('reason'));

        return new UserResource($user->fresh());
    }

    /**
     * Réactiver un utilisateur
     *
     * @urlParam user int required Identifiant de l'utilisateur. Example: 1
     *
     * @bodyParam reason string Motif de la réactivation, utile pour le compte partagé du Directeur. Example: Retour après absence.
     *
     * @response 200 {
     *   "data": {
     *     "id": 12,
     *     "name": "Marie Catéchiste",
     *     "username": "marie.catechiste",
     *     "email": "marie@paroisse.test",
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": true,
     *     "must_change_password": true,
     *     "last_login_at": null,
     *     "deactivated_at": null,
     *     "created_at": "2026-09-01T08:00:00.000000Z"
     *   }
     * }
     */
    public function activate(Request $request, User $user, AuditLogger $auditLogger): UserResource
    {
        $this->authorize('update', $user);

        $user->forceFill([
            'is_active' => true,
            'deactivated_at' => null,
        ])->save();

        $auditLogger->log('user.activated', $request->user(), $user, $request->input('reason'));

        return new UserResource($user->fresh());
    }
}
