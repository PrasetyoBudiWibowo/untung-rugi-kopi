<?php

namespace App\Models;

class RiwayatMasterIngredientModels extends BaseRiwayatModels
{
    protected $table = 'riwayat_master_ingredient';

    protected $primaryKey = 'riwayat_master_ingredient_code';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'is_active' => 'boolean',
        ]);
    }
}