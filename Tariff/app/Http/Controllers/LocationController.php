<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        try {
            $data = Location::all();
            return response()->json([
                'success' => true,
                'message' => 'Locations retrieved successfully',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve locations: ' . $e->getMessage(),
                'data' => []
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:6',
            'is_center' => '',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'parent_id' => 'exists:locations,location_id'
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $location = new Location();
                $location->location_name = $request->name;
                $location->location_code = $request->code;
                $location->latitude = $request->latitude;
                $location->longitude = $request->longitude;
                $location->is_center = $request->is_center ? true : false;
                if($request->has('parent_id') && $request->parent_id) {
                    $location->parent_id = $request->parent_id;
                };
                $location->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Location created successfully',
                    'data' => $location
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create location: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        try {
            $location = Location::findOrFail($id);
            return response()->json([
                'success' => true,
                'message' => 'Location retrieved successfully',
                'data' => $location
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Location not found or error occurred: ' . $e->getMessage(),
                'data' => null
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180'
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $location = Location::findOrFail($id);
                $location->location_name = $request->name;
                $location->latitude = $request->latitude;
                $location->longitude = $request->longitude;
                $location->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Location updated successfully',
                    'data' => $location
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update location: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): JsonResponse
    {
        try {
            $location = Location::findOrFail($id);
            $location->delete();

            return response()->json([
                'success' => true,
                'message' => 'Location deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete location: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
}