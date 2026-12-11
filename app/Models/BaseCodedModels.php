<?php

namespace App\Models;

use App\Services\RiwayatService;
use App\Services\SystemCodeGeneratorService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use LogicException;

abstract class BaseCodedModels extends Model
{
    public const CODE_PREFIX = '';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Model $model) {
            if (empty($model->getKey())) {
                if ($model::CODE_PREFIX === '') {
                    throw new LogicException(class_basename($model) . ' belum mengisi CODE_PREFIX.');
                }

                $model->setAttribute(
                    $model->getKeyName(),
                    app(SystemCodeGeneratorService::class)->generate($model::CODE_PREFIX)
                );
            }

            $userId = Auth::id();
            $model->created_by_user_id ??= $userId;
            $model->updated_by_user_id ??= $userId;
        });

        static::updating(function (Model $model) {
            $model->updated_by_user_id = Auth::id();
        });

        static::created(fn(Model $model) => app(RiwayatService::class)->recordCreated($model));
        static::updated(fn(Model $model) => app(RiwayatService::class)->recordUpdated($model));
        static::deleted(fn(Model $model) => app(RiwayatService::class)->recordDeleted($model));
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(UserModels::class, 'created_by_user_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(UserModels::class, 'updated_by_user_id');
    }
}