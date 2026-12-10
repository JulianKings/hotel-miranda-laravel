<?php

namespace App\Http\Controllers\Api;

use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * /api/room: the rooms, each with the ids of its amenities.
 */
class RoomController extends ApiController
{
    public function index(): JsonResponse
    {
        return response()->json(Room::with('amenities')->orderBy('id')->get()->map(fn (Room $room) => self::room($room)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $room = Room::with('amenities')->find($id);

        return $room ? response()->json(self::room($room)) : $this->invalid('Room');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::room($this->save(new Room, $data)), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $room = Room::find($id);
        if ($room === null) {
            return $this->invalid('Room');
        }

        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::room($this->save($room, $data)), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $room = Room::find($id);
        if ($room === null) {
            return $this->invalid('Room');
        }

        // Its bookings, payments and amenity links go with it (ON DELETE CASCADE), as they did with the old API
        $room->delete();

        return response()->json(['_id' => (string) $id], 201);
    }

    private function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['Single Bed', 'Double Bed', 'Double Superior', 'Suite'])],
            'floor' => ['required', 'string', 'max:40'],
            'number' => ['required', 'integer'],
            'images' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0'],
            'offer' => ['required', 'integer', 'min:0', 'max:100'],
            'status' => ['required', Rule::in(['available', 'maintenance', 'booked'])],
            'description' => ['required', 'string', 'max:5000'],
            'amenities' => ['sometimes', 'nullable', 'array'],
            'amenities.*' => ['integer', 'exists:amenities,id'],
        ];
    }

    private function save(Room $room, array $data): Room
    {
        foreach (['type', 'floor', 'number', 'images', 'price', 'offer', 'status', 'description'] as $field) {
            $room->{$field} = $data[$field];
        }
        // A full URL to one of the site's own pictures goes back to being a path, as the site keeps them
        $room->images = $this->sitePath($room->images);
        $room->save();

        // Left out: the amenities stay as they are. Sent (even empty): they become exactly those.
        if (array_key_exists('amenities', $data)) {
            $room->amenities()->sync(array_map('intval', $data['amenities'] ?? []));
        }

        return $room->load('amenities');
    }

    private function sitePath(string $url): string
    {
        $base = rtrim(url('/'), '/');

        return str_starts_with($url, $base.'/') ? substr($url, strlen($base)) : $url;
    }
}
