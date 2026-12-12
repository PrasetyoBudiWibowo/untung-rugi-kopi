<?php

namespace App\Services;

use App\Models\MasterMenuModels;
use App\Models\RiwayatMasterMenuModels;
use App\Models\RiwayatMasterRecipeItemModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MenuService
{
    private const TRACKED_FIELDS = ['menu_code', 'name', 'selling_price'];

    protected $formTokenService;
    protected $menuCostCalculatorService;

    public function __construct(
        FormTokenService $formTokenService,
        MenuCostCalculatorService $menuCostCalculatorService
    ) {
        $this->formTokenService = $formTokenService;
        $this->menuCostCalculatorService = $menuCostCalculatorService;
    }


    private function generateMenuCode(Carbon $now)
    {
        $prefix = MasterMenuModels::CODE_PREFIX . '-' . $now->format('Ymd') . '-';

        $last = MasterMenuModels::where('master_menu_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('master_menu_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->master_menu_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateRiwayatMenuCode(Carbon $now)
    {
        $prefix = 'RWMN-' . $now->format('Ymd') . '-';

        $last = RiwayatMasterMenuModels::where('riwayat_master_menu_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('riwayat_master_menu_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->riwayat_master_menu_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }


    public function getAllMenu(array $filters)
    {
        try {
            $status = in_array($filters['status'] ?? null, ['active', 'inactive', 'all'], true)
                ? $filters['status']
                : 'active';

            $keyword = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';

            $menus = MasterMenuModels::query()
                ->withCount(['recipeItems as active_recipe_count' => fn($query) => $query->where('is_active', true)])
                ->when($status === 'active', fn($query) => $query->where('is_active', true))
                ->when($status === 'inactive', fn($query) => $query->where('is_active', false))
                ->when($keyword !== '', function ($query) use ($keyword) {
                    $query->where(function ($inner) use ($keyword) {
                        $inner->where('menu_code', 'ilike', '%' . $keyword . '%')
                            ->orWhere('name', 'ilike', '%' . $keyword . '%');
                    });
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();

            return [
                'status'  => true,
                'message' => 'Data menu berhasil diambil',
                'data'    => [
                    'menus'   => $menus,
                    'filters' => ['q' => $keyword, 'status' => $status],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getAllMenu failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil data menu',
            ];
        }
    }

    public function getMenuDetail(MasterMenuModels $menu)
    {
        try {
            $menu->load(['createdBy', 'updatedBy']);

            $recipeItems = $menu->recipeItems()
                ->with('ingredient')
                ->orderByDesc('is_active')
                ->orderBy('created_at')
                ->orderBy('master_recipe_item_code')
                ->get();

            return [
                'status'  => true,
                'message' => 'Detail menu berhasil diambil',
                'data'    => [
                    'menu'         => $menu,
                    'cost'         => $this->menuCostCalculatorService->calculateMenu($menu),
                    'recipeItems'  => $recipeItems,
                    'riwayat'      => $menu->riwayat()
                        ->orderByDesc('riwayat_master_menu_code')
                        ->limit(100)
                        ->get(),
                    'riwayatResep' => RiwayatMasterRecipeItemModels::query()
                        ->where('master_menu_code', $menu->master_menu_code)
                        ->orderByDesc('action_at')
                        ->orderByDesc('riwayat_master_recipe_item_code')
                        ->limit(100)
                        ->get(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getMenuDetail failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil detail menu',
            ];
        }
    }

    public function findMenu(string $code): ?MasterMenuModels
    {
        return MasterMenuModels::query()->find($code);
    }

    public function isTokenUsed(string $token): bool
    {
        return $token !== '' && DB::table('sys_form_token')->where('token', $token)->exists();
    }

    public function createMenu(array $data, string $formToken)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            if (! $this->formTokenService->consume($formToken, 'menu_create', Auth::id())) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Menu sudah tersimpan.',
                    'data'    => null,
                ];
            }

            $menu = MasterMenuModels::create(array_merge(
                $this->normalizeFields($data),
                [
                    'master_menu_code'   => $this->generateMenuCode($now),
                    'is_active'          => true,
                    'created_by_user_id' => Auth::id(),
                    'created_at'         => $now,
                    'updated_by_user_id' => Auth::id(),
                    'updated_at'         => $now,
                ]
            ));

            $this->writeRiwayat($menu, 'created', null, $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => "Menu {$menu->name} berhasil ditambahkan. Lanjutkan dengan mengisi resepnya.",
                'data'    => ['master_menu_code' => $menu->master_menu_code],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createMenu failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat menambahkan menu',
            ];
        }
    }

    public function updateMenu(string $code, array $data)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterMenuModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Menu tidak ditemukan'];
            }

            $fields = $this->normalizeFields($data);
            $before = $this->trackedValuesOf($current);
            $changes = $this->collectChanges($before, $fields);

            if ($changes === []) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Tidak ada perubahan.'];
            }

            $current->update(array_merge($fields, [
                'updated_by_user_id' => Auth::id(),
                'updated_at'         => $now,
            ]));

            $this->writeRiwayat($current, 'updated', $changes, $now);

            DB::commit();

            return ['status' => true, 'message' => 'Perubahan menu disimpan.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateMenu failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat memperbarui menu'];
        }
    }

    public function activateMenu(string $code)
    {
        return $this->changeActive($code, true);
    }

    public function deactivateMenu(string $code)
    {
        return $this->changeActive($code, false);
    }


    private function changeActive(string $code, bool $active)
    {
        $label = $active ? 'activateMenu' : 'deactivateMenu';

        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterMenuModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Menu tidak ditemukan'];
            }

            if ($current->is_active === $active) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => $active ? 'Menu sudah aktif.' : 'Menu sudah nonaktif.',
                ];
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
                'message' => $active ? 'Menu diaktifkan.' : 'Menu dinonaktifkan. Datanya tetap tersimpan.',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error($label . ' failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengubah status menu'];
        }
    }

    private function writeRiwayat(MasterMenuModels $menu, string $action, ?array $changes, Carbon $now)
    {
        $user = Auth::user();

        RiwayatMasterMenuModels::create([
            'riwayat_master_menu_code' => $this->generateRiwayatMenuCode($now),
            'master_menu_code'         => $menu->master_menu_code,
            'action'                   => $action,
            'menu_code'                => $menu->menu_code,
            'name'                     => $menu->name,
            'selling_price'            => $menu->selling_price,
            'is_active'                => $menu->is_active,
            'changes'                  => $changes,
            'user_id'                  => $user?->getAuthIdentifier(),
            'user_name'                => $user?->name,
            'action_at'                => $now,
        ]);
    }

    private function trackedValuesOf(MasterMenuModels $menu): array
    {
        return [
            'menu_code'     => (string) $menu->menu_code,
            'name'          => (string) $menu->name,
            'selling_price' => (string) BigDecimal::of($menu->selling_price)->toScale(2, RoundingMode::HalfUp),
        ];
    }

    /**
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function collectChanges(array $before, array $after): array
    {
        $changes = [];

        foreach (self::TRACKED_FIELDS as $field) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                $changes[$field] = [
                    'old' => $before[$field] ?? null,
                    'new' => $after[$field] ?? null,
                ];
            }
        }

        return $changes;
    }

    private function normalizeFields(array $data): array
    {
        return [
            'menu_code'     => (string) $data['menu_code'],
            'name'          => (string) $data['name'],
            'selling_price' => (string) BigDecimal::of((string) $data['selling_price'])
                ->toScale(2, RoundingMode::HalfUp),
        ];
    }
}
