<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\LaundryCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaundryService extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    public const METHOD_KG = 'per_kg';
    public const METHOD_ITEM = 'per_item';
    public const METHOD_FIXED = 'fixed';

    protected $fillable = [
        'company_id', 'section', 'name', 'description', 'pricing_method', 'price',
        'min_billable_weight', 'is_independent', 'is_optional', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'min_billable_weight' => 'decimal:3',
        'is_independent' => 'boolean',
        'is_optional' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function rates()
    {
        return $this->hasMany(LaundryServiceRate::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeRates()
    {
        return $this->rates()->where('is_active', true);
    }

    public function sectionLabel(): string
    {
        return LaundryCatalog::sectionLabel((string) $this->section);
    }

    public function methodLabel(): string
    {
        return LaundryCatalog::methodLabel((string) $this->pricing_method);
    }
}
