<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tariff_rates', function (Blueprint $table) {
            $table->id('tariff_id');
            $table->decimal('min_distance_km', 10, 2)->nullable(); // Nullable untuk tarif flat
            $table->decimal('max_distance_km', 10, 2)->nullable(); // Nullable untuk tarif flat
            $table->decimal('rate_per_km', 10, 2)->nullable(); // Nullable untuk tarif flat
            $table->decimal('base_rate', 10, 2)->nullable(); // Nullable untuk tarif flat
            $table->boolean('is_flat')->default(false); // Menandai apakah tarif flat
            $table->decimal('flat_rate', 10, 2)->nullable(); // Nilai tarif flat
            $table->decimal('radius_km', 10, 2)->nullable(); // Radius untuk tarif flat
            $table->foreignId('center_location_id')->nullable()->constrained('locations', 'location_id')->onDelete('restrict'); // Lokasi pusat untuk tarif flat
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tariff_rates');
    }
};
