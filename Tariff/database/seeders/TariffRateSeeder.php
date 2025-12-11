<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TariffRates;
use App\Models\Location;

class TariffRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = Location::where('is_center', true)->get();
        foreach ($locations as $loc) {
            TariffRates::create([
                'is_flat' => true,
                'flat_rate' => 20000,
                'radius_km' => 50,
                'center_location_id' => $loc->id
            ]);
        }
        TariffRates::create([
            'min_distance_km' => 0,
            'max_distance_km' => 100,
            'rate_per_km' => 500,
            'base_rate' => 1000,
            'is_flat' => false,
        ]);
        TariffRates::create([
            'min_distance_km' => 101,
            'max_distance_km' => 500,
            'rate_per_km' => 450,
            'base_rate' => 2000,
            'is_flat' => false,
        ]);
        TariffRates::create([
            'min_distance_km' => 501,
            'max_distance_km' => 500,
            'rate_per_km' => 400,
            'base_rate' => 3000,
            'is_flat' => false,
        ]);
        
    }
}
