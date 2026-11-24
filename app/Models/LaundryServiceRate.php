<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class LaundryServiceRate extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id', 'laundry_service_id', 'name', 'price', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function service()
    {
        return $this->belongsTo(LaundryService::class, 'laundry_service_id');
    }
}
