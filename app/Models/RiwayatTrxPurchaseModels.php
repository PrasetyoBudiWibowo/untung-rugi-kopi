<?php

namespace App\Models;

class RiwayatTrxPurchaseModels extends BaseRiwayatModels
{
    protected $table = 'riwayat_trx_purchase';

    protected $primaryKey = 'riwayat_trx_purchase_code';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'purchased_at' => 'date',
            'quantity' => 'decimal:3',
            'total_price' => 'decimal:2',
        ]);
    }
}