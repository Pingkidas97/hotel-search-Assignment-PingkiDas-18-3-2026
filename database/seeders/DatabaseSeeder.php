<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\RoomType;
use App\Models\Inventory;
use App\Models\Discount;
use App\Models\MealPlan;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        //Room Types
        $roomTypes = [
            ['name' => 'Standard', 'max_adults' => 3, 'total_rooms' => 5],
            ['name' => 'Deluxe', 'max_adults' => 3, 'total_rooms' => 5],
        ];

        foreach ($roomTypes as $room) {
            RoomType::create($room);
        }

        //Meal Plans
        $mealPlans = [
            ['name' => 'room_only', 'price_per_night' => 0],
            ['name' => 'breakfast', 'price_per_night' => 500],
        ];

        foreach ($mealPlans as $plan) {
            MealPlan::create($plan);
        }

        //Discounts
        $discounts = [
            ['type' => 'long_stay', 'value' => 10, 'min_days' => 3],
            ['type' => 'last_minute', 'value' => 15, 'last_minute_days' => 3],
        ];

        foreach ($discounts as $discount) {
            Discount::create($discount);
        }

        //Inventory (next 30 days)
        $roomTypes = RoomType::all();

        foreach ($roomTypes as $room) {
            if ($room->name == 'Standard') {
                $price = 2500;
            } elseif ($room->name == 'Deluxe') {
                $price = 3500;
            }
            for ($i = 0; $i < 30; $i++) {
                Inventory::create([
                    'room_type_id' => $room->id,
                    'date' => Carbon::today()->addDays($i),
                    'available_rooms' => 5,
                    'base_price' => $price,
                ]);
            }
        }


        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
