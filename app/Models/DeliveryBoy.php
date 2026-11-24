<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryBoy extends Model
{
    use BelongsToCompany;
    use BelongsToBranch;
    use SoftDeletes;

    public const VEHICLES = ['Bike', 'Scooter', 'Car', 'Van', 'Cycle'];

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'mobile',
        'vehicle',
        'aadhar',
        'password',
        'photo_path',
        'address',
    ];

    protected $hidden = [
        'password',
    ];

    public function initial(): string
    {
        $name = trim((string) $this->name);

        return $name === '' ? '?' : mb_strtoupper(mb_substr($name, 0, 1));
    }
}
