<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class MasterRecipeItemModels extends BaseCodedModels
{
    public const CODE_PREFIX = 'RS';

    protected $table = 'master_recipe_item';

    protected $primaryKey = 'master_recipe_item_code';

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MasterMenuModels::class, 'master_menu_code', 'master_menu_code');
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(MasterIngredientModels::class, 'master_ingredient_code', 'master_ingredient_code');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatMasterRecipeItemModels::class, 'master_recipe_item_code', 'master_recipe_item_code')
            ->orderByDesc('action_at');
    }
}
