<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;

class UserRoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::whereDoesntHave('roles', function ($query) {
            $query->where('name', 'engineer');
        })->paginate(15);

        // Only offer roles the signed-in staff member is actually allowed to hand out.
        $actor = auth()->user();
        $roles = Role::all()->filter(
            fn (Role $role) => $actor->hasRole('engineer') || ! in_array($role->name, ['engineer', 'master'], true)
        )->values();

        return view(
            'admin.user.roles.index',
            compact('users') + [
                'roles' => $roles,
            ],
        );
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        // Only roles that exist can be assigned (previously any string was accepted).
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ]);

        // Authorization: no self-promotion, engineers are untouchable, masters can't mint masters/engineers.
        abort_unless(Gate::allows('assign-role', [$user, $validated['role']]), 403);

        $user->syncRoles([$validated['role']]);

        Log::info('User role changed', [
            'by' => $request->user()->id,
            'user' => $user->id,
            'role' => $validated['role'],
        ]);

        return back()->with('success', 'Role updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
