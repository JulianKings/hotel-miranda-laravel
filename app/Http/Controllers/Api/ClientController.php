<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * /api/client: the hotel's guests, who sign up on the site (the `clients` table, App\Models\User). The dashboard
 * lists them and picks one for a booking; it can't create or edit them, as with the old API.
 */
class ClientController extends ApiController
{
    public function index(): JsonResponse
    {
        return response()->json(User::orderBy('id')->get()->map(fn (User $client) => self::client($client)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $client = User::find($id);

        return $client ? response()->json(self::client($client)) : $this->invalid('Client');
    }

    public function destroy(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $client = User::find($id);
        if ($client === null) {
            return $this->invalid('Client');
        }

        // Their bookings, activities and payments go with them (ON DELETE CASCADE)
        $client->delete();

        return response()->json(['_id' => (string) $id], 201);
    }
}
