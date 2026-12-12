<?php

namespace App\Services;

use App\Models\MasterIngredientModels;
use App\Models\MasterMenuModels;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class MenuCostCalculatorService
{
    /** Ketelitian hitungan antara. Pembulatan hanya dilakukan saat hasil dikeluarkan. */
    private const INTERNAL_SCALE = 10;

    private const MONEY_SCALE = 4;

    private const PERCENT_SCALE = 2;

    public function calculateMenu(MasterMenuModels $menu): array
    {
        $recipeItems = $menu->recipeItems()
            ->where('is_active', true)
            ->with('ingredient')
            ->orderBy('created_at')
            ->orderBy('master_recipe_item_code')
            ->get();

        $items = [];
        $issues = [];
        $total = BigDecimal::zero();

        if ($recipeItems->isEmpty()) {
            $issues[] = 'Resep belum diisi';
        }

        foreach ($recipeItems as $recipeItem) {
            $ingredient = $recipeItem->ingredient;
            $quantity = BigDecimal::of($recipeItem->quantity);
            $result = $this->resolveUnitCost($ingredient);
            $unitCost = $result['cost'];
            $lineCost = null;

            if ($unitCost === null) {
                $issues[] = $ingredient->name . ': ' . $result['reason'];
            } else {
                $lineCost = $quantity->multipliedBy($unitCost);
                $total = $total->plus($lineCost);
            }

            $items[] = [
                'ingredient_code' => $ingredient->ingredient_code,
                'ingredient_name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'quantity' => (string) $quantity,
                'unit_cost' => $this->money($unitCost),
                'line_cost' => $this->money($lineCost),
                'issue' => $result['reason'],
            ];
        }

        $sellingPrice = BigDecimal::of($menu->selling_price);
        $isComplete = $issues === [];

        $profit = null;
        $profitPercent = null;

        if ($isComplete) {
            $profit = $sellingPrice->minus($total);

            if (! $sellingPrice->isZero()) {
                $profitPercent = $profit
                    ->multipliedBy(100)
                    ->dividedBy($sellingPrice, self::PERCENT_SCALE, RoundingMode::HalfUp);
            }
        }

        return [
            'menu_code' => $menu->menu_code,
            'menu_name' => $menu->name,
            'items' => $items,
            'selling_price' => $this->money($sellingPrice),
            'total_cost' => $isComplete ? $this->money($total) : null,
            'profit' => $this->money($profit),
            'profit_percent' => $profitPercent === null ? null : (string) $profitPercent,
            'is_loss' => $profit !== null && $profit->isNegative(),
            'is_complete' => $isComplete,
            'issues' => $issues,
        ];
    }

    /**
     * Biaya per satuan sebuah bahan, dengan ketelitian penuh (10 angka desimal).
     *
     * @return array{cost: ?string, reason: ?string}
     */
    public function unitCostOf(MasterIngredientModels $ingredient): array
    {
        $result = $this->resolveUnitCost($ingredient);

        return [
            'cost' => $result['cost'] === null ? null : (string) $result['cost'],
            'reason' => $result['reason'],
        ];
    }

    /**
     * @return array{cost: ?BigDecimal, reason: ?string}
     */
    private function resolveUnitCost(MasterIngredientModels $ingredient): array
    {
        return $ingredient->isProcessed()
            ? $this->resolveProcessedUnitCost($ingredient)
            : $this->resolveRawUnitCost($ingredient);
    }

    private function resolveRawUnitCost(MasterIngredientModels $ingredient): array
    {
        $purchase = $ingredient->purchases()->active()->latestFirst()->first();

        if ($purchase === null) {
            return ['cost' => null, 'reason' => 'belum ada pembelian'];
        }

        $cost = BigDecimal::of($purchase->total_price)
            ->dividedBy($purchase->quantity, self::INTERNAL_SCALE, RoundingMode::HalfUp);

        return ['cost' => $cost, 'reason' => null];
    }

    private function resolveProcessedUnitCost(MasterIngredientModels $ingredient): array
    {
        $source = $ingredient->sourceIngredient()->first();

        if ($source === null || $source->isProcessed()) {
            return ['cost' => null, 'reason' => 'bahan sumber tidak valid'];
        }

        $batch = $ingredient->processingBatches()->active()->latestFirst()->first();

        if ($batch === null) {
            return ['cost' => null, 'reason' => 'belum ada catatan pengolahan'];
        }

        $sourceCost = $this->resolveRawUnitCost($source);

        if ($sourceCost['cost'] === null) {
            return [
                'cost' => null,
                'reason' => "bahan sumber ({$source->name}) {$sourceCost['reason']}",
            ];
        }

        $cost = $sourceCost['cost']
            ->multipliedBy($batch->input_quantity)
            ->dividedBy($batch->output_quantity, self::INTERNAL_SCALE, RoundingMode::HalfUp);

        return ['cost' => $cost, 'reason' => null];
    }

    private function money(?BigDecimal $value): ?string
    {
        return $value === null
            ? null
            : (string) $value->toScale(self::MONEY_SCALE, RoundingMode::HalfUp);
    }
}
