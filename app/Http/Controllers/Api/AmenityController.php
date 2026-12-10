<?php

namespace App\Http\Controllers\Api;

use App\Models\Amenity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * /api/amenities: what a room can offer (the room form's checkboxes).
 */
class AmenityController extends ApiController
{
    public function index(): JsonResponse
    {
        return response()->json(Amenity::orderBy('id')->get()->map(fn (Amenity $amenity) => self::amenity($amenity)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $amenity = Amenity::find($id);

        return $amenity ? response()->json(self::amenity($amenity)) : $this->invalid('Amenity');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::amenity($this->save(new Amenity, $data)), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $amenity = Amenity::find($id);
        if ($amenity === null) {
            return $this->invalid('Amenity');
        }

        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::amenity($this->save($amenity, $data)), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $amenity = Amenity::find($id);
        if ($amenity === null) {
            return $this->invalid('Amenity');
        }

        $amenity->delete();

        return response()->json(['_id' => (string) $id], 201);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // The site shows a picture for each; the dashboard never sends one, so an edit keeps it
            'image' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    private function save(Amenity $amenity, array $data): Amenity
    {
        $amenity->name = $data['name'];
        if (! empty($data['image'])) {
            $amenity->image = $data['image'];
        } elseif (! $amenity->exists) {
            $amenity->image = '';
        }
        $amenity->save();

        return $amenity;
    }
}
