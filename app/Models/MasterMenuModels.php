<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterMenuModels extends BaseCodedModels
{
    public const CODE_PREFIX = 'MN';

    protected $table = 'master_menu';

    protected $primaryKey = 'master_menu_code';

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(MasterRecipeItemModels::class, 'master_menu_code', 'master_menu_code');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatMasterMenuModels::class, 'master_menu_code', 'master_menu_code')
            ->orderByDesc('action_at');
    }
}