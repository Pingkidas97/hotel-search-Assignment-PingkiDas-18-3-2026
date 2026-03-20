<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\RoomType;
use App\Models\RatePlan;
use App\Models\RatePlanPrice;
use App\Models\Discount;
use App\Models\Inventory;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();

        // 1️ Room Types (bulk insert)
        $roomTypesData = [
            ['name' => 'Standard', 'max_adults' => 3, 'total_rooms' => 5, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Deluxe', 'max_adults' => 4, 'total_rooms' => 5, 'created_at' => now(), 'updated_at' => now()],
        ];

        RoomType::insert($roomTypesData);

        $roomTypes = RoomType::all()->keyBy('name');

        // 2️ Rate Plans (bulk insert)
        $ratePlansData = [
            // Standard
            ['room_type_id' => $roomTypes['Standard']->id, 'name' => 'Room Only', 'code' => 'EP', 'created_at' => now(), 'updated_at' => now()],
            ['room_type_id' => $roomTypes['Standard']->id, 'name' => 'Breakfast Included', 'code' => 'CP', 'created_at' => now(), 'updated_at' => now()],
            // Deluxe
            ['room_type_id' => $roomTypes['Deluxe']->id, 'name' => 'Breakfast Included', 'code' => 'CP', 'created_at' => now(), 'updated_at' => now()],
            ['room_type_id' => $roomTypes['Deluxe']->id, 'name' => 'All Meals Included', 'code' => 'MAP', 'created_at' => now(), 'updated_at' => now()],
        ];

        RatePlan::insert($ratePlansData);

        $ratePlans = RatePlan::all()->keyBy(function($plan) {
            return $plan->room_type_id . '_' . $plan->code;
        });

        // 3️ Rate Plan Prices (next 30 days, bulk insert)
        $ratePlanPricesData = [];
        foreach ($ratePlans as $plan) {
            for ($i = 0; $i < 30; $i++) {
                $date = $today->copy()->addDays($i);
                $price = match ($plan->code) {
                    'EP' => 2500,
                    'CP' => 3000,
                    'MAP' => 4000,
                };

                $ratePlanPricesData[] = [
                    'rate_plan_id' => $plan->id,
                    'date' => $date,
                    'price' => $price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        RatePlanPrice::insert($ratePlanPricesData);

        // 4️ Discounts (bulk insert)
        $discountsData = [
            // Standard EP → 5%
            ['rate_plan_id' => $ratePlans[$roomTypes['Standard']->id.'_EP']->id, 'type' => 'early_bird', 'value' => 5, 'created_at' => now(), 'updated_at' => now()],
            // Standard CP → 10%
            ['rate_plan_id' => $ratePlans[$roomTypes['Standard']->id.'_CP']->id, 'type' => 'early_bird', 'value' => 10, 'created_at' => now(), 'updated_at' => now()],
            // Deluxe CP → 10%
            ['rate_plan_id' => $ratePlans[$roomTypes['Deluxe']->id.'_CP']->id, 'type' => 'early_bird', 'value' => 10, 'created_at' => now(), 'updated_at' => now()],
            // Deluxe MAP → 10%
            ['rate_plan_id' => $ratePlans[$roomTypes['Deluxe']->id.'_MAP']->id, 'type' => 'early_bird', 'value' => 10, 'created_at' => now(), 'updated_at' => now()],
        ];

        Discount::insert($discountsData);

        // 5️ Inventory (next 30 days, bulk insert)
        $inventoryData = [];
        foreach ($roomTypes as $room) {
            for ($i = 0; $i < 30; $i++) {
                $date = $today->copy()->addDays($i);

                $inventoryData[] = [
                    'room_type_id' => $room->id,
                    'date' => $date,
                    'available_rooms' => $room->total_rooms, // all rooms available by default
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        Inventory::insert($inventoryData);
    }
}