<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TariffRates extends Model
{
    protected $primaryKey = 'tariff_id';

    public function centerLocation()
    {
        return $this->belongsTo(Location::class,'center_location_id');
    }
}
