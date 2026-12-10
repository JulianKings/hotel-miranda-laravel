<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Support\DemoBookings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;

function demoBookingsMigration(): object
{
    return require database_path('migrations/2026_12_10_000000_realistic_demo_bookings.php');
}

test('a demo stay is ordered before it starts, ends after it starts and has the status of today', function () {
    $now = CarbonImmutable::now();

    foreach (range(1, 300) as $ignored) {
        $stay = DemoBookings::stay($now);

        expect($stay['date']->lessThanOrEqualTo($now))->toBeTrue()
            ->and($stay['date']->lessThanOrEqualTo($stay['check_in']))->toBeTrue()
            ->and($stay['check_out']->greaterThan($stay['check_in']))->toBeTrue()
            ->and($stay['status'])->toBe(DemoBookings::status($stay['check_in'], $stay['check_out'], $now))
            ->and($stay['notes'])->toBeIn(DemoBookings::NOTES);
    }
});

test('the status follows today', function () {
    $now = CarbonImmutable::parse('2026-12-10 12:00');

    expect(DemoBookings::status($now->addDay(), $now->addDays(3), $now))->toBe('checking_in')
        ->and(DemoBookings::status($now->subDay(), $now->addDay(), $now))->toBe('in_progress')
        ->and(DemoBookings::status($now->subDays(3), $now->subDay(), $now))->toBe('checking_out');
});

test('the data migration rewrites the seeded bookings, leaves site bookings alone and can be undone', function () {
    $testUser = User::factory()->secondaryTestUser()->create();
    $visitor = User::factory()->create(['email' => 'visitor@example.org']);
    $room = Room::factory()->create();

    $seeded = Booking::create([
        'client_id' => $testUser->id, 'room_id' => $room->id, 'status' => 'checking_out',
        'date' => '1996-12-26 10:00:00', 'check_in' => '2020-07-06 14:00:00', 'check_out' => '2009-05-18 12:00:00',
        'notes' => 'Lorem ipsum dolor sit amet.',
    ]);
    $site = Booking::create([
        'client_id' => $visitor->id, 'room_id' => $room->id, 'status' => 'in_progress',
        'date' => '2026-12-01 10:00:00', 'check_in' => '2026-12-20 14:00:00', 'check_out' => '2026-12-22 12:00:00',
        'notes' => '',
    ]);
    $siteBefore = $site->fresh()->only(['client_id', 'date', 'status', 'check_in', 'check_out', 'notes']);

    $migration = demoBookingsMigration();
    $migration->up();

    $rewritten = $seeded->fresh();
    $checkIn = CarbonImmutable::parse($rewritten->check_in);
    $checkOut = CarbonImmutable::parse($rewritten->check_out);

    expect(CarbonImmutable::parse($rewritten->date)->lessThanOrEqualTo($checkIn))->toBeTrue()
        ->and($checkOut->greaterThan($checkIn))->toBeTrue()
        ->and($rewritten->status)->toBe(DemoBookings::status($checkIn, $checkOut, CarbonImmutable::now()))
        ->and($rewritten->user->name)->toBeIn(array_column(DemoBookings::GUESTS, 0))
        ->and($site->fresh()->only(array_keys($siteBefore)))->toBe($siteBefore)
        ->and(Schema::hasTable('bookings_backup_2026_12_10'))->toBeTrue();

    $migration->down();

    $restored = $seeded->fresh();
    expect($restored->client_id)->toEqual($testUser->id)
        ->and((string) $restored->date)->toStartWith('1996-12-26')
        ->and($restored->notes)->toBe('Lorem ipsum dolor sit amet.')
        ->and(User::where('email', 'lucia.romero@example.com')->exists())->toBeFalse()
        ->and(Schema::hasTable('bookings_backup_2026_12_10'))->toBeFalse();
});

test('the data migration does nothing on a database without seeded bookings', function () {
    demoBookingsMigration()->up();

    expect(Schema::hasTable('bookings_backup_2026_12_10'))->toBeFalse()
        ->and(User::count())->toBe(0);
});
