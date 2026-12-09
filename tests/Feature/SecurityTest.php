<?php

use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\File;

function bookableRoom(): Room
{
    Amenity::factory()->create(['name' => 'Breakfast', 'image' => '/assets/amenities2.png']);
    return Room::factory()->create(['status' => 'available', 'price' => 10000, 'offer' => 0]);
}

function bookingForm(array $overrides = []): array
{
    return array_merge([
        'card_number' => '4242424242424242',
        'card_month' => 12,
        'card_year' => (int) date('Y') + 2,
        'card_key' => '123',
        'card_owner' => 'Test Owner',
        'check_in' => now()->addDays(10)->toDateString(),
        'check_out' => now()->addDays(13)->toDateString(),
    ], $overrides);
}

function paymentsFileOf(User $user): string
{
    return storage_path('app/private/payments/'.$user->id.'/payments.csv');
}

afterEach(function () {
    File::deleteDirectory(storage_path('app/private/payments'));
});

test('BOOKING: a guest is sent to sign in', function () {
    $room = bookableRoom();

    $this->post("/rooms/{$room->id}", bookingForm())->assertRedirect('/login');
    expect(Booking::count())->toBe(0);
});

test('BOOKING: a valid booking is stored and its price is the nights booked', function () {
    $user = User::factory()->create();
    $room = bookableRoom();

    $this->actingAs($user)->post("/rooms/{$room->id}", bookingForm())->assertRedirect('/bookings');

    expect(Booking::where('room_id', $room->id)->where('client_id', $user->id)->count())->toBe(1);
    $this->assertDatabaseHas('client_payments', ['client_id' => $user->id, 'amount' => 30000]);
});

test('BOOKING: the payment record keeps no card number or CVV', function () {
    $user = User::factory()->create();
    $room = bookableRoom();

    $this->actingAs($user)->post("/rooms/{$room->id}", bookingForm());

    $csv = File::get(paymentsFileOf($user));
    expect($csv)->not->toContain('4242424242424242')
        ->and($csv)->not->toContain('CVV')
        ->and($csv)->toContain('**** 4242');
});

test('BOOKING: dates in the past or in the wrong order are refused', function (array $dates, string $field) {
    $user = User::factory()->create();
    $room = bookableRoom();

    $this->actingAs($user)->post("/rooms/{$room->id}", bookingForm($dates))->assertSessionHasErrors($field);
    expect(Booking::count())->toBe(0);
})->with([
    'check-in in the past' => [['check_in' => '2020-01-01', 'check_out' => '2020-01-05'], 'check_in'],
    'check-out before check-in' => [['check_in' => now()->addDays(5)->toDateString(), 'check_out' => now()->addDays(2)->toDateString()], 'check_out'],
]);

test('BOOKING: a room already booked on those dates is refused', function () {
    $user = User::factory()->create();
    $room = bookableRoom();
    Booking::create([
        'client_id' => $user->id, 'date' => now(), 'status' => 'in_progress', 'room_id' => $room->id,
        'check_in' => now()->addDays(9), 'check_out' => now()->addDays(14), 'notes' => '',
    ]);

    $this->actingAs($user)->post("/rooms/{$room->id}", bookingForm())->assertSessionHasErrors('general');
    expect(Booking::count())->toBe(1);
});

test('ROOMS: searching by dates works without a CSRF token in the address', function () {
    bookableRoom();

    $this->get('/rooms?check_in='.now()->addDays(1)->toDateString().'&check_out='.now()->addDays(3)->toDateString())
        ->assertStatus(200);
});

test('CONTACT: the page works without an Unsplash key', function () {
    config(['services.unsplash.key' => null]);

    $this->get('/contact')->assertStatus(200)->assertSee('assets/hotel.png');
});

test('ACTIVITIES: only the types the database accepts are allowed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/activities/add', ['type' => 'skydiving', 'date' => now()->toDateString(), 'notes' => 'x'])
        ->assertSessionHasErrorsIn('createActivity', 'type');
});
