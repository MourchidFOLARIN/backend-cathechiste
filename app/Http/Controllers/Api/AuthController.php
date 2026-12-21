<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Authentification
 *
 * Connexion, profil courant, déconnexion et changement de mot de passe.
 */
class AuthController extends Controller
{
    /**
     * Connexion
     *
     * Authentifie un utilisateur avec son nom d'utilisateur ou son e-mail et renvoie un jeton Sanctum.
     * Utilisez ensuite ce jeton dans l'en-tête `Authorization: Bearer {token}`.
     *
     * @unauthenticated
     *
     * @response 200 scenario="Connexion réussie" {
     *   "token": "1|abcdefghijklmnopqrstuvwxyz",
     *   "token_type": "Bearer",
     *   "must_change_password": false,
     *   "user": {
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
     * @response 422 scenario="Identifiants invalides" {
     *   "message": "L'identifiant (nom d'utilisateur ou e-mail) est obligatoire.",
     *   "errors": {
     *     "identifier": ["L'identifiant (nom d'utilisateur ou e-mail) est obligatoire."]
     *   }
     * }
     */
    public function login(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $result = $authService->login($request->identifier(), $request->validated('password'));

        return response()->json([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'must_change_password' => $result['user']->must_change_password,
            'user' => new UserResource($result['user']),
        ]);
    }

    /**
     * Déconnexion
     *
     * Révoque le jeton Sanctum courant.
     *
     * @authenticated
     *
     * @response 200 {
     *   "message": "Déconnexion réussie."
     * }
     */
    public function logout(Request $request, AuthService $authService): JsonResponse
    {
        $authService->logout($request->user());

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    /**
     * Profil courant
     *
     * Retourne l'utilisateur authentifié et indique s'il doit encore changer son mot de passe.
     *
     * @authenticated
     *
     * @response 200 {
     *   "user": {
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
     *   },
     *   "must_change_password": false
     * }
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
            'must_change_password' => $request->user()->must_change_password,
        ]);
    }

    /**
     * Changer le mot de passe
     *
     * Remplace le mot de passe temporaire ou actuel. Obligatoire tant que `must_change_password` est vrai.
     *
     * @authenticated
     *
     * @response 200 {
     *   "message": "Mot de passe modifié.",
     *   "must_change_password": false,
     *   "user": {
     *     "id": 2,
     *     "name": "Jean Catéchiste",
     *     "username": "jean.catechiste",
     *     "email": null,
     *     "role": "catechiste",
     *     "role_label": "Catéchiste",
     *     "is_active": true,
     *     "must_change_password": false,
     *     "last_login_at": "2026-09-01T08:00:00.000000Z",
     *     "deactivated_at": null,
     *     "created_at": "2026-01-15T10:00:00.000000Z"
     *   }
     * }
     */
    public function changePassword(ChangePasswordRequest $request, AuthService $authService): JsonResponse
    {
        $authService->changePassword(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password'),
        );

        return response()->json([
            'message' => 'Mot de passe modifié.',
            'must_change_password' => false,
            'user' => new UserResource($request->user()->fresh()),
        ]);
    }
}
