<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class TrxProcessingBatchModels extends BaseCodedModels
{
    public const CODE_PREFIX = 'PG';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'trx_processing_batch';

    protected $primaryKey = 'trx_processing_batch_code';

    protected $attributes = [
        'status' => self::STATUS_ACTIVE,
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::deleting(function () {
            throw new LogicException('Transaksi tidak boleh dihapus. Gunakan pembatalan.');
        });
    }

    protected function casts(): array
    {
        return [
            'processed_at' => 'date',
            'input_quantity' => 'decimal:3',
            'output_quantity' => 'decimal:3',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** Urutan "terbaru": tanggal pengolahan, lalu waktu input, lalu kode. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('processed_at')
            ->orderByDesc('created_at')
            ->orderByDesc('trx_processing_batch_code');
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(MasterIngredientModels::class, 'master_ingredient_code', 'master_ingredient_code');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(UserModels::class, 'cancelled_by_user_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatTrxProcessingBatchModels::class, 'trx_processing_batch_code', 'trx_processing_batch_code')
            ->orderByDesc('action_at');
    }
}