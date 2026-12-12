<?php

namespace App\Services;

use App\Models\MasterMenuModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\Log;

class SummaryService
{
    private const PRICE_ROUNDING_STEP = 500;

    private const STATE_ORDER = ['loss' => 0, 'incomplete' => 1, 'profit' => 2];

    protected $menuCostCalculatorService;

    public function __construct(MenuCostCalculatorService $menuCostCalculatorService)
    {
        $this->menuCostCalculatorService = $menuCostCalculatorService;
    }


    public function getSummary(array $filters)
    {
        try {
            $status = in_array($filters['status'] ?? null, ['all', 'loss', 'incomplete', 'profit'], true)
                ? $filters['status']
                : 'all';

            $target = $this->validTarget($filters['target'] ?? null);

            $allRows = MasterMenuModels::query()
                ->active()
                ->orderBy('name')
                ->get()
                ->map(fn($menu) => $this->buildRow($menu, $target))
                ->sort(fn($a, $b) => $this->compareRows($a, $b))
                ->values();

            $counts = [
                'all'        => $allRows->count(),
                'loss'       => $allRows->where('state', 'loss')->count(),
                'incomplete' => $allRows->where('state', 'incomplete')->count(),
                'profit'     => $allRows->where('state', 'profit')->count(),
            ];

            $rows = $status === 'all'
                ? $allRows
                : $allRows->where('state', $status)->values();

            return [
                'status'  => true,
                'message' => 'Ringkasan berhasil diambil',
                'data'    => [
                    'rows'    => $rows,
                    'counts'  => $counts,
                    'filters' => [
                        'status' => $status,
                        'target' => $target === null ? '' : str_replace('.', ',', $target),
                    ],
                    'target'  => $target,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error('getSummary failed: ' . $e->getMessage());

            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan saat menghitung ringkasan untung rugi',
            ];
        }
    }


    private function buildRow(MasterMenuModels $menu, ?string $target): array
    {
        $cost = $this->menuCostCalculatorService->calculateMenu($menu);

        $state = ! $cost['is_complete']
            ? 'incomplete'
            : ($cost['is_loss'] ? 'loss' : 'profit');

        return [
            'menu'            => $menu,
            'cost'            => $cost,
            'state'           => $state,
            'suggested_price' => $this->suggestedPrice($cost, $target),
        ];
    }

    private function compareRows(array $a, array $b): int
    {
        $order = self::STATE_ORDER[$a['state']] <=> self::STATE_ORDER[$b['state']];

        if ($order !== 0) {
            return $order;
        }

        if ($a['state'] === 'loss') {
            $byProfit = BigDecimal::of($a['cost']['profit'])->compareTo($b['cost']['profit']);

            if ($byProfit !== 0) {
                return $byProfit;
            }
        }

        if ($a['state'] === 'profit') {
            $byPercent = BigDecimal::of($a['cost']['profit_percent'] ?? '0')
                ->compareTo($b['cost']['profit_percent'] ?? '0');

            if ($byPercent !== 0) {
                return $byPercent;
            }
        }

        return strcmp($a['menu']->name, $b['menu']->name);
    }

    private function suggestedPrice(array $cost, ?string $target): ?string
    {
        if ($target === null || ! $cost['is_complete'] || $cost['total_cost'] === null) {
            return null;
        }

        $divisor = BigDecimal::one()->minus(
            BigDecimal::of($target)->dividedBy(100, 10, RoundingMode::HalfUp)
        );

        $raw = BigDecimal::of($cost['total_cost'])->dividedBy($divisor, 10, RoundingMode::HalfUp);

        return (string) $raw
            ->dividedBy(self::PRICE_ROUNDING_STEP, 0, RoundingMode::Up)
            ->multipliedBy(self::PRICE_ROUNDING_STEP);
    }

    private function validTarget(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = str_replace(',', '.', trim($value));

        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $value)) {
            return null;
        }

        $number = (float) $value;

        if ($number <= 0 || $number >= 100) {
            return null;
        }

        return $value;
    }
}
