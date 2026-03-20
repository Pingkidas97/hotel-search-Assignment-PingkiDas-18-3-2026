<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SearchService;
use App\Models\RoomType;
use Illuminate\Support\Facades\Validator;

class SearchController extends Controller
{
    public function search(Request $request, SearchService $searchService)
    {
        $maxGuests = RoomType::max('max_adults');

        $validator = Validator::make($request->all(), [
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'guests' => 'required|integer|min:1|max:' . $maxGuests,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $searchService->search($request->all());

        if (isset($data['error'])) {
            return response()->json([
                'status' => false,
                'message' => $data['error']
            ], 500);
        }

        return response()->json([
            'status' => true,
            'message' => 'Search results fetched successfully',
            'data' => $data
        ]);
    }
}