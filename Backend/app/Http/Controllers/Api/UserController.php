<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use App\Models\Role;
use App\Services\RolePermissionPresetService;

class UserController extends Controller
{
    private function managedRoles(Request $request): array
    {
        $legacy = $request->user()?->role === 'super_admin'
            ? config('access.legacy_roles', []) : config('access.delegated_legacy_roles', []);
        return array_values(array_unique([...$this->assignableRoles(), ...$legacy]));
    }

    private function assignableRoles(): array
    {
        // Super Admin is deliberately excluded from this budget account screen.
        return config('access.delegated_roles', []);
    }

    /**
     * Devuelve usuarios que pertenecen exclusivamente a los roles permitidos.
     * GET /api/v1/manage/users?search=...
     */
public function indexForManagedRoles(Request $request)
{
    $allowedRoles = $this->managedRoles($request);

    $query = User::whereIn('role', $allowedRoles);

    if ($request->search) {
        $search = $request->search;
        $query->where(function($q) use ($search){
            $q->where('name','like',"%$search%")
              ->orWhere('email','like',"%$search%")
              ->orWhere('username','like',"%$search%");
        });
    }

    $payload = $query->orderBy('name')->paginate(50)->toArray();
    $payload['role_options'] = array_map(fn ($name) => [
        'name' => $name, 'label' => config("access.profiles.$name.label", $name),
        'description' => config("access.profiles.$name.description", ''),
    ], $this->assignableRoles());
    return response()->json($payload);
}


    /**
     * Crear un usuario — solo permite asignar roles dentro de allowedRoles.
     * POST /api/v1/manage/users
     */public function storeManagedUser(Request $request, RolePermissionPresetService $presets)
{
    $allowedRoles = $this->assignableRoles();

    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:8',
        'role' => ['required', Rule::in($allowedRoles)],
        'username' => 'required|string|max:255|unique:users,username',
        'seller_code' => 'nullable|string|max:50',
    ]);
    
    $role = Role::firstOrCreate(['name' => $request->role]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'username' => $request->username,
        'password' => Hash::make($request->password),
        'role' => $request->role,
        'role_id' => $role?->id,
        'seller_code' => $request->seller_code,
    ]);

    $presets->syncUserToRolePreset($user);
    $user->load('permissions:id,name');

    return response()->json([
        'message' => 'Usuario creado correctamente',
        'user' => $user
    ], 201);
}

    /**
     * Actualizar usuario (PUT) — puede actualizar contraseña opcionalmente.
     * PUT /api/v1/manage/users/{id}
     */
public function updateManagedUser(Request $request, $id, RolePermissionPresetService $presets)
{
    $user = User::whereIn('role', $this->managedRoles($request))->findOrFail($id);
    $previousRole = $user->role;
    $allowedRoles = array_unique([...$this->assignableRoles(), $previousRole]);

    $request->validate([
        'name' => 'sometimes|required|string|max:255',
        'email' => ['sometimes','required','email', Rule::unique('users')->ignore($user->id)],
        'password' => 'nullable|min:8',
        'role' => ['sometimes','required', Rule::in($allowedRoles)],
        'username' => 'sometimes|string|max:50',
        'seller_code' => 'nullable|string|max:50',
    ]);

    if ($request->has('name')) $user->name = $request->name;
    if ($request->has('email')) $user->email = $request->email;
    if ($request->has('username')) $user->username = $request->username;
    if ($request->has('role')) {
        $user->role = $request->role;
        $role = Role::firstOrCreate(['name' => $request->role]);
        $user->role_id = $role->id;
    }
    if ($request->has('seller_code')) $user->seller_code = $request->seller_code;

    if ($request->filled('password')) {
        $user->password = Hash::make($request->password);
    }

    $user->save();

    if ($request->has('role') && $previousRole !== $user->role) {
        $presets->syncUserToRolePreset($user);
    }

    $user->load('permissions:id,name');

    return response()->json([
        'message' => 'Usuario actualizado correctamente',
        'user' => $user
    ]);
}
public function destroyManagedUser(Request $request, $id)
{
    $allowedRoles = $this->managedRoles($request);

    $user = User::whereIn('role', $allowedRoles)->findOrFail($id);

    $user->delete();

    return response()->json([
        'message' => 'Usuario eliminado correctamente'
    ]);
}

public function assignRole(Request $request, $id, RolePermissionPresetService $presets)
{
    $data = $request->validate([
        'role_id' => ['required', 'integer', 'exists:roles,id'],
    ]);

    $role = Role::findOrFail($data['role_id']);
    abort_unless(in_array($role->name, $this->assignableRoles(), true), 422, 'Rol no permitido.');

    $user = User::whereIn('role', $this->managedRoles($request))->findOrFail($id);
    $user->role = $role->name;
    $user->role_id = $role->id;
    $user->save();

    $presets->syncUserToRolePreset($user);
    $user->load('permissions:id,name');

    return response()->json([
        'message' => 'Rol asignado y permisos actualizados correctamente',
        'user' => $user,
    ]);
}
}
