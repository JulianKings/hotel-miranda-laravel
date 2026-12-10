<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Contact;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * The dashboard's API (routes/api.php). It answers in the shapes the old Node API did, which the dashboard
 * (hotel-miranda-dashboard) reads as they are: every item carries its id twice, as `id` and as the string `_id`;
 * dates are ISO strings; a missing item is a 400 with `error`; a write answers 201 with the item.
 */
abstract class ApiController extends Controller
{
    /** The id in the path, or null when it is not a number (the old API's "Invalid Id"). */
    protected function idFrom(string $id): ?int
    {
        return ctype_digit($id) ? (int) $id : null;
    }

    protected function invalidId(): JsonResponse
    {
        return response()->json(['error' => 'Invalid Id'], 400);
    }

    protected function invalid(string $what): JsonResponse
    {
        return response()->json(['error' => 'Invalid '.$what], 400);
    }

    /**
     * The request's fields checked against $rules: the valid fields, or the 400 to send back.
     *
     * @return array<string, mixed>|JsonResponse
     */
    protected function validated(Request $request, array $rules): array|JsonResponse
    {
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        return $validator->validated();
    }

    /** A date as the dashboard reads it: UTC, ISO 8601 with milliseconds, as JavaScript's toJSON() writes it. */
    protected static function iso(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof CarbonInterface ? $value->copy() : Carbon::parse($value, config('app.timezone'));

        return $date->utc()->format('Y-m-d\TH:i:s.v\Z');
    }

    /** A date the dashboard sent (usually ISO in UTC), in the app's timezone, which is how the database keeps them. */
    protected static function toAppTime(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    /** A picture path the dashboard can load from its own domain: the site's paths become full URLs. */
    protected static function publicUrl(?string $path): string
    {
        $path = str_replace('&#x2F;', '/', (string) $path);

        return str_starts_with($path, '/') && ! str_starts_with($path, '//') ? url($path) : $path;
    }

    public static function room(Room $room): array
    {
        return [
            'id' => $room->id,
            '_id' => (string) $room->id,
            'type' => $room->type,
            'floor' => $room->floor,
            'number' => (int) $room->number,
            'images' => self::publicUrl($room->images),
            'price' => (int) $room->price,
            'offer' => (int) $room->offer,
            'status' => $room->status,
            'description' => $room->description,
            'amenities' => $room->amenities->map(fn (Amenity $amenity) => (string) $amenity->id)->values()->all(),
        ];
    }

    public static function client(User $client): array
    {
        return [
            'id' => $client->id,
            '_id' => (string) $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'created_at' => self::iso($client->created_at),
            'updated_at' => self::iso($client->updated_at),
        ];
    }

    /** A booking with its room and guest, both nested and flattened (roomType, clientName…), as the old API sent it. */
    public static function booking(Booking $booking): array
    {
        $room = $booking->room;
        $client = $booking->user;

        return [
            'id' => $booking->id,
            '_id' => (string) $booking->id,
            'client_id' => (int) $booking->client_id,
            'room_id' => (int) $booking->room_id,
            'date' => self::iso($booking->date),
            'status' => $booking->status,
            'check_in' => self::iso($booking->check_in),
            'check_out' => self::iso($booking->check_out),
            'notes' => $booking->notes,
            'roomId' => $room?->id,
            'roomType' => $room?->type,
            'roomFloor' => $room?->floor,
            'roomNumber' => $room ? (int) $room->number : null,
            'roomImages' => $room ? self::publicUrl($room->images) : null,
            'roomPrice' => $room ? (int) $room->price : null,
            'roomOffer' => $room ? (int) $room->offer : null,
            'roomStatus' => $room?->status,
            'roomDescription' => $room?->description,
            'clientId' => $client?->id,
            'clientName' => $client?->name,
            'clientMail' => $client?->email,
            'clientCreatedAt' => self::iso($client?->created_at),
            'clientUpdatedAt' => self::iso($client?->updated_at),
            'room' => $room ? self::room($room) : null,
            'client' => $client ? self::client($client) : null,
        ];
    }

    /** A member of staff, never with the password hash: the old API sent it as an empty string. */
    public static function staff(Admin $staff): array
    {
        return [
            'id' => $staff->id,
            '_id' => (string) $staff->id,
            'name' => $staff->name,
            'full_name' => $staff->full_name,
            'password' => '',
            'mail' => $staff->mail,
            'profile_picture' => self::publicUrl($staff->profile_picture),
            'start' => self::iso($staff->start),
            'description' => $staff->description,
            'contact' => $staff->contact,
            'status' => $staff->status,
            'position' => $staff->position,
        ];
    }

    public static function contact(Contact $contact): array
    {
        return [
            'id' => $contact->id,
            '_id' => (string) $contact->id,
            'customer_name' => $contact->customer_name,
            'customer_mail' => $contact->customer_mail,
            'customer_phone' => $contact->customer_phone,
            'date' => self::iso($contact->date),
            'status' => $contact->status,
            'subject' => $contact->subject,
            'comment' => $contact->comment,
        ];
    }

    public static function amenity(Amenity $amenity): array
    {
        return [
            'id' => $amenity->id,
            '_id' => (string) $amenity->id,
            'name' => $amenity->name,
            'image' => self::publicUrl($amenity->image),
        ];
    }
}
