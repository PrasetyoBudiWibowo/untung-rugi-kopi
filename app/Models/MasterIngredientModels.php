<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterIngredientModels extends BaseCodedModels
{
    public const CODE_PREFIX = 'BH';

    public const TYPE_RAW = 'raw';
    public const TYPE_PROCESSED = 'processed';

    public const UNITS = ['gram', 'ml', 'pcs'];

    protected $table = 'master_ingredient';

    protected $primaryKey = 'master_ingredient_code';

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isProcessed(): bool
    {
        return $this->type === self::TYPE_PROCESSED;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function sourceIngredient(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_master_ingredient_code', 'master_ingredient_code');
    }

    public function processedIngredients(): HasMany
    {
        return $this->hasMany(self::class, 'source_master_ingredient_code', 'master_ingredient_code');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(TrxPurchaseModels::class, 'master_ingredient_code', 'master_ingredient_code');
    }

    public function processingBatches(): HasMany
    {
        return $this->hasMany(TrxProcessingBatchModels::class, 'master_ingredient_code', 'master_ingredient_code');
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(MasterRecipeItemModels::class, 'master_ingredient_code', 'master_ingredient_code');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatMasterIngredientModels::class, 'master_ingredient_code', 'master_ingredient_code')
            ->orderByDesc('action_at');
    }
}