<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaundryPickup extends Model
{
    use BelongsToCompany;
    use BelongsToBranch;
    use SoftDeletes;

    public const KIND_PICKUP = 'pickup';
    public const KIND_DELIVERY = 'delivery';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PICKED = 'picked';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_CONVERTED = 'converted';

    public const KINDS = [
        self::KIND_PICKUP => 'Pickup',
        self::KIND_DELIVERY => 'Delivery',
    ];

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_PICKED => 'Picked up',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_CONVERTED => 'Converted',
    ];

    protected $fillable = [
        'company_id',
        'branch_id',
        'customer_id',
        'user_id',
        'sale_id',
        'pickup_date',
        'kind',
        'status',
        'phone',
        'address',
        'latitude',
        'longitude',
        'service_name',
        'notes',
    ];

    protected $casts = [
        'pickup_date' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? ucfirst((string) $this->kind);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
