<?php

use App\Models\Admin;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Contact;
use App\Models\Room;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** A bcrypt hash as the dashboard (bcryptjs) writes it: $2a$, which Laravel's own hasher refuses. */
function bcryptjsHash(string $password): string
{
    return '$2a$'.substr(password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]), 4);
}

function staffMember(array $overrides = []): Admin
{
    return Admin::factory()->create(array_merge(['name' => 'reception', 'password' => bcryptjsHash('secret-pass')], $overrides));
}

function signedInStaff(): Admin
{
    $staff = staffMember();
    Sanctum::actingAs($staff);

    return $staff;
}

function roomPayload(array $overrides = []): array
{
    return array_merge([
        'type' => 'Suite',
        'floor' => 'Floor 3',
        'number' => 301,
        'images' => '/assets/rooms2.png',
        'price' => 25000,
        'offer' => 10,
        'status' => 'available',
        'description' => 'A quiet suite over the bay.',
    ], $overrides);
}

// --- Signing in -----------------------------------------------------------------------------------------------

test('API LOGIN: empty fields are an invalidLogin with an error under each field', function () {
    $this->postJson('/api/login', ['username' => '', 'password' => ''])
        ->assertOk()
        ->assertJson(['responseStatus' => 'invalidLogin'])
        ->assertJsonPath('errors.0.path', 'username')
        ->assertJsonPath('errors.1.path', 'password');
});

test('API LOGIN: an unknown user or a wrong password is a failedLogin on that field', function () {
    staffMember();

    $this->postJson('/api/login', ['username' => 'nobody', 'password' => 'secret-pass'])
        ->assertOk()->assertJson(['responseStatus' => 'failedLogin', 'errors' => [['path' => 'username', 'msg' => 'User not found']]]);

    $this->postJson('/api/login', ['username' => 'reception', 'password' => 'wrong'])
        ->assertOk()->assertJson(['responseStatus' => 'failedLogin', 'errors' => [['path' => 'password', 'msg' => 'Wrong Password']]]);
});

test('API LOGIN: staff with a bcryptjs password get a token that signs them in, until it expires', function () {
    $staff = staffMember();

    $token = $this->postJson('/api/login', ['username' => 'reception', 'password' => 'secret-pass'])
        ->assertOk()
        ->assertJson(['responseStatus' => 'validLogin'])
        ->json('token');

    expect($token)->toBeString()->not->toBeEmpty();

    // The dashboard writes "bearer" in lower case, and sends no Accept header
    $this->withHeaders(['Authorization' => 'bearer '.$token])->get('/api/user/sso')
        ->assertOk()
        ->assertJsonPath('user._id', (string) $staff->id)
        ->assertJsonPath('user.name', 'reception')
        ->assertJsonPath('user.password', '');

    $this->travel(121)->minutes();
    $this->app['auth']->forgetGuards();

    $this->withHeaders(['Authorization' => 'bearer '.$token])->get('/api/user/sso')->assertUnauthorized();
});

test('API LOGIN: too many attempts are turned away', function () {
    staffMember();

    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/login', ['username' => 'reception', 'password' => 'wrong'])->assertOk();
    }

    $this->postJson('/api/login', ['username' => 'reception', 'password' => 'wrong'])->assertStatus(429);
});

// --- Who gets in ----------------------------------------------------------------------------------------------

test('API ACCESS: without a token the answer is a JSON 401, not the site\'s sign-in page', function () {
    $this->get('/api/room')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    $this->withHeaders(['Authorization' => 'bearer not-a-token'])->get('/api/bookings')->assertUnauthorized();
});

test('API ACCESS: a guest signed in to the hotel site gets nothing from the API', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/api/client')->assertUnauthorized();
});

test('API ACCESS: the dashboard may call it from another domain', function () {
    $this->call('OPTIONS', '/api/room', server: [
        'HTTP_ORIGIN' => 'https://dashboard.example.com',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'PUT',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
    ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', '*');
});

// --- Rooms ----------------------------------------------------------------------------------------------------

test('API ROOMS: listed with string ids, amenity ids and full picture URLs', function () {
    signedInStaff();
    $wifi = Amenity::factory()->create(['name' => 'Wifi', 'image' => '/assets/amenities1.png']);
    $room = Room::factory()->create(['images' => '/assets/rooms1.png']);
    $room->amenities()->sync([$wifi->id]); // the factory adds random ones

    $this->get('/api/room')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $room->id)
        ->assertJsonPath('0._id', (string) $room->id)
        ->assertJsonPath('0.amenities', [(string) $wifi->id])
        ->assertJsonPath('0.images', url('/assets/rooms1.png'));

    $this->get("/api/room/{$room->id}")->assertOk()->assertJsonPath('type', $room->type);
});

test('API ROOMS: created, edited and deleted as the dashboard does it', function () {
    signedInStaff();
    [$wifi, $bar] = [Amenity::factory()->create(['name' => 'Wifi', 'image' => 'a.png']), Amenity::factory()->create(['name' => 'Bar', 'image' => 'b.png'])];

    $created = $this->postJson('/api/room', roomPayload(['amenities' => [(string) $wifi->id, (string) $bar->id]]))
        ->assertCreated()
        ->assertJsonPath('amenities', [(string) $wifi->id, (string) $bar->id])
        ->json();

    // The dashboard sends the whole room back, with the picture's full URL as it got it
    $this->putJson("/api/room/{$created['_id']}", array_merge($created, ['price' => 30000, 'amenities' => [(string) $bar->id]]))
        ->assertCreated()
        ->assertJsonPath('price', 30000)
        ->assertJsonPath('amenities', [(string) $bar->id]);

    expect(Room::find($created['id']))->images->toBe('/assets/rooms2.png')->price->toBe(30000);

    $this->deleteJson("/api/room/{$created['_id']}")->assertCreated()->assertExactJson(['_id' => (string) $created['id']]);
    expect(Room::find($created['id']))->toBeNull();
});

test('API ROOMS: a bad id, a missing room or a bad field is a 400', function () {
    signedInStaff();

    $this->get('/api/room/abc')->assertStatus(400)->assertExactJson(['error' => 'Invalid Id']);
    $this->get('/api/room/999')->assertStatus(400)->assertExactJson(['error' => 'Invalid Room']);
    $this->postJson('/api/room', roomPayload(['type' => 'Penthouse']))->assertStatus(400)->assertJsonStructure(['errors' => ['type']]);
});

// --- Bookings -------------------------------------------------------------------------------------------------

test('API BOOKINGS: listed with their room and guest, nested and flattened', function () {
    signedInStaff();
    $guest = User::factory()->create(['name' => 'Ana Guest']);
    $booking = Booking::factory()->create(['client_id' => $guest->id, 'date' => '2026-12-01 10:00:00']);

    $this->get('/api/bookings')
        ->assertOk()
        ->assertJsonPath('0._id', (string) $booking->id)
        ->assertJsonPath('0.date', '2026-12-01T10:00:00.000Z')
        ->assertJsonPath('0.clientName', 'Ana Guest')
        ->assertJsonPath('0.client.email', $guest->email)
        ->assertJsonPath('0.roomType', $booking->room->type)
        ->assertJsonPath('0.room._id', (string) $booking->room_id)
        ->assertJsonMissingPath('0.client.password');
});

test('API BOOKINGS: created and edited from the dashboard\'s form', function () {
    signedInStaff();
    $guest = User::factory()->create();
    $room = Room::factory()->create();

    $created = $this->postJson('/api/bookings', [
        'client' => (string) $guest->id,
        'client_id' => $guest->id,
        'room_id' => $room->id,
        'date' => '2026-12-10T09:30:00.000Z',
        'status' => 'checking_in',
        'check_in' => '2026-12-20T00:00:00.000Z',
        'check_out' => '2026-12-23T00:00:00.000Z',
        'notes' => '',
    ])->assertCreated()
        ->assertJsonPath('check_in', '2026-12-20T00:00:00.000Z')
        ->assertJsonPath('notes', '')
        ->json();

    $this->putJson("/api/bookings/{$created['_id']}", array_merge($created, ['status' => 'in_progress']))
        ->assertCreated()->assertJsonPath('status', 'in_progress');

    $this->postJson('/api/bookings', array_merge($created, ['check_out' => '2026-12-01T00:00:00.000Z']))
        ->assertStatus(400)->assertJsonStructure(['errors' => ['check_out']]);
});

// --- Staff ----------------------------------------------------------------------------------------------------

test('API STAFF: a new member keeps the password hash the dashboard made, and can sign in with it', function () {
    signedInStaff();

    $created = $this->postJson('/api/user', [
        'name' => 'newbie',
        'full_name' => 'New Person',
        'mail' => 'newbie@example.com',
        'password' => bcryptjsHash('first-day'),
        'profile_picture' => 'https://example.com/me.png',
        'start' => '2026-12-01T00:00:00.000Z',
        'description' => 'Front desk',
        'contact' => '600 000 000',
        'status' => 'active',
        'position' => 'reception',
    ])->assertCreated()->assertJsonPath('password', '')->json();

    $this->postJson('/api/login', ['username' => 'newbie', 'password' => 'first-day'])->assertJson(['responseStatus' => 'validLogin']);

    // An edit with an empty password keeps the current one
    $this->putJson("/api/user/{$created['_id']}", array_merge($created, ['position' => 'manager', 'password' => '']))
        ->assertCreated()->assertJsonPath('position', 'manager');

    $this->postJson('/api/login', ['username' => 'newbie', 'password' => 'first-day'])->assertJson(['responseStatus' => 'validLogin']);
});

test('API STAFF: the list never shows password hashes', function () {
    signedInStaff();

    $response = $this->get('/api/user')->assertOk()->assertJsonPath('0.password', '');

    expect($response->getContent())->not->toContain('$2a$');
});

// --- Contact, amenities, guests -------------------------------------------------------------------------------

test('API CONTACT: a message is archived', function () {
    signedInStaff();
    $message = Contact::factory()->create(['status' => 'active']);

    $sent = $this->get("/api/contact/{$message->id}")->assertOk()->json();

    $this->putJson("/api/contact/{$message->id}", array_merge($sent, ['status' => 'archived']))
        ->assertCreated()->assertJsonPath('status', 'archived');

    expect($message->fresh()->status)->toBe('archived');
});

test('API AMENITIES: renamed without losing the picture the site shows', function () {
    signedInStaff();
    $amenity = Amenity::factory()->create(['name' => 'Wifi', 'image' => '/assets/amenities1.png']);

    $this->putJson("/api/amenities/{$amenity->id}", ['name' => 'Fast Wifi'])->assertCreated()->assertJsonPath('name', 'Fast Wifi');

    expect($amenity->fresh())->name->toBe('Fast Wifi')->image->toBe('/assets/amenities1.png');
});

test('API GUESTS: listed without passwords', function () {
    signedInStaff();
    $guest = User::factory()->create();

    $this->get('/api/client')
        ->assertOk()
        ->assertJsonPath('0._id', (string) $guest->id)
        ->assertJsonPath('0.email', $guest->email)
        ->assertJsonMissingPath('0.password')
        ->assertJsonMissingPath('0.remember_token');
});
