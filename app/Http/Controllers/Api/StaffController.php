<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * /api/user: the hotel's staff, who sign in to the dashboard (the `users` table, App\Models\Admin).
 */
class StaffController extends ApiController
{
    /** GET /api/user/sso: who the token belongs to. The dashboard calls it on every load to stay signed in. */
    public function sso(Request $request): JsonResponse
    {
        return response()->json(['user' => self::staff($request->user())]);
    }

    public function index(): JsonResponse
    {
        return response()->json(Admin::orderBy('id')->get()->map(fn (Admin $staff) => self::staff($staff)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $staff = Admin::find($id);

        return $staff ? response()->json(self::staff($staff)) : $this->invalid('User');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, $this->rules(null));
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $staff = new Admin;
        $this->fill($staff, $data);
        $staff->save();

        return response()->json(self::staff($staff), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $staff = Admin::find($id);
        if ($staff === null) {
            return $this->invalid('User');
        }

        $data = $this->validated($request, $this->rules($staff));
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $this->fill($staff, $data);
        $staff->save();

        return response()->json(self::staff($staff), 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $staff = Admin::find($id);
        if ($staff === null) {
            return $this->invalid('User');
        }

        $staff->tokens()->delete();
        $staff->delete();

        return response()->json(['_id' => (string) $id], 201);
    }

    private function rules(?Admin $staff): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('users', 'name')->ignore($staff?->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'mail' => ['required', 'email', 'max:255', Rule::unique('users', 'mail')->ignore($staff?->id)],
            // Required for someone new; on an edit, empty keeps the current one
            'password' => [$staff ? 'nullable' : 'required', 'string', 'max:255'],
            'profile_picture' => ['required', 'string', 'max:255'],
            'start' => ['required', 'date'],
            'description' => ['required', 'string'],
            'contact' => ['required', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'position' => ['required', Rule::in(['manager', 'room_service', 'reception'])],
        ];
    }

    private function fill(Admin $staff, array $data): void
    {
        foreach (['name', 'full_name', 'mail', 'profile_picture', 'description', 'contact', 'status', 'position'] as $field) {
            $staff->{$field} = $data[$field];
        }
        $staff->start = self::toAppTime($data['start']);

        if (! empty($data['password'])) {
            // The dashboard hashes the password itself (bcryptjs) before sending it: keep such a hash as it is,
            // and hash anything else.
            $staff->password = preg_match('/^\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{53}$/', $data['password'])
                ? $data['password']
                : Hash::make($data['password']);
        }
    }
}
