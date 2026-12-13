<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\State;
use Illuminate\Http\JsonResponse;

class StateController extends Controller
{
    public function index(): JsonResponse
    {
        $states = State::query()
            ->select(['id', 'name', 'code'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'States retrieved successfully.',
            'data' => $states,
        ]);
    }

    public function city(State $state): JsonResponse
    {
        $cities = $state->cities()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'message' => 'Cities retrieved successfully.',
            'data' => $cities,
        ]);
    }
}