<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * /api/bookings: the bookings, each with its room and guest.
 */
class BookingController extends ApiController
{
    public function index(): JsonResponse
    {
        $bookings = Booking::with(['room.amenities', 'user'])->orderBy('id')->get();

        return response()->json($bookings->map(fn (Booking $booking) => self::booking($booking)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $booking = Booking::with(['room.amenities', 'user'])->find($id);

        return $booking ? response()->json(self::booking($booking)) : $this->invalid('Booking');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::booking($this->save(new Booking, $data)), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $booking = Booking::find($id);
        if ($booking === null) {
            return $this->invalid('Booking');
        }

        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::booking($this->save($booking, $data)), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $booking = Booking::find($id);
        if ($booking === null) {
            return $this->invalid('Booking');
        }

        $booking->delete();

        return response()->json(['_id' => (string) $id], 201);
    }

    private function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(['checking_out', 'checking_in', 'in_progress'])],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after_or_equal:check_in'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function save(Booking $booking, array $data): Booking
    {
        $booking->room_id = (int) $data['room_id'];
        $booking->client_id = (int) $data['client_id'];
        $booking->status = $data['status'];
        $booking->date = self::toAppTime($data['date']);
        $booking->check_in = self::toAppTime($data['check_in']);
        $booking->check_out = self::toAppTime($data['check_out']);
        $booking->notes = $data['notes'] ?? '';
        $booking->save();

        return $booking->load(['room.amenities', 'user']);
    }
}
