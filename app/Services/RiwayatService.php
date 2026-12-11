<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\RiwayatMasterIngredientModels;
use App\Models\RiwayatMasterMenuModels;
use App\Models\RiwayatMasterRecipeItemModels;
use App\Models\RiwayatTrxProcessingBatchModels;
use App\Models\RiwayatTrxPurchaseModels;
use App\Models\TrxProcessingBatchModels;
use App\Models\TrxPurchaseModels;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class RiwayatService
{
    /** Kolom yang tidak dianggap sebagai "perubahan" bisnis. */
    private const IGNORED_FIELDS = [
        'created_at',
        'updated_at',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    public function __construct(
        private readonly SystemCodeGeneratorService $codeGenerator
    ) {}

    public function recordCreated(Model $model): void
    {
        $this->write($model, 'created', null);
    }

    public function recordUpdated(Model $model): void
    {
        $changes = $this->collectChanges($model);

        if ($changes === []) {
            return;
        }

        $this->write($model, $this->resolveUpdateAction($model, array_keys($changes)), $changes);
    }

    public function recordDeleted(Model $model): void
    {
        $this->write($model, 'deleted', null);
    }

    private function write(Model $model, string $action, ?array $changes): void
    {
        $definition = $this->definitionFor($model);
        $riwayatClass = $definition['riwayat'];
        $riwayatKeyName = (new $riwayatClass())->getKeyName();
        $user = Auth::user();

        $riwayatClass::create(array_merge(
            [
                $riwayatKeyName => $this->codeGenerator->generate($definition['prefix']),
                $model->getKeyName() => $model->getKey(),
                'action' => $action,
            ],
            $definition['snapshot'],
            [
                'changes' => $changes,
                'user_id' => $user?->getAuthIdentifier(),
                'user_name' => $user?->name,
                'action_at' => now(),
            ]
        ));
    }

    private function collectChanges(Model $model): array
    {
        $changes = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            $changes[$field] = [
                'old' => $this->normalize($model, $field, $model->getOriginal($field)),
                'new' => $this->normalize($model, $field, $model->getAttribute($field)),
            ];
        }

        return $changes;
    }

    private function resolveUpdateAction(Model $model, array $changedFields): string
    {
        if ($changedFields === ['is_active']) {
            return $model->is_active ? 'activated' : 'deactivated';
        }

        if (in_array('status', $changedFields, true) && $model->status === 'cancelled') {
            return 'cancelled';
        }

        return 'updated';
    }

    private function definitionFor(Model $model): array
    {
        return match (true) {
            $model instanceof MasterIngredientModels => [
                'riwayat' => RiwayatMasterIngredientModels::class,
                'prefix' => 'RWBH',
                'snapshot' => $this->pick($model, [
                    'ingredient_code',
                    'name',
                    'unit',
                    'type',
                    'source_master_ingredient_code',
                    'is_active',
                ]),
            ],

            $model instanceof MasterMenuModels => [
                'riwayat' => RiwayatMasterMenuModels::class,
                'prefix' => 'RWMN',
                'snapshot' => $this->pick($model, [
                    'menu_code',
                    'name',
                    'selling_price',
                    'is_active',
                ]),
            ],

            $model instanceof MasterRecipeItemModels => [
                'riwayat' => RiwayatMasterRecipeItemModels::class,
                'prefix' => 'RWRS',
                'snapshot' => array_merge(
                    $this->pick($model, ['master_menu_code', 'master_ingredient_code', 'quantity']),
                    [
                        'menu_name' => $model->menu->name,
                        'ingredient_name' => $model->ingredient->name,
                        'ingredient_unit' => $model->ingredient->unit,
                    ]
                ),
            ],

            $model instanceof TrxPurchaseModels => [
                'riwayat' => RiwayatTrxPurchaseModels::class,
                'prefix' => 'RWPB',
                'snapshot' => array_merge(
                    $this->pick($model, [
                        'master_ingredient_code',
                        'purchased_at',
                        'quantity',
                        'total_price',
                        'status',
                        'cancel_reason',
                    ]),
                    [
                        'ingredient_name' => $model->ingredient->name,
                        'ingredient_unit' => $model->ingredient->unit,
                    ]
                ),
            ],

            $model instanceof TrxProcessingBatchModels => [
                'riwayat' => RiwayatTrxProcessingBatchModels::class,
                'prefix' => 'RWPG',
                'snapshot' => array_merge(
                    $this->pick($model, [
                        'master_ingredient_code',
                        'processed_at',
                        'input_quantity',
                        'output_quantity',
                        'status',
                        'cancel_reason',
                    ]),
                    [
                        'ingredient_name' => $model->ingredient->name,
                        'ingredient_unit' => $model->ingredient->unit,
                    ]
                ),
            ],

            default => throw new InvalidArgumentException(
                'Model ' . $model::class . ' belum terdaftar di RiwayatService.'
            ),
        };
    }

    private function pick(Model $model, array $fields): array
    {
        $result = [];

        foreach ($fields as $field) {
            $result[$field] = $this->normalize($model, $field, $model->getAttribute($field));
        }

        return $result;
    }

    private function normalize(Model $model, string $field, mixed $value): mixed
    {
        if ($value instanceof CarbonInterface) {
            $cast = (string) ($model->getCasts()[$field] ?? '');

            return str_starts_with($cast, 'datetime')
                ? $value->format('Y-m-d H:i:s')
                : $value->format('Y-m-d');
        }

        return $value;
    }
}