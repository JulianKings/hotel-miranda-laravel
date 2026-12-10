<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/login: a member of staff signs in to the dashboard with their user name and password, and gets a token.
 *
 * Like the old API it always answers 200 and says how it went in `responseStatus`: `validLogin` with `token`, or
 * `invalidLogin` / `failedLogin` with `errors` ({path, msg}), which the dashboard shows under the matching field.
 */
class LoginController extends ApiController
{
    public function __invoke(Request $request): JsonResponse
    {
        $username = trim((string) $request->input('username', ''));
        $password = trim((string) $request->input('password', ''));

        $errors = [];
        if ($username === '') {
            $errors[] = ['path' => 'username', 'msg' => 'User name must not be empty.'];
        }
        if ($password === '') {
            $errors[] = ['path' => 'password', 'msg' => 'Password must not be empty.'];
        }
        if ($errors !== []) {
            return response()->json(['responseStatus' => 'invalidLogin', 'errors' => $errors]);
        }

        $staff = Admin::where('name', $username)->first();

        if ($staff === null) {
            return $this->failed('username', 'User not found');
        }

        // password_verify, not Hash::check: the staff's hashes come from bcryptjs ($2a$), which Laravel's
        // hasher refuses as "not bcrypt" although they are.
        if (! password_verify($password, (string) $staff->password)) {
            return $this->failed('password', 'Wrong Password');
        }

        $expiresAt = now()->addMinutes((int) config('sanctum.expiration', 120));
        $token = $staff->createToken('dashboard', ['*'], $expiresAt)->plainTextToken;

        return response()->json(['responseStatus' => 'validLogin', 'token' => $token]);
    }

    private function failed(string $path, string $message): JsonResponse
    {
        return response()->json(['responseStatus' => 'failedLogin', 'errors' => [['path' => $path, 'msg' => $message]]]);
    }
}
