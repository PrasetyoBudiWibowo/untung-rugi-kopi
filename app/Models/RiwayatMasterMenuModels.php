<?php

namespace App\Models;

class RiwayatMasterMenuModels extends BaseRiwayatModels
{
    protected $table = 'riwayat_master_menu';

    protected $primaryKey = 'riwayat_master_menu_code';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'selling_price' => 'decimal:2',
            'is_active' => 'boolean',
        ]);
    }
}