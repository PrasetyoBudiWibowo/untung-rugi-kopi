<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\RiwayatTrxProcessingBatchModels;
use App\Models\TrxProcessingBatchModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessingService
{
    private const TRACKED_FIELDS = ['processed_at', 'input_quantity', 'output_quantity'];

    protected $formTokenService;
    protected $menuCostCalculatorService;

    public function __construct(
        FormTokenService $formTokenService,
        MenuCostCalculatorService $menuCostCalculatorService
    ) {
        $this->formTokenService = $formTokenService;
        $this->menuCostCalculatorService = $menuCostCalculatorService;
    }


    private function generateProcessingCode(Carbon $now)
    {
        $prefix = TrxProcessingBatchModels::CODE_PREFIX . '-' . $now->format('Ymd') . '-';

        $last = TrxProcessingBatchModels::where('trx_processing_batch_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('trx_processing_batch_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->trx_processing_batch_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }

    private function generateRiwayatProcessingCode(Carbon $now)
    {
        $prefix = 'RWPG-' . $now->format('Ymd') . '-';

        $last = RiwayatTrxProcessingBatchModels::where('riwayat_trx_processing_batch_code', 'LIKE', $prefix . '%')
            ->lockForUpdate()
            ->orderBy('riwayat_trx_processing_batch_code', 'DESC')
            ->first();

        if (!$last) {
            return $prefix . '0001';
        }

        $lastNumber = substr($last->riwayat_trx_processing_batch_code, -4);
        $newNumber = str_pad(intval($lastNumber) + 1, 4, '0', STR_PAD_LEFT);

        return $prefix . $newNumber;
    }


    public function getAllProcessing(array $filters)
    {
        try {
            $status = in_array($filters['status'] ?? null, ['active', 'cancelled', 'all'], true)
                ? $filters['status']
                : 'active';

            $ingredientCode = is_string($filters['ingredient'] ?? null) ? trim($filters['ingredient']) : '';
            $from = $this->validDate($filters['from'] ?? null);
            $to = $this->validDate($filters['to'] ?? null);

            $processings = TrxProcessingBatchModels::query()
                ->with('ingredient.sourceIngredient')
                ->when($status !== 'all', fn($query) => $query->where('status', $status))
                ->when($ingredientCode !== '', fn($query) => $query->where('master_ingredient_code', $ingredientCode))
                ->when($from !== null, fn($query) => $query->where('processed_at', '>=', $from))
                ->when($to !== null, fn($query) => $query->where('processed_at', '<=', $to))
                ->latestFirst()
                ->paginate(15)
                ->withQueryString();

            $ingredients = MasterIngredientModels::query()
                ->where('type', MasterIngredientModels::TYPE_PROCESSED)
                ->orderBy('name')
                ->get(['master_ingredient_code', 'ingredient_code', 'name', 'unit']);

            return [
                'status'  => true,
                'message' => 'Data pengolahan berhasil diambil',
                'data'    => [
                    'processings' => $processings,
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
            Log::error('getAllProcessing failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil data pengolahan',
            ];
        }
    }

    public function getCreateFormData()
    {
        try {
            $processedIngredients = MasterIngredientModels::query()
                ->active()
                ->where('type', MasterIngredientModels::TYPE_PROCESSED)
                ->whereHas('sourceIngredient', fn($query) => $query->where('is_active', true))
                ->with('sourceIngredient')
                ->orderBy('name')
                ->get();

            $sourceCosts = [];
            foreach ($processedIngredients as $ingredient) {
                $sourceCosts[$ingredient->master_ingredient_code] =
                    $this->menuCostCalculatorService->unitCostOf($ingredient->sourceIngredient)['cost'];
            }

            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'processedIngredients' => $processedIngredients,
                    'sourceCosts'          => $sourceCosts,
                    'today'                => Carbon::now('Asia/Jakarta')->toDateString(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getCreateFormData processing failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function getEditFormData(TrxProcessingBatchModels $processing)
    {
        try {
            if ($processing->status !== TrxProcessingBatchModels::STATUS_ACTIVE) {
                return [
                    'status'  => false,
                    'message' => 'Pengolahan yang sudah dibatalkan tidak bisa diubah.',
                ];
            }

            $processing->load('ingredient.sourceIngredient');

            $source = $processing->ingredient->sourceIngredient;

            return [
                'status'  => true,
                'message' => 'Data formulir berhasil diambil',
                'data'    => [
                    'processing' => $processing,
                    'sourceCost' => $source
                        ? $this->menuCostCalculatorService->unitCostOf($source)['cost']
                        : null,
                    'today'      => Carbon::now('Asia/Jakarta')->toDateString(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getEditFormData processing failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menyiapkan formulir',
            ];
        }
    }

    public function getProcessingDetail(TrxProcessingBatchModels $processing)
    {
        try {
            $processing->load(['ingredient.sourceIngredient', 'createdBy', 'updatedBy', 'cancelledBy']);

            $latest = TrxProcessingBatchModels::query()
                ->active()
                ->where('master_ingredient_code', $processing->master_ingredient_code)
                ->latestFirst()
                ->first();

            $isLatest = $processing->status === TrxProcessingBatchModels::STATUS_ACTIVE
                && $latest !== null
                && $latest->trx_processing_batch_code === $processing->trx_processing_batch_code;

            return [
                'status'  => true,
                'message' => 'Detail pengolahan berhasil diambil',
                'data'    => [
                    'processing' => $processing,
                    'cost'       => $this->costOf($processing),
                    'isLatest'   => $isLatest,
                    'riwayat'    => $processing->riwayat()
                        ->orderByDesc('riwayat_trx_processing_batch_code')
                        ->limit(100)
                        ->get(),
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getProcessingDetail failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat mengambil detail pengolahan',
            ];
        }
    }

    public function findProcessing(string $code): ?TrxProcessingBatchModels
    {
        return TrxProcessingBatchModels::query()->find($code);
    }

    public function createProcessing(array $data, string $formToken)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            if (! $this->formTokenService->consume($formToken, 'processing_create', Auth::id())) {
                DB::rollBack();

                return [
                    'status'  => true,
                    'message' => 'Pengolahan sudah tersimpan.',
                    'data'    => null,
                ];
            }

            $ingredient = MasterIngredientModels::query()
                ->lockForUpdate()
                ->find($data['master_ingredient_code']);

            if (!$ingredient || ! $ingredient->is_active || $ingredient->type !== MasterIngredientModels::TYPE_PROCESSED) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan harus berupa bahan olahan yang aktif.',
                    'errors'  => ['master_ingredient_code' => ['Bahan harus berupa bahan olahan yang aktif.']],
                ];
            }

            $source = $ingredient->sourceIngredient()->first();

            if (!$source || ! $source->is_active) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Bahan sumber dari bahan olahan ini belum ada atau tidak aktif.',
                    'errors'  => ['master_ingredient_code' => ['Bahan sumber dari bahan olahan ini belum ada atau tidak aktif.']],
                ];
            }

            $processing = TrxProcessingBatchModels::create(array_merge(
                $this->normalizeFields($data),
                [
                    'trx_processing_batch_code' => $this->generateProcessingCode($now),
                    'master_ingredient_code'    => $ingredient->master_ingredient_code,
                    'status'                    => TrxProcessingBatchModels::STATUS_ACTIVE,
                    'created_by_user_id'        => Auth::id(),
                    'created_at'                => $now,
                    'updated_by_user_id'        => Auth::id(),
                    'updated_at'                => $now,
                ]
            ));
            $processing->setRelation('ingredient', $ingredient);

            $this->writeRiwayat($processing, 'created', null, $now);

            DB::commit();

            return [
                'status'  => true,
                'message' => "Pengolahan {$ingredient->name} berhasil dicatat.",
                'data'    => ['trx_processing_batch_code' => $processing->trx_processing_batch_code],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('createProcessing failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'code'    => 500,
                'message' => 'Terjadi kesalahan saat mencatat pengolahan',
            ];
        }
    }

    public function updateProcessing(string $code, array $data)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = TrxProcessingBatchModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Pengolahan tidak ditemukan'];
            }

            if ($current->status !== TrxProcessingBatchModels::STATUS_ACTIVE) {
                DB::rollBack();

                return [
                    'status'  => false,
                    'code'    => 422,
                    'message' => 'Pengolahan yang sudah dibatalkan tidak bisa diubah.',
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

            return ['status' => true, 'message' => 'Perubahan pengolahan disimpan.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('updateProcessing failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat memperbarui pengolahan'];
        }
    }

    public function cancelProcessing(string $code, string $reason)
    {
        try {
            DB::beginTransaction();

            $now = Carbon::now('Asia/Jakarta');

            $current = TrxProcessingBatchModels::query()->lockForUpdate()->find($code);

            if (!$current) {
                DB::rollBack();

                return ['status' => false, 'code' => 404, 'message' => 'Pengolahan tidak ditemukan'];
            }

            if ($current->status === TrxProcessingBatchModels::STATUS_CANCELLED) {
                DB::rollBack();

                return ['status' => true, 'message' => 'Pengolahan sudah dibatalkan.'];
            }

            $current->update([
                'status'               => TrxProcessingBatchModels::STATUS_CANCELLED,
                'cancelled_by_user_id' => Auth::id(),
                'cancelled_at'         => $now,
                'cancel_reason'        => $reason,
                'updated_by_user_id'   => Auth::id(),
                'updated_at'           => $now,
            ]);

            $this->writeRiwayat($current, 'cancelled', [
                'status' => ['old' => TrxProcessingBatchModels::STATUS_ACTIVE, 'new' => TrxProcessingBatchModels::STATUS_CANCELLED],
            ], $now);

            DB::commit();

            return ['status' => true, 'message' => 'Pengolahan dibatalkan dan tidak lagi dihitung dalam modal.'];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('cancelProcessing failed: ' . $e->getMessage());

            return ['status' => false, 'code' => 500, 'message' => 'Terjadi kesalahan saat membatalkan pengolahan'];
        }
    }


    private function writeRiwayat(TrxProcessingBatchModels $processing, string $action, ?array $changes, Carbon $now)
    {
        $user = Auth::user();
        $processing->loadMissing('ingredient');

        RiwayatTrxProcessingBatchModels::create([
            'riwayat_trx_processing_batch_code' => $this->generateRiwayatProcessingCode($now),
            'trx_processing_batch_code'         => $processing->trx_processing_batch_code,
            'action'                            => $action,
            'master_ingredient_code'            => $processing->master_ingredient_code,
            'ingredient_name'                   => $processing->ingredient->name,
            'ingredient_unit'                   => $processing->ingredient->unit,
            'processed_at'                      => $processing->processed_at->format('Y-m-d'),
            'input_quantity'                    => $processing->input_quantity,
            'output_quantity'                   => $processing->output_quantity,
            'status'                            => $processing->status,
            'cancel_reason'                     => $processing->cancel_reason,
            'changes'                           => $changes,
            'user_id'                           => $user?->getAuthIdentifier(),
            'user_name'                         => $user?->name,
            'action_at'                         => $now,
        ]);
    }

    private function trackedValuesOf(TrxProcessingBatchModels $processing): array
    {
        return [
            'processed_at'    => $processing->processed_at->format('Y-m-d'),
            'input_quantity'  => (string) BigDecimal::of($processing->input_quantity)->toScale(3, RoundingMode::HalfUp),
            'output_quantity' => (string) BigDecimal::of($processing->output_quantity)->toScale(3, RoundingMode::HalfUp),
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

    /**
     * Modal satu catatan pengolahan, memakai harga terbaru bahan sumber.
     *
     * @return array{source_cost: ?string, total_cost: ?string, unit_cost: ?string, reason: ?string}
     */
    private function costOf(TrxProcessingBatchModels $processing): array
    {
        $source = $processing->ingredient->sourceIngredient;

        if (!$source) {
            return ['source_cost' => null, 'total_cost' => null, 'unit_cost' => null, 'reason' => 'Bahan sumber belum diatur.'];
        }

        $sourceCost = $this->menuCostCalculatorService->unitCostOf($source);

        if ($sourceCost['cost'] === null) {
            return [
                'source_cost' => null,
                'total_cost'  => null,
                'unit_cost'   => null,
                'reason'      => "Bahan sumber ({$source->name}) {$sourceCost['reason']}.",
            ];
        }

        $total = BigDecimal::of($sourceCost['cost'])->multipliedBy($processing->input_quantity);
        $unit = $total->dividedBy($processing->output_quantity, 10, RoundingMode::HalfUp);

        return [
            'source_cost' => $sourceCost['cost'],
            'total_cost'  => (string) $total->toScale(4, RoundingMode::HalfUp),
            'unit_cost'   => (string) $unit,
            'reason'      => null,
        ];
    }

    private function normalizeFields(array $data): array
    {
        return [
            'processed_at'    => (string) $data['processed_at'],
            'input_quantity'  => (string) BigDecimal::of(str_replace(',', '.', (string) $data['input_quantity']))
                ->toScale(3, RoundingMode::HalfUp),
            'output_quantity' => (string) BigDecimal::of(str_replace(',', '.', (string) $data['output_quantity']))
                ->toScale(3, RoundingMode::HalfUp),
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
