<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TariffRates;
use App\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class TariffController extends Controller
{
    private function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Radius bumi dalam kilometer

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $distance = $earthRadius * $c;

        return round($distance, 2);
    }
    public function simulate(Request $request): JsonResponse
    {
        $request->validate([
            'origin_location_id' => 'required|exists:locations,location_id',
            'destination_location_id' => 'required|exists:locations,location_id'
        ]);

        try {
            // Ambil data lokasi asal dan tujuan
            $origin = Location::findOrFail($request->origin_location_id);
            $destination = Location::findOrFail($request->destination_location_id);

            // Inisialisasi variabel
            $totalCost = 0;
            $segments = [];
            $totalDistance = 0;

            // Hitung jarak langsung dari asal ke tujuan
            $directDistance = $this->calculateHaversineDistance(
                $origin->latitude,
                $origin->longitude,
                $destination->latitude,
                $destination->longitude
            );

            // Jika asal adalah pusat dan tujuan dalam radius zonasi asal
            if ($origin->is_center) {
                $originTariff = TariffRates::where('is_flat', true)
                    ->where('center_location_id', $origin->location_id)
                    ->first();

                if ($originTariff && $directDistance <= $originTariff->radius_km) {
                    $segments[] = [
                        'segment' => 'Origin Zone (' . $origin->location_name . ' to ' . $destination->location_name . ')',
                        'distance_km' => $directDistance,
                        'tariff' => $originTariff,
                        'cost' => $originTariff->flat_rate,
                        'is_flat' => true
                    ];
                    $totalCost += $originTariff->flat_rate;
                    $totalDistance += $directDistance;

                    return response()->json([
                        'success' => true,
                        'message' => 'Tariff simulation successful',
                        'data' => [
                            'origin' => $origin,
                            'destination' => $destination,
                            'total_distance_km' => $totalDistance,
                            'segments' => $segments,
                            'total_cost' => round($totalCost, 2)
                        ]
                    ], 200);
                }
            }

            // Jika tujuan memiliki parent (misalnya, Bojong Gede -> Bogor)
            if ($destination->parent_id) {
                $parent = Location::findOrFail($destination->parent_id);

                // Hitung jarak dari asal ke parent (Jakarta -> Bogor)
                $distanceToParent = $this->calculateHaversineDistance(
                    $origin->latitude,
                    $origin->longitude,
                    $parent->latitude,
                    $parent->longitude
                );
                $totalDistance += $distanceToParent;

                // Jika asal adalah pusat (Jakarta), tambahkan tarif flat asal
                if ($origin->is_center) {
                    $originTariff = TariffRates::where('is_flat', true)
                        ->where('center_location_id', $origin->location_id)
                        ->first();

                    if ($originTariff) {
                        $segments[] = [
                            'segment' => 'Origin Zone (' . $origin->location_name . ')',
                            'distance_km' => 0,
                            'tariff' => $originTariff,
                            'cost' => $originTariff->flat_rate,
                            'is_flat' => true
                        ];
                        $totalCost += $originTariff->flat_rate;
                    } else {
                        return response()->json([
                            'success' => false,
                            'message' => 'No flat tariff found for origin center: ' . $origin->location_name,
                            'data' => null
                        ], 404);
                    }
                }

                // Cek apakah parent berada dalam radius zonasi asal (Jakarta)
                $applyParentFlatTariff = true;
                if ($origin->is_center) {
                    $originTariff = TariffRates::where('is_flat', true)
                        ->where('center_location_id', $origin->location_id)
                        ->first();
                    if ($originTariff && $distanceToParent <= $originTariff->radius_km) {
                        $applyParentFlatTariff = false; // Skip tarif flat parent jika dalam radius asal
                    }
                }

                // Jika parent adalah pusat dan tarif flat parent perlu diterapkan
                if ($applyParentFlatTariff && $parent->is_center) {
                    $parentTariff = TariffRates::where('is_flat', true)
                        ->where('center_location_id', $parent->location_id)
                        ->first();

                    if ($parentTariff) {
                        $segments[] = [
                            'segment' => 'Transit Zone (' . $parent->location_name . ')',
                            'distance_km' => 0,
                            'tariff' => $parentTariff,
                            'cost' => $parentTariff->flat_rate,
                            'is_flat' => true
                        ];
                        $totalCost += $parentTariff->flat_rate;
                    }
                } elseif ($applyParentFlatTariff) {
                    // Jika parent bukan pusat atau tidak dalam radius asal, gunakan tarif berbasis jarak
                    $distanceTariff = TariffRates::where('is_flat', false)
                        ->where('min_distance_km', '<=', $distanceToParent)
                        ->where('max_distance_km', '>=', $distanceToParent)
                        ->first();

                    if (!$distanceTariff) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No tariff rate found for distance to parent: ' . $distanceToParent . ' km',
                            'data' => null
                        ], 404);
                    }

                    $cost = $distanceTariff->base_rate + ($distanceToParent * $distanceTariff->rate_per_km);
                    $segments[] = [
                        'segment' => 'Origin to Parent (' . $origin->location_name . ' to ' . $parent->location_name . ')',
                        'distance_km' => $distanceToParent,
                        'tariff' => $distanceTariff,
                        'cost' => $cost,
                        'is_flat' => false
                    ];
                    $totalCost += $cost;
                }

                // Hitung jarak dari parent ke tujuan (Bogor -> Bojong Gede)
                $distanceToDestination = $this->calculateHaversineDistance(
                    $parent->latitude,
                    $parent->longitude,
                    $destination->latitude,
                    $destination->longitude
                );
                $totalDistance += $distanceToDestination;

                // Gunakan tarif berbasis jarak untuk segmen parent ke tujuan
                $distanceTariff = TariffRates::where('is_flat', false)
                    ->where('min_distance_km', '<=', $distanceToDestination)
                    ->where('max_distance_km', '>=', $distanceToDestination)
                    ->first();

                if (!$distanceTariff) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No tariff rate found for distance to destination: ' . $distanceToDestination . ' km',
                        'data' => null
                    ], 404);
                }

                $cost = $distanceTariff->base_rate + ($distanceToDestination * $distanceTariff->rate_per_km);
                $segments[] = [
                    'segment' => 'Parent to Destination (' . $parent->location_name . ' to ' . $destination->location_name . ')',
                    'distance_km' => $distanceToDestination,
                    'tariff' => $distanceTariff,
                    'cost' => $cost,
                    'is_flat' => false
                ];
                $totalCost += $cost;
            } else {
                // Jika tidak ada parent, hitung jarak langsung
                $totalDistance += $directDistance;

                $tariff = TariffRates::where('is_flat', true)
                    ->where('center_location_id', $origin->location_id)
                    ->where('radius_km', '>=', $directDistance)
                    ->first();

                if ($tariff) {
                    $segments[] = [
                        'segment' => 'Origin Zone to Destination (' . $origin->location_name . ' to ' . $destination->location_name . ')',
                        'distance_km' => $directDistance,
                        'tariff' => $tariff,
                        'cost' => $tariff->flat_rate,
                        'is_flat' => true
                    ];
                    $totalCost += $tariff->flat_rate;
                } else {
                    $distanceTariff = TariffRates::where('is_flat', false)
                        ->where('min_distance_km', '<=', $directDistance)
                        ->where('max_distance_km', '>=', $directDistance)
                        ->first();

                    if (!$distanceTariff) {
                        return response()->json([
                            'success' => false,
                            'message' => 'No tariff rate found for distance: ' . $directDistance . ' km',
                            'data' => null
                        ], 404);
                    }

                    $cost = $distanceTariff->base_rate + ($directDistance * $distanceTariff->rate_per_km);
                    $segments[] = [
                        'segment' => 'Origin to Destination (' . $origin->location_name . ' to ' . $destination->location_name . ')',
                        'distance_km' => $directDistance,
                        'tariff' => $distanceTariff,
                        'cost' => $cost,
                        'is_flat' => false
                    ];
                    $totalCost += $cost;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Tariff simulation successful',
                'data' => [
                    'origin' => $origin,
                    'destination' => $destination,
                    'total_distance_km' => $totalDistance,
                    'segments' => $segments,
                    'total_cost' => round($totalCost, 2)
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to simulate tariff: ' . $e->getMessage(),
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
            $tariff = TariffRates::findOrFail($id);
            return response()->json([
                'success' => true,
                'message' => 'Tariff rate retrieved successfully',
                'data' => $tariff
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Tariff rate not found or error occurred: ' . $e->getMessage(),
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
            'min_distance_km' => 'required|numeric|min:0',
            'max_distance_km' => 'required|numeric|min:0|gt:min_distance_km',
            'rate_per_km' => 'required|numeric|min:0',
            'base_rate' => 'required|numeric|min:0'
        ]);

        try {
            return DB::transaction(function () use ($request, $id) {
                $tariff = TariffRates::findOrFail($id);
                $tariff->min_distance_km = $request->min_distance_km;
                $tariff->max_distance_km = $request->max_distance_km;
                $tariff->rate_per_km = $request->rate_per_km;
                $tariff->base_rate = $request->base_rate;
                $tariff->save();

                return response()->json([
                    'success' => true,
                    'message' => 'Tariff rate updated successfully',
                    'data' => $tariff
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update tariff rate: ' . $e->getMessage(),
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
            $tariff = TariffRates::findOrFail($id);
            $tariff->delete();

            return response()->json([
                'success' => true,
                'message' => 'Tariff rate deleted successfully',
                'data' => null
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete tariff rate: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }
}