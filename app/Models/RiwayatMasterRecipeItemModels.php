<?php

namespace App\Models;

class RiwayatMasterRecipeItemModels extends BaseRiwayatModels
{
    protected $table = 'riwayat_master_recipe_item';

    protected $primaryKey = 'riwayat_master_recipe_item_code';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'quantity' => 'decimal:3',
        ]);
    }
}