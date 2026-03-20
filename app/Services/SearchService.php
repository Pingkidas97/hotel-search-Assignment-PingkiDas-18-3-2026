<?php

namespace App\Services;

use App\Models\RoomType;
use App\Models\RatePlanPrice;
use App\Models\Inventory;
use Carbon\Carbon;

class SearchService
{
    public function search($data)
    {
        try {
            // Parse dates
            $checkIn = Carbon::parse($data['check_in']);
            $checkOut = Carbon::parse($data['check_out']);

            if ($checkIn->gte($checkOut)) {
                return [
                    'status' => false,
                    'message' => 'Invalid date range'
                ];
            }

            $guests = $data['guests'] ?? 1;
            $nights = $checkIn->diffInDays($checkOut);

            $results = [];

            // Preload room types + rate plans + discounts
            $roomTypes = RoomType::with('ratePlans.discounts')->get();

            // Preload inventories and prices for efficiency
            $inventories = Inventory::whereBetween('date', [$checkIn, $checkOut->copy()->subDay()])
                ->get()
                ->groupBy(['room_type_id', 'date']);
            
            $prices = RatePlanPrice::whereBetween('date', [$checkIn, $checkOut->copy()->subDay()])
                ->get()
                ->groupBy(['rate_plan_id', 'date']);

            foreach ($roomTypes as $room) {
                // Skip if guest count exceeds room capacity
                if ($guests > $room->max_adults) continue;

                $roomHasAvailability = false;

                $roomData = [
                    'room_type' => $room->name,
                    'max_adults' => $room->max_adults,
                    'available' => false,
                    'rate_plans' => []
                ];

                foreach ($room->ratePlans as $plan) {

                    $totalBasePrice = 0;
                    $pricePerNight = 0;
                    $currentDate = $checkIn->copy();
                    $isAvailable = true;
                    $minAvailableRooms = PHP_INT_MAX;

                    while ($currentDate < $checkOut) {
                        $date = $currentDate->toDateString();

                        $inventory = $inventories[$room->id][$date][0] ?? null;
                        $priceRow = $prices[$plan->id][$date][0] ?? null;

                        // Sold out if no price or no inventory or 0 rooms
                        if (!$priceRow || !$inventory || $inventory->available_rooms <= 0) {
                            $isAvailable = false;
                            break;
                        }

                        $minAvailableRooms = min($minAvailableRooms, $inventory->available_rooms);

                        $pricePerNight = $priceRow->price;
                        $totalBasePrice += $priceRow->price;

                        $currentDate->addDay();
                    }

                    // Rate plan sold out
                    if (!$isAvailable) {
                        $roomData['rate_plans'][] = [
                            'rate_plan_code' => $plan->code,
                            'rate_plan_name' => $plan->name,
                            'available' => false,
                            'message' => 'Sold Out',
                            'available_rooms' => 0
                        ];
                        continue;
                    }

                    // At least one rate plan available → room available
                    $roomHasAvailability = true;

                    $discountPercent = $plan->discounts->first()->value ?? 0;
                    $discountAmount = ($totalBasePrice * $discountPercent) / 100;
                    $finalPrice = $totalBasePrice - $discountAmount;

                    $roomData['rate_plans'][] = [
                        'rate_plan_code' => $plan->code,
                        'rate_plan_name' => $plan->name,

                        'price_per_night' => $pricePerNight,
                        'nights' => $nights,
                        'total_base_price' => $totalBasePrice,

                        'discount_percent' => $discountPercent,
                        'discount_amount' => round($discountAmount, 2),

                        'final_price' => round($finalPrice, 2),

                        'available_rooms' => $minAvailableRooms
                    ];
                }

                $roomData['available'] = $roomHasAvailability;

                $results[] = $roomData;
            }

            return  $results;

        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Something went wrong',
                'error' => $e->getMessage()
            ];
        }
    }
}