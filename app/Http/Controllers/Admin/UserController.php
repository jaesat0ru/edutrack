<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    private const ROLES = ['admin', 'lecturer', 'team_leader', 'team_member'];

    public function index(): JsonResponse
    {
        return response()->json([
            'users' => User::query()
                ->orderBy('name')
                ->paginate(50),
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['user' => $user]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'institution' => ['nullable', 'string', 'max:255'],
            'course' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', Password::defaults()],
        ]);

        $user = value(fn (): User => User::create($validated));

        return response()->json(['user' => $user], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'institution' => ['sometimes', 'nullable', 'string', 'max:255'],
            'course' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'required', Rule::in(self::ROLES)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'nullable', Password::defaults()],
        ]);

        if ($request->user()->is($user) && $request->has('is_active') && ! $request->boolean('is_active')) {
            return response()->json(['message' => 'You cannot deactivate your own account.'], 409);
        }

        $user = value(function () use ($validated, $user): User|JsonResponse {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->role === 'admin'
                && ($validated['role'] ?? 'admin') !== 'admin'
                && User::query()->where('role', 'admin')->count() <= 1
            ) {
                return response()->json(['message' => 'The last administrator cannot be demoted.'], 409);
            }

            $lockedUser->fill(array_filter(
                $validated,
                fn (mixed $value, string $key): bool => $key !== 'password' || $value !== null,
                ARRAY_FILTER_USE_BOTH,
            ));
            $lockedUser->save();

            return $lockedUser->refresh();
        });

        if ($user instanceof JsonResponse) {
            return $user;
        }

        return response()->json(['user' => $user]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            return response()->json(['message' => 'You cannot delete your own account.'], 409);
        }

        return value(function () use ($user): JsonResponse {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (
                $lockedUser->role === 'admin'
                && User::query()->where('role', 'admin')->count() <= 1
            ) {
                return response()->json(['message' => 'The last administrator cannot be deleted.'], 409);
            }

            if ($this->hasProtectedRelationships($lockedUser)) {
                return response()->json([
                    'message' => 'Reassign or remove this user’s academic records, reports, tasks, subject assignments, history events, and workgroup responsibilities before deleting the account.',
                ], 409);
            }

            $lockedUser->leaveAllWorkgroups();
            $lockedUser->delete();

            return response()->json([], 204);
        });
    }

    private function hasProtectedRelationships(User $user): bool
    {
        return $user->ledWorkgroups()->exists()
            || $user->lecturedWorkgroups()->exists()
            || $user->assignedTasks->isNotEmpty()
            || $user->academicRecords()->exists()
            || $user->generatedReports()->exists()
            || $user->historyEvents()->exists()
            || $user->subjects()->exists();
    }
}
