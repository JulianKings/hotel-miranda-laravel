<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Amenity;
use App\Models\Room;
use App\Models\Contact;
use App\Models\Booking;
use App\Models\RoomAmenity;
use App\Models\Admin;
use App\Support\DemoBookings;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Contact::factory(30)->create();

        User::factory()->primaryTestUser()->create();
        User::factory()->secondaryTestUser()->create();
        User::factory()->tertiaryTestUser()->create();

        Admin::factory()->defaultDeveloper()->create();
        Admin::factory()->defaultAdmin()->create();
        Admin::factory()->defaultDuck()->create();
        Admin::factory()->defaultTest()->create();

        $amenities = ['Air conditioner', 'Breakfast', 'Cleaning', 'Grocery', 'Shop near', '24/7 Online Support', 'Smart Security', 'High speed WiFi', 'Kitchen', 'Shower', 'Single bed', 'Towels', 'Strong locker', 'Expert Team'];

        $amenityId = 1;
        foreach ($amenities as $amenity):
            Amenity::factory()->create([
                'name' => $amenity,
                'image' => '/assets/amenities' . $amenityId++ . '.png'
            ]);
        endforeach;

        $guests = collect(DemoBookings::GUESTS)
            ->map(fn (array $guest) => User::factory()->create(['name' => $guest[0], 'email' => $guest[1]])->id);

        Room::factory(50)->has(Booking::factory()->count(fake()->numberBetween(5, 15))
            ->state(fn () => ['client_id' => $guests->random()])
        )->create();

    }
}
