<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class TrxPurchaseModels extends BaseCodedModels
{
    public const CODE_PREFIX = 'PB';

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'trx_purchase';

    protected $primaryKey = 'trx_purchase_code';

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
            'purchased_at' => 'date',
            'quantity' => 'decimal:3',
            'total_price' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /** Urutan "terbaru": tanggal pembelian, lalu waktu input, lalu kode. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('purchased_at')
            ->orderByDesc('created_at')
            ->orderByDesc('trx_purchase_code');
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
        return $this->hasMany(RiwayatTrxPurchaseModels::class, 'trx_purchase_code', 'trx_purchase_code')
            ->orderByDesc('action_at');
    }
}