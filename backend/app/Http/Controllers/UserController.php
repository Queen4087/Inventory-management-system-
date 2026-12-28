<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Administrator-only user management. There is deliberately no delete:
 * accounts are disabled so that sales history keeps its owner.
 */
class UserController extends Controller
{
    public function index()
    {
        return User::with('role')->orderBy('name')->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            // Administrators are not created here, only promoted through update().
            'role' => ['required', Rule::in(Role::ASSIGNABLE_ON_CREATE)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role_id' => Role::firstOrCreate(['name' => $validated['role']])->id,
        ]);

        return response()->json($user->refresh()->load('role'), 201);
    }

    public function update(Request $request, User $user)
    {
        $promoting = $request->input('role') === Role::ADMIN && $user->role?->name !== Role::ADMIN;

        $validated = $request->validate([
            'role' => ['sometimes', 'required', Rule::in(Role::ALL)],
            'is_active' => 'sometimes|required|boolean',
            // Granting full control needs the acting administrator's password.
            'current_password' => [Rule::requiredIf($promoting), 'nullable', 'current_password:sanctum'],
        ]);

        DB::transaction(function () use ($request, $user, $validated) {
            // Locking the Admin role row serialises every change made here, so two
            // administrators cannot disable each other at the same moment.
            $adminRole = Role::where('name', Role::ADMIN)->lockForUpdate()->firstOrFail();

            $actor = $request->user()->fresh();
            abort_unless($actor->isActive() && $actor->role_id === $adminRole->id, 403, 'Forbidden. Insufficient permissions.');

            $user->refresh();

            $roleId = isset($validated['role'])
                ? Role::firstOrCreate(['name' => $validated['role']])->id
                : $user->role_id;
            $active = isset($validated['is_active'])
                ? filter_var($validated['is_active'], FILTER_VALIDATE_BOOLEAN)
                : $user->isActive();

            $losesAdmin = $user->role_id === $adminRole->id && $user->isActive()
                && ($roleId !== $adminRole->id || ! $active);

            if ($losesAdmin && ! User::where('role_id', $adminRole->id)->where('is_active', true)->whereKeyNot($user->id)->exists()) {
                throw ValidationException::withMessages([
                    isset($validated['role']) ? 'role' : 'is_active' => ['You cannot disable or demote the last active administrator.'],
                ]);
            }

            $user->forceFill(['role_id' => $roleId, 'is_active' => $active])->save();

            if (! $active) {
                $user->tokens()->delete();
            }
        });

        return response()->json($user->load('role'));
    }
}
