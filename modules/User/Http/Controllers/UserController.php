<?php

namespace Modules\User\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\User\Enums\UserRoles;
use Modules\User\Enums\UserStatuses;
use Modules\User\Http\Requests\UserRequest;
use Modules\User\Http\Resources\UserResource;
use Modules\User\Models\User;

class UserController extends Controller
{
    private function getRoleCounts(): array
    {
        $counts = DB::table('users')
            ->selectRaw('user_level, count(*) as count')
            ->groupBy('user_level')
            ->get();

        $result = [];

        foreach ($counts as $item) {
            $role = UserRoles::tryFrom((int) $item->user_level);

            if ($role) {
                $result[$role->value] = [
                    'count' => (int) $item->count,
                    'label' => $role->label(),
                    'value' => $role->value,
                ];
            }
        }

        uasort($result, fn ($a, $b) => $a['label'] <=> $b['label']);

        return $result;
    }

    public function index(Request $request)
    {
        $role_counts = $this->getRoleCounts();

        $query = User::query()->visibleToRole($request->user()->user_level);

        if ($request->filled('search')) {
            $query->search((string) $request->input('search'));
        }

        if ($request->filled('role')) {
            $query->filterByRole($request->role);
        }

        $query->orderByRolePriority();

        $users = $query->paginate(50)->withQueryString();

        return Inertia::render('app/users/Index', [
            'users' => UserResource::collection($users),
            'role_counts' => $role_counts,
            'filters' => $request->only(['search', 'role']),
        ]);
    }

    public function create(Request $request)
    {
        return Inertia::render('app/users/Create', [
            'role_options' => UserRoles::optionsFor($request->user()->user_level),
            'status_options' => UserStatuses::options(),
            'can_verify_email' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function store(UserRequest $request)
    {
        $data = $request->validated();

        if ((int) ($data['user_level'] ?? -1) === UserRoles::SUPER_ADMIN->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        if (! $request->user()->isSuperAdmin()) {
            unset($data['email_verified']);
        }

        $data['user_status'] = $request->boolean('user_status', true);

        $emailVerified = $request->boolean('email_verified');
        unset($data['email_verified']);

        $user = User::create($data);

        if ($emailVerified && $request->user()->isSuperAdmin()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'User created successfully',
        ]);

        return to_route('users.index');
    }

    public function edit(Request $request, User $user)
    {
        return Inertia::render('app/users/Edit', [
            'user' => (new UserResource($user))->resolve($request),
            'role_options' => UserRoles::optionsFor($request->user()->user_level),
            'status_options' => UserStatuses::options(),
            'can_verify_email' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();

        if ((int) ($data['user_level'] ?? -1) === UserRoles::SUPER_ADMIN->value && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        if (! $request->user()->isSuperAdmin()) {
            unset($data['email_verified']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        if (array_key_exists('user_status', $data)) {
            $data['user_status'] = (bool) $data['user_status'];
        }

        $emailVerified = array_key_exists('email_verified', $data)
            ? (bool) $data['email_verified']
            : null;
        unset($data['email_verified']);

        $user->update($data);

        if ($emailVerified !== null && $request->user()->isSuperAdmin()) {
            $user->forceFill(['email_verified_at' => $emailVerified ? now() : null])->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'User updated successfully',
        ]);

        return redirect()->route('users.index');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'You cannot delete your own account.']);

            return back();
        }

        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $user->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'User deleted successfully',
        ]);

        return redirect()->route('users.index');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $user->user_status = ! $user->user_status;
        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status updated.']);

        return back();
    }
}
