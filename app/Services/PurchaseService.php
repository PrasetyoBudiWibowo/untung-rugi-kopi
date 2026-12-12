<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\RiwayatTrxPurchaseModels;
use App\Models\TrxPurchaseModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseService
{
    private const TRACKED_FIELDS = ['purchased_at', 'quantity', 'total_price'];

    protected $formTokenService;

    public function __construct(FormTokenService $formTokenService)
    {
        $this->formTokenService = $formTokenService;
    }


    private function generatePurchaseCode(Carbon $now)
    {
        $prefix = TrxPurchaseModels::CODE_PREFIX . '-' . $now->format('Ymd') . '-';

        $last = TrxPurchaseModels::where('trx_purchase_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('trx_purchase_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->trx_purchase_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateRiwayatPurchaseCode(Carbon $now)
    {
        $prefix = 'RWPB-' . $now->format('Ymd') . '-';

        $last = RiwayatTrxPurchaseModels::where('riwayat_trx_purchase_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('riwayat_trx_purchase_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->riwayat_trx_purchase_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }


    public function getAllPurchase(array $filters)
    {
        try {
            $status = in_array($filters['status'] ?? null, ['active', 'cancelled', 'all'], true)
                ? $filters['status']
                : 'active';

            $ingredientCode = is_string($filters['ingredient'] ?? null) ? trim($filters['ingredient']) : '';
            $from = $this->validDate($filters['from'] ?? null);
            $to = $this->validDate($filters['to'] ?? null);

            $purchases = TrxPurchaseModels::query()
                ->with('ingredient')
                ->when($status !== 'all', fn($query) => $query->where('status', $status))
                ->when($ingredientCode !== '', fn($query) => $query->where('master_ingredient_code', $ingredientCode))
                ->when($from !== null, fn($query) => $query->where('purchased_at', '>=', $from))
                ->when($to !== null, fn($query) => $query->where('purchased_at', '<=', $to))
                ->latestFirst()
                ->paginate(15)
                ->withQueryString();

            $unitPrices = [];
            foreach ($purchases as $purchase) {
                $unitPrices[$purchase->trx_purchase_code] = $this->unitPriceOf($purchase);
            }

            $ingredients = MasterIngredientModels::query()
                ->where('type', MasterIngredientModels::TYPE_RAW)
                ->orderBy('name')
                ->get(['master_ingredient_code', 'ingredient_code', 'name', 'unit']);

            return [
                'status'  => true,
                'message' => 'Data pembelian berhasil diambil',
                'data'    => [
                    'purchases'   => $purchases,
                    'unitPrices'  => $unitPrices,
                    'ingredients' => $ingredients,
                    'filters'     => [
                        'status'     => $status,
                        'ingredient' => $ingredientCode,
                        'from'       => $from ?? '',
                        'to'         => $to ?? '',
                    ],
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getAllPurchase failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil data pembelian',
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
                    'rawIngredients' => MasterIngredientModels::query()
                        ->active()
                        ->where('type', MasterIngredientModels::TYPE_RAW)
                        ->orderBy('name')
                        ->get(),
                    'today' => Carbon::now('Asia/Jakarta')->toDateString(),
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

    public function getEditFormData(TrxPurchaseModels $purchase)
    {
        try {
            if ($purchase->status !== TrxPurchaseModels::STATUS_ACTIVE) {
                return [
                    'status'  => false,
                    'message' => 'Pembelian yang sudah dibatalkan tidak bisa diubah.',
                ];
            }

            $purchase->load('ingredient');

            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'purchase' => $purchase,
                    'today'    => Carbon::now('Asia/Jakarta')->toDateString(),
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

    public function getPurchaseDetail(TrxPurchaseModels $purchase)
    {
        try {
            $purchase->load(['ingredient', 'createdBy', 'updatedBy', 'cancelledBy']);

            $latest = TrxPurchaseModels::query()
                ->active()
                ->where('master_ingredient_code', $purchase->master_ingredient_code)
                ->latestFirst()
                ->first();

            $isLatest = $purchase->status === TrxPurchaseModels::STATUS_ACTIVE
                && $latest !== null
                && $latest->trx_purchase_code === $purchase->trx_purchase_code;

            return [
                'status'  => true,
                'message' => 'Detail pembelian berhasil diambil',
                'data'    => [
                    'purchase'   => $purchase,
                    'unitPrice'  => $this->unitPriceOf($purchase),
                    'isLatest'   => $isLatest,
                    'riwayat'    => $purchase->riwayat()
                        ->orderByDesc('riwayat_trx_purchase_code')
                        ->limit(100)
                        ->get(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getPurchaseDetail failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil detail pembelian',
            ];
        }
    }

    public function findPurchase(string $code): ?TrxPurchaseModels
    {
        return TrxPurchaseModels::query()->find($code);
    }

    public function createPurchase(array $data, string $formToken)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            if (! $this->formTokenService->consume($formToken, 'purchase_create', Auth::id())) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Pembelian sudah tersimpan.',
                    'data'    => null,
                ];
            }

            $ingredient = MasterIngredientModels::query()
                ->lockForUpdate()
                ->find($data['master_ingredient_code']);

            if (!$ingredient || ! $ingredient->is_active || $ingredient->type !== MasterIngredientModels::TYPE_RAW) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan harus berupa bahan mentah yang aktif.',
                    'errors'  => ['master_ingredient_code' => ['Bahan harus berupa bahan mentah yang aktif.']],
                ];
            }

            $purchase = TrxPurchaseModels::create(array_merge(
                $this->normalizeFields($data),
                [
                    'trx_purchase_code'      => $this->generatePurchaseCode($now),
                    'master_ingredient_code' => $ingredient->master_ingredient_code,
                    'status'                 => TrxPurchaseModels::STATUS_ACTIVE,
                    'created_by_user_id'     => Auth::id(),
                    'created_at'             => $now,
                    'updated_by_user_id'     => Auth::id(),
                    'updated_at'             => $now,
                ]
            ));
            $purchase->setRelation('ingredient', $ingredient);

            $this->writeRiwayat($purchase, 'created', null, $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => "Pembelian {$ingredient->name} berhasil dicatat.",
                'data'    => ['trx_purchase_code' => $purchase->trx_purchase_code],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createPurchase failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mencatat pembelian',
            ];
        }
    }

    public function updatePurchase(string $code, array $data)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = TrxPurchaseModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Pembelian tidak ditemukan'];
            }

            if ($current->status !== TrxPurchaseModels::STATUS_ACTIVE) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Pembelian yang sudah dibatalkan tidak bisa diubah.',
                ];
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

            return ['status' => true, 'message' => 'Perubahan pembelian disimpan.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updatePurchase failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat memperbarui pembelian'];
        }
    }

    public function cancelPurchase(string $code, string $reason)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = TrxPurchaseModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Pembelian tidak ditemukan'];
            }

            if ($current->status === TrxPurchaseModels::STATUS_CANCELLED) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Pembelian sudah dibatalkan.'];
            }

            $current->update([
                'status'              => TrxPurchaseModels::STATUS_CANCELLED,
                'cancelled_by_user_id' => Auth::id(),
                'cancelled_at'        => $now,
                'cancel_reason'       => $reason,
                'updated_by_user_id'  => Auth::id(),
                'updated_at'          => $now,
            ]);

            $this->writeRiwayat($current, 'cancelled', [
                'status' => ['old' => TrxPurchaseModels::STATUS_ACTIVE, 'new' => TrxPurchaseModels::STATUS_CANCELLED],
            ], $now);

            DB::commit();

            return ['status' => true, 'message' => 'Pembelian dibatalkan dan tidak lagi dihitung dalam modal.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('cancelPurchase failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat membatalkan pembelian'];
        }
    }


    private function writeRiwayat(TrxPurchaseModels $purchase, string $action, ?array $changes, Carbon $now)
    {
        $user = Auth::user();
        $purchase->loadMissing('ingredient');

        RiwayatTrxPurchaseModels::create([
            'riwayat_trx_purchase_code' => $this->generateRiwayatPurchaseCode($now),
            'trx_purchase_code'         => $purchase->trx_purchase_code,
            'action'                    => $action,
            'master_ingredient_code'    => $purchase->master_ingredient_code,
            'ingredient_name'           => $purchase->ingredient->name,
            'ingredient_unit'           => $purchase->ingredient->unit,
            'purchased_at'              => $purchase->purchased_at->format('Y-m-d'),
            'quantity'                  => $purchase->quantity,
            'total_price'               => $purchase->total_price,
            'status'                    => $purchase->status,
            'cancel_reason'             => $purchase->cancel_reason,
            'changes'                   => $changes,
            'user_id'                   => $user?->getAuthIdentifier(),
            'user_name'                 => $user?->name,
            'action_at'                 => $now,
        ]);
    }

    private function trackedValuesOf(TrxPurchaseModels $purchase): array
    {
        return [
            'purchased_at' => $purchase->purchased_at->format('Y-m-d'),
            'quantity'     => (string) BigDecimal::of($purchase->quantity)->toScale(3, RoundingMode::HalfUp),
            'total_price'  => (string) BigDecimal::of($purchase->total_price)->toScale(2, RoundingMode::HalfUp),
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

    private function unitPriceOf(TrxPurchaseModels $purchase): string
    {
        return (string) BigDecimal::of($purchase->total_price)
            ->dividedBy($purchase->quantity, 10, RoundingMode::HalfUp);
    }

    private function normalizeFields(array $data): array
    {
        return [
            'purchased_at' => (string) $data['purchased_at'],
            'quantity'     => (string) BigDecimal::of(str_replace(',', '.', (string) $data['quantity']))
                ->toScale(3, RoundingMode::HalfUp),
            'total_price'  => (string) BigDecimal::of((string) $data['total_price'])
                ->toScale(2, RoundingMode::HalfUp),
        ];
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match)) {
            return null;
        }

        return checkdate((int) $match[2], (int) $match[3], (int) $match[1]) ? $value : null;
    }
}
