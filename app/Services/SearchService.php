<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\Inventory;
use App\Models\Discount;
use App\Models\MealPlan;
use Carbon\Carbon;

class SearchService
{
    public function search($data)
    {
        try {
            // Validate and parse dates
            if (empty($data['check_in']) || empty($data['check_out'])) {
                return ['error' => 'Check-in and Check-out dates are required'];
            }

            try {
                $checkIn = Carbon::parse($data['check_in']);
                $checkOut = Carbon::parse($data['check_out']);
            } catch (\Exception $e) {
                return ['error' => 'Invalid date format'];
            }

            if ($checkIn->gte($checkOut)) {
                return ['error' => 'Check-out date must be after check-in date'];
            }

            $days = $checkIn->diffInDays($checkOut);

            // Validate guests
            $guests = $data['guests'] ?? 1;
            if ($guests <= 0) $guests = 1;

            // Validate meal plan
            $mealPlanName = $data['meal_plan'] ?? null;
            $mealPlan = MealPlan::where('name', $mealPlanName)->first();
            if (!$mealPlan) {
                return ['error' => 'Invalid meal plan selected'];
            }

            $results = [];
            $roomTypes = RoomType::all();

            foreach ($roomTypes as $room) {

                // Guest capacity check
                if ($guests > $room->max_adults) {
                    continue;
                }

                $totalPrice = 0;
                $isAvailable = true;
                $appliedDiscounts = [];

                // Bulk inventory fetch
                $inventories = Inventory::where('room_type_id', $room->id)
                    ->whereBetween('date', [$checkIn, $checkOut->copy()->subDay()])
                    ->get()
                    ->keyBy(function($inv) {
                        // Ensure date is Carbon instance
                        return Carbon::parse($inv->date)->toDateString();
                    });

                // Loop each date
                for ($date = $checkIn->copy(); $date < $checkOut; $date->addDay()) {
                    $inv = $inventories->get($date->toDateString());

                    if (!$inv || $inv->available_rooms <= 0) {
                        $isAvailable = false;
                        break;
                    }

                    $price = $inv->base_price;
                    $price += $mealPlan->price_per_night; // Add meal plan

                    $totalPrice += $price;
                }

                if (!$isAvailable) {
                    $results[] = [
                        'room_type' => $room->name,
                        'available' => false,
                        'message' => 'Sold Out'
                    ];
                    continue;
                }

                // Apply Discounts safely
                $discounts = Discount::whereIn('type', ['long_stay', 'last_minute'])->get();

                foreach ($discounts as $discount) {
                    if ($discount->type == 'long_stay' && $days >= ($discount->min_days ?? 0)) {
                        $discountAmount = ($totalPrice * ($discount->value ?? 0)) / 100;
                        $totalPrice -= $discountAmount;
                        $appliedDiscounts['long_stay'] = $discount->value ?? 0;
                    }

                    if ($discount->type == 'last_minute' && Carbon::today()->diffInDays($checkIn) <= ($discount->last_minute_days ?? 0)) {
                        $discountAmount = ($totalPrice * ($discount->value ?? 0)) / 100;
                        $totalPrice -= $discountAmount;
                        $appliedDiscounts['last_minute'] = $discount->value ?? 0;
                    }
                }

                $results[] = [
                    'room_type' => $room->name,
                    'available' => true,
                    'price' => round($totalPrice),
                    'discounts_applied' => $appliedDiscounts
                ];
            }

            return $results;

        } catch (\Exception $e) {
            // Catch any unexpected error and return safe response
            return ['error' => 'Something went wrong: ' . $e->getMessage()];
        }
    }
}