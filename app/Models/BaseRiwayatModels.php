<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

abstract class BaseRiwayatModels extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::updating(fn() => throw new LogicException('Riwayat tidak boleh diubah.'));
        static::deleting(fn() => throw new LogicException('Riwayat tidak boleh dihapus.'));
    }

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'action_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserModels::class, 'user_id');
    }
}