<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Room;
use App\Models\User;
use App\Support\DemoBookings;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return DemoBookings::stay() + [
            'client_id' => User::query()->inRandomOrder()->value('id') ?? User::factory(),
            'room_id' => Room::factory(),
        ];
    }
}
