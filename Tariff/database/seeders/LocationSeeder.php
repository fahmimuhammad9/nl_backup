<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Location::create([
            'location_name' => 'Jakarta',
            'location_code' => 'CGK',
            'latitude' => '-6.209665879647783',
            'longitude' => '106.84028326650085',
            'is_center' => true
        ]);

        Location::create([
            'location_name' => 'Bandung',
            'location_code' => 'BDO',
            'latitude' => '-6.923299236741109',
            'longitude' => '107.63392110575708',
            'is_center' => true
        ]);

        Location::create([
            'location_name' => 'Bekasi',
            'location_code' => 'BKS',
            'latitude' => '-6.242215143178279',
            'longitude' => '106.99431641785804',
            'is_center' => false
        ]);

        Location::create([
            'location_name' => 'Denpasar',
            'location_code' => 'DPS',
            'latitude' => '-8.657232503798289',
            'longitude' => '115.21740137347443',
            'is_center' => true
        ]);

        Location::create([
            'location_name' => 'Surabaya',
            'location_code' => 'SUB',
            'latitude' => '-7.26811965118857',
            'longitude' => '112.75284930276916',
            'is_center' => true
        ]);
    }
}
