<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use App\Models\RiwayatMasterIngredientModels;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IngredientService
{
    private const TRACKED_FIELDS = [
        'ingredient_code',
        'name',
        'unit',
        'type',
        'source_master_ingredient_code',
    ];

    protected $formTokenService;
    protected $costCalculator;

    public function __construct(
        FormTokenService $formTokenService,
        MenuCostCalculatorService $costCalculator
    ) {
        $this->formTokenService = $formTokenService;
        $this->costCalculator = $costCalculator;
    }

    private function generateIngredientCode(Carbon $now)
    {
        $prefix = MasterIngredientModels::CODE_PREFIX . '-' . $now->format('Ymd') . '-';

        $last = MasterIngredientModels::where('master_ingredient_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('master_ingredient_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->master_ingredient_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateRiwayatIngredientCode(Carbon $now)
    {
        $prefix = 'RWBH-' . $now->format('Ymd') . '-';

        $last = RiwayatMasterIngredientModels::where('riwayat_master_ingredient_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('riwayat_master_ingredient_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->riwayat_master_ingredient_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    public function getAllIngredient(array $filters)
    {
        try {
            $status = in_array($filters['status'] ?? null, ['active', 'inactive', 'all'], true)
                ? $filters['status']
                : 'active';

            $type = in_array($filters['type'] ?? null, ['raw', 'processed'], true)
                ? $filters['type']
                : 'all';

            $search = is_string($filters['q'] ?? null) ? trim($filters['q']) : '';

            $ingredients = MasterIngredientModels::query()
                ->when($status === 'active', fn($query) => $query->where('is_active', true))
                ->when($status === 'inactive', fn($query) => $query->where('is_active', false))
                ->when($type !== 'all', fn($query) => $query->where('type', $type))
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';

                    $query->where(function ($inner) use ($like) {
                        $inner->where('ingredient_code', 'ilike', $like)
                            ->orWhere('name', 'ilike', $like);
                    });
                })
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();

            $costs = [];
            foreach ($ingredients as $ingredient) {
                $costs[$ingredient->master_ingredient_code] = $this->costCalculator->unitCostOf($ingredient);
            }

            return [
                'status'  => true,
                'message' => 'Data bahan berhasil diambil',
                'data'    => [
                    'ingredients' => $ingredients,
                    'costs'       => $costs,
                    'filters'     => ['q' => $search, 'status' => $status, 'type' => $type],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getAllIngredient failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil data bahan',
            ];
        }
    }

    public function getCreateFormData()
    {
        try {
            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'rawIngredients' => $this->selectableRawIngredients(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getCreateFormData failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function getEditFormData(MasterIngredientModels $ingredient)
    {
        try {
            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'ingredient'     => $ingredient,
                    'rawIngredients' => $this->selectableRawIngredients($ingredient->source_master_ingredient_code),
                    'locks'          => $this->lockStatus($ingredient),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getEditFormData failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function getIngredientDetail(MasterIngredientModels $ingredient)
    {
        try {
            $ingredient->load(['sourceIngredient', 'createdBy', 'updatedBy']);

            return [
                'status'  => true,
                'message' => 'Detail bahan berhasil diambil',
                'data'    => [
                    'ingredient' => $ingredient,
                    'unitCost'   => $this->costCalculator->unitCostOf($ingredient),
                    'usage'      => $this->usageSummary($ingredient),
                    'riwayat'    => $ingredient->riwayat()
                        ->orderByDesc('riwayat_master_ingredient_code')
                        ->limit(100)
                        ->get(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getIngredientDetail failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil detail bahan',
            ];
        }
    }

    public function findIngredient(string $code): ?MasterIngredientModels
    {
        return MasterIngredientModels::query()->find($code);
    }

    public function isTokenUsed(string $token): bool
    {
        return $token !== '' && DB::table('sys_form_token')->where('token', $token)->exists();
    }

    public function createIngredient(array $data, string $formToken)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            // Formulir yang sama sudah pernah tersimpan (klik ganda): anggap berhasil.
            if (! $this->formTokenService->consume($formToken, 'ingredient_create', Auth::id())) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Bahan sudah tersimpan.',
                    'data'    => null,
                ];
            }

            $ingredient = MasterIngredientModels::create(array_merge(
                $this->normalizeFields($data),
                [
                    'master_ingredient_code' => $this->generateIngredientCode($now),
                    'is_active'              => true,
                    'created_by_user_id'     => Auth::id(),
                    'created_at'             => $now,
                    'updated_by_user_id'     => Auth::id(),
                    'updated_at'             => $now,
                ]
            ));

            $this->writeRiwayat($ingredient, 'created', null, $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => "Bahan {$ingredient->name} berhasil ditambahkan.",
                'data'    => ['master_ingredient_code' => $ingredient->master_ingredient_code],
            ];
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();

            return [
                'status'  => false,
                'code'    => 422,
                'message' => 'Kode atau nama bahan sudah dipakai.',
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createIngredient failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat menambah bahan',
            ];
        }
    }

    public function updateIngredient(string $code, array $data)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterIngredientModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Bahan tidak ditemukan'];
            }

            $locks = $this->lockStatus($current);
            $fields = $this->normalizeFields($data);
            $errors = [];

            if ($locks['unit_type_locked']) {
                if ($fields['unit'] !== $current->unit) {
                    $errors['unit'] = ['Satuan tidak bisa diubah karena bahan sudah dipakai.'];
                }

                if ($fields['type'] !== $current->type) {
                    $errors['type'] = ['Jenis tidak bisa diubah karena bahan sudah dipakai.'];
                }
            }

            if (
                $locks['source_locked']
                && $fields['source_master_ingredient_code'] !== $current->source_master_ingredient_code
            ) {
                $errors['source_master_ingredient_code'] = ['Bahan sumber tidak bisa diubah karena sudah ada catatan pengolahan.'];
            }

            if ($errors !== []) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Perubahan tidak bisa disimpan',
                    'errors'  => $errors,
                ];
            }

            $before = $current->only(self::TRACKED_FIELDS);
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

            return ['status' => true, 'message' => 'Perubahan bahan disimpan.'];
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();

            return ['status' => false, 'code' => 422, 'message' => 'Kode atau nama bahan sudah dipakai.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateIngredient failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat memperbarui bahan'];
        }
    }

    public function activateIngredient(string $code)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterIngredientModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Bahan tidak ditemukan'];
            }

            if ($current->is_active) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Bahan sudah aktif.'];
            }

            if ($current->isProcessed()) {
                $source = $current->sourceIngredient()->first();

                if ($source === null || ! $source->is_active) {
                    DB::rollBack();

                    $name = $source?->name ?? 'tidak ditemukan';

                    return [
                        'status'  => false,
                        'code'    => 422,
                        'message' => "Bahan sumber ({$name}) masih nonaktif. Aktifkan bahan sumbernya lebih dulu.",
                    ];
                }
            }

            $current->update([
                'is_active'          => true,
                'updated_by_user_id' => Auth::id(),
                'updated_at'         => $now,
            ]);

            $this->writeRiwayat($current, 'activated', [
                'is_active' => ['old' => false, 'new' => true],
            ], $now);

            DB::commit();

            return ['status' => true, 'message' => "Bahan {$current->name} diaktifkan."];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('activateIngredient failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat mengaktifkan bahan'];
        }
    }

    public function deactivateIngredient(string $code)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = MasterIngredientModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Bahan tidak ditemukan'];
            }

            if (! $current->is_active) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Bahan sudah nonaktif.'];
            }

            $menuNames = MasterMenuModels::query()
                ->active()
                ->whereHas('recipeItems', fn($query) => $query
                    ->where('is_active', true)
                    ->where('master_ingredient_code', $current->master_ingredient_code))
                ->orderBy('name')
                ->pluck('name');

            if ($menuNames->isNotEmpty()) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan masih dipakai di resep menu aktif: ' . $this->listNames($menuNames)
                        . '. Nonaktifkan menu itu atau hapus bahan dari resepnya dulu.',
                ];
            }

            $dependentNames = $current->processedIngredients()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name');

            if ($dependentNames->isNotEmpty()) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan ini masih menjadi sumber bahan olahan aktif: ' . $this->listNames($dependentNames)
                        . '. Nonaktifkan bahan olahan itu dulu.',
                ];
            }

            $current->update([
                'is_active'          => false,
                'updated_by_user_id' => Auth::id(),
                'updated_at'         => $now,
            ]);

            $this->writeRiwayat($current, 'deactivated', [
                'is_active' => ['old' => true, 'new' => false],
            ], $now);

            DB::commit();

            return ['status' => true, 'message' => "Bahan {$current->name} dinonaktifkan."];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('deactivateIngredient failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat menonaktifkan bahan'];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Pembantu
    |--------------------------------------------------------------------------
    */

    private function writeRiwayat(MasterIngredientModels $ingredient, string $action, ?array $changes, Carbon $now)
    {
        $user = Auth::user();

        RiwayatMasterIngredientModels::create([
            'riwayat_master_ingredient_code' => $this->generateRiwayatIngredientCode($now),
            'master_ingredient_code'         => $ingredient->master_ingredient_code,
            'action'                         => $action,
            'ingredient_code'                => $ingredient->ingredient_code,
            'name'                           => $ingredient->name,
            'unit'                           => $ingredient->unit,
            'type'                           => $ingredient->type,
            'source_master_ingredient_code'  => $ingredient->source_master_ingredient_code,
            'is_active'                      => $ingredient->is_active,
            'changes'                        => $changes,
            'user_id'                        => $user?->getAuthIdentifier(),
            'user_name'                      => $user?->name,
            'action_at'                      => $now,
        ]);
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

    /**
     * Bahan dianggap "sudah dipakai" kalau pernah punya pembelian (termasuk yang
     * dibatalkan), pengolahan, takaran resep, atau menjadi sumber bahan olahan.
     */
    public function isUsed(MasterIngredientModels $ingredient): bool
    {
        return $ingredient->purchases()->exists()
            || $ingredient->processingBatches()->exists()
            || $ingredient->recipeItems()->exists()
            || $ingredient->processedIngredients()->exists();
    }

    /**
     * @return array{unit_type_locked: bool, source_locked: bool}
     */
    public function lockStatus(MasterIngredientModels $ingredient): array
    {
        return [
            'unit_type_locked' => $this->isUsed($ingredient),
            'source_locked'    => $ingredient->processingBatches()->exists(),
        ];
    }

    public function usageSummary(MasterIngredientModels $ingredient): array
    {
        return [
            'is_used'        => $this->isUsed($ingredient),
            'purchase_count' => $ingredient->purchases()->active()->count(),
            'batch_count'    => $ingredient->processingBatches()->active()->count(),
            'menus'          => MasterMenuModels::query()
                ->whereHas('recipeItems', fn($query) => $query->where('master_ingredient_code', $ingredient->master_ingredient_code))
                ->orderBy('name')
                ->get(['master_menu_code', 'menu_code', 'name', 'is_active']),
            'processed_ingredients' => $ingredient->processedIngredients()
                ->orderBy('name')
                ->get(['master_ingredient_code', 'ingredient_code', 'name', 'is_active']),
        ];
    }

    /**
     * Pilihan bahan sumber: bahan mentah yang aktif, ditambah sumber yang sedang
     * dipakai (kalau sudah nonaktif) supaya tidak hilang dari pilihan saat edit.
     */
    private function selectableRawIngredients(?string $currentSourceCode = null)
    {
        return MasterIngredientModels::query()
            ->where('type', MasterIngredientModels::TYPE_RAW)
            ->where(function ($query) use ($currentSourceCode) {
                $query->where('is_active', true);

                if ($currentSourceCode !== null) {
                    $query->orWhere('master_ingredient_code', $currentSourceCode);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function normalizeFields(array $data): array
    {
        $type = $data['type'];

        return [
            'ingredient_code' => $data['ingredient_code'],
            'name'            => $data['name'],
            'unit'            => $data['unit'],
            'type'            => $type,
            'source_master_ingredient_code' => $type === MasterIngredientModels::TYPE_PROCESSED
                ? ($data['source_master_ingredient_code'] ?? null)
                : null,
        ];
    }

    private function listNames(Collection $names): string
    {
        $shown = $names->take(5)->implode(', ');

        return $names->count() > 5 ? $shown . ', dan lainnya' : $shown;
    }
}
