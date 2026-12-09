<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UpdateProfileRequest;
use App\Http\Requests\Users\UpdateUserRoleRequest;
use App\Http\Requests\Users\UpdateUserStatusRequest;
use App\Http\Resources\Users\UserResource;
use App\Models\Users\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }

    public function updateMe(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json(['data' => new UserResource($user->fresh())]);
    }

    public function index(Request $request): JsonResponse
    {
        $users = User::query()
            ->with('role')
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', $request->integer('role_id')))
            ->when($request->filled('account_status'), fn ($q) => $q->where('account_status', $request->string('account_status')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.$request->string('search').'%';
                $q->where(fn ($query) => $query->where('name', 'like', $search)->orWhere('email', 'like', $search)->orWhere('phone_number', 'like', $search));
            })
            ->orderByDesc('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json(['data' => UserResource::collection($users)]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => new UserResource($user->load('role'))]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $validated = $request->validated();
        $newStatus = $validated['account_status'];

        if ((int) $request->user()->user_id === (int) $user->user_id && $newStatus !== User::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['account_status' => ['You cannot disable your own account.']]);
        }

        if ($user->isAdmin() && $newStatus !== User::STATUS_ACTIVE && $this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['account_status' => ['You cannot disable the last admin.']]);
        }

        $user->update(['account_status' => $newStatus]);

        return response()->json(['data' => new UserResource($user->fresh('role'))]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);
        $validated = $request->validated();
        $newRoleId = (int) $validated['role_id'];
        $actor = $request->user();

        if (! $actor->isAdmin()) {
            throw ValidationException::withMessages(['role_id' => ['Only admins can assign roles.']]);
        }

        if ((int) $actor->user_id === (int) $user->user_id && $user->isAdmin() && $newRoleId !== 1) {
            throw ValidationException::withMessages(['role_id' => ['You cannot demote your own admin account.']]);
        }

        if ($user->isAdmin() && $newRoleId !== 1 && $this->isLastAdmin($user)) {
            throw ValidationException::withMessages(['role_id' => ['You cannot remove the last admin.']]);
        }

        // Admin-only middleware + `role_id=1` assignment checks prevent privilege escalation.
        if ($newRoleId === 1 && ! $actor->isAdmin()) {
            throw ValidationException::withMessages(['role_id' => ['Only admins can assign admin role.']]);
        }

        $user->update(['role_id' => $newRoleId]);

        return response()->json(['data' => new UserResource($user->fresh('role'))]);
    }

    protected function isLastAdmin(User $user): bool
    {
        return (int) $user->role_id === 1
            && User::query()->where('role_id', 1)->count() <= 1;
    }
}
