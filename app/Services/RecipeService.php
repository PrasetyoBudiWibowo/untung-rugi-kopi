<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\MasterRecipeItemModels;
use App\Models\RiwayatMasterRecipeItemModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecipeService
{
    protected $formTokenService;

    public function __construct(FormTokenService $formTokenService)
    {
        $this->formTokenService = $formTokenService;
    }


    private function generateRecipeItemCode(Carbon $now)
    {
        $prefix = MasterRecipeItemModels::CODE_PREFIX . '-' . $now->format('Ymd') . '-';

        $last = MasterRecipeItemModels::where('master_recipe_item_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('master_recipe_item_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->master_recipe_item_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateRiwayatRecipeItemCode(Carbon $now)
    {
        $prefix = 'RWRS-' . $now->format('Ymd') . '-';

        $last = RiwayatMasterRecipeItemModels::where('riwayat_master_recipe_item_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('riwayat_master_recipe_item_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->riwayat_master_recipe_item_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }


    public function getCreateFormData(MasterMenuModels $menu)
    {
        try {
            $usedCodes = $menu->recipeItems()->pluck('master_ingredient_code');

            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'menu'        => $menu,
                    'ingredients' => MasterIngredientModels::query()
                        ->active()
                        ->whereNotIn('master_ingredient_code', $usedCodes)
                        ->orderBy('name')
                        ->get(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getCreateFormData recipe failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function getEditFormData(MasterRecipeItemModels $recipeItem)
    {
        try {
            if (! $recipeItem->is_active) {
                return [
                    'status'  => false,
                    'message' => 'Bahan yang sudah dilepas dari resep tidak bisa diubah. Pasang kembali dulu.',
                ];
            }

            $recipeItem->load(['menu', 'ingredient']);

            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => ['recipeItem' => $recipeItem],
            ];
        } catch (\Throwable $e) {
            Log::error('getEditFormData recipe failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function findRecipeItem(string $code): ?MasterRecipeItemModels
    {
        return MasterRecipeItemModels::query()->find($code);
    }

    public function createRecipeItem(string $menuCode, array $data, string $formToken)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            if (! $this->formTokenService->consume($formToken, 'recipe_item_create', Auth::id())) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Bahan resep sudah tersimpan.',
                    'data'    => null,
                ];
            }

            $menu = MasterMenuModels::query()->lockForUpdate()->find($menuCode);

            if (!$menu) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Menu tidak ditemukan'];
            }

            $ingredient = MasterIngredientModels::query()
                ->lockForUpdate()
                ->find($data['master_ingredient_code']);

            if (!$ingredient || ! $ingredient->is_active) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan harus aktif.',
                    'errors'  => ['master_ingredient_code' => ['Bahan harus aktif.']],
                ];
            }

            $existing = MasterRecipeItemModels::query()
                ->where('master_menu_code', $menu->master_menu_code)
                ->where('master_ingredient_code', $ingredient->master_ingredient_code)
                ->first();

            if ($existing) {
                DB::rollBack();

                $message = $existing->is_active
                    ? 'Bahan ini sudah ada di resep. Ubah jumlahnya dari halaman menu.'
                    : 'Bahan ini pernah dipakai di resep lalu dilepas. Pasang kembali dari halaman menu.';

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => $message,
                    'errors'  => ['master_ingredient_code' => [$message]],
                ];
            }

            $recipeItem = MasterRecipeItemModels::create([
                'master_recipe_item_code' => $this->generateRecipeItemCode($now),
                'master_menu_code'        => $menu->master_menu_code,
                'master_ingredient_code'  => $ingredient->master_ingredient_code,
                'quantity'                => $this->normalizeQuantity($data['quantity']),
                'is_active'               => true,
                'created_by_user_id'      => Auth::id(),
                'created_at'              => $now,
                'updated_by_user_id'      => Auth::id(),
                'updated_at'              => $now,
            ]);
            $recipeItem->setRelation('menu', $menu);
            $recipeItem->setRelation('ingredient', $ingredient);

            $this->writeRiwayat($recipeItem, 'created', null, $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => "{$ingredient->name} ditambahkan ke resep {$menu->name}.",
                'data'    => ['master_menu_code' => $menu->master_menu_code],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createRecipeItem failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat menambahkan bahan ke resep',
            ];
        }
    }

    public function updateRecipeItem(string $code, array $data)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterRecipeItemModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Bahan resep tidak ditemukan'];
            }

            if (! $current->is_active) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan yang sudah dilepas dari resep tidak bisa diubah. Pasang kembali dulu.',
                ];
            }

            $newQuantity = $this->normalizeQuantity($data['quantity']);
            $oldQuantity = (string) BigDecimal::of($current->quantity)->toScale(3, RoundingMode::HalfUp);

            if ($oldQuantity === $newQuantity) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Tidak ada perubahan.'];
            }

            $current->update([
                'quantity'           => $newQuantity,
                'updated_by_user_id' => Auth::id(),
                'updated_at'         => $now,
            ]);

            $this->writeRiwayat($current, 'updated', [
                'quantity' => ['old' => $oldQuantity, 'new' => $newQuantity],
            ], $now);

            DB::commit();

            return ['status' => true, 'message' => 'Jumlah bahan di resep disimpan.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateRecipeItem failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat memperbarui resep'];
        }
    }

    public function activateRecipeItem(string $code)
    {
        return $this->changeActive($code, true);
    }

    public function deactivateRecipeItem(string $code)
    {
        return $this->changeActive($code, false);
    }


    private function changeActive(string $code, bool $active)
    {
        $label = $active ? 'activateRecipeItem' : 'deactivateRecipeItem';

        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterRecipeItemModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Bahan resep tidak ditemukan'];
            }

            if ($current->is_active === $active) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => $active ? 'Bahan sudah terpasang di resep.' : 'Bahan sudah dilepas dari resep.',
                ];
            }

            if ($active) {
                $ingredient = MasterIngredientModels::query()->find($current->master_ingredient_code);

                if (!$ingredient || ! $ingredient->is_active) {
                    DB::rollBack();

                    return [
                        'status'  => false,
                        'code'    => 422,
                        'message' => 'Bahan ini sedang nonaktif. Aktifkan bahannya dulu di layar Bahan.',
                    ];
                }
            }

            $current->update([
                'is_active'          => $active,
                'updated_by_user_id' => Auth::id(),
                'updated_at'         => $now,
            ]);

            $this->writeRiwayat($current, $active ? 'activated' : 'deactivated', [
                'is_active' => ['old' => ! $active, 'new' => $active],
            ], $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => $active
                    ? 'Bahan dipasang kembali ke resep.'
                    : 'Bahan dilepas dari resep dan tidak dihitung lagi dalam modal.',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($label . ' failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengubah resep'];
        }
    }

    private function writeRiwayat(MasterRecipeItemModels $recipeItem, string $action, ?array $changes, Carbon $now)
    {
        $user = Auth::user();
        $recipeItem->loadMissing(['menu', 'ingredient']);

        RiwayatMasterRecipeItemModels::create([
            'riwayat_master_recipe_item_code' => $this->generateRiwayatRecipeItemCode($now),
            'master_recipe_item_code'         => $recipeItem->master_recipe_item_code,
            'action'                          => $action,
            'master_menu_code'                => $recipeItem->master_menu_code,
            'menu_name'                       => $recipeItem->menu->name,
            'master_ingredient_code'          => $recipeItem->master_ingredient_code,
            'ingredient_name'                 => $recipeItem->ingredient->name,
            'ingredient_unit'                 => $recipeItem->ingredient->unit,
            'quantity'                        => $recipeItem->quantity,
            'changes'                         => $changes,
            'user_id'                         => $user?->getAuthIdentifier(),
            'user_name'                       => $user?->name,
            'action_at'                       => $now,
        ]);
    }

    private function normalizeQuantity(mixed $value): string
    {
        return (string) BigDecimal::of(str_replace(',', '.', (string) $value))
            ->toScale(3, RoundingMode::HalfUp);
    }
}
