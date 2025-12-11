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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id('shipment_id');
            $table->foreignId('origin_location_id')->constrained('locations', 'location_id')->onDelete('restrict');
            $table->foreignId('destination_location_id')->constrained('locations', 'location_id')->onDelete('restrict');
            $table->decimal('distance_km', 10, 2)->nullable();
            $table->decimal('total_cost', 10, 2)->nullable();
            $table->date('shipment_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
