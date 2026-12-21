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

class UserController extends Controller
{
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

    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user, AuditLogger $auditLogger): UserResource
    {
        $user->update($request->safe()->only(['name', 'username', 'email', 'role']));

        $auditLogger->log('user.updated', $request->user(), $user, $request->validated('reason'));

        return new UserResource($user->fresh());
    }

    public function destroy(User $user): JsonResponse
    {
        abort(405, 'La suppression définitive d\'un compte n\'est pas autorisée. Désactivez le compte.');
    }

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
