<?php

namespace App\Models;

class RiwayatTrxProcessingBatchModels extends BaseRiwayatModels
{
    protected $table = 'riwayat_trx_processing_batch';

    protected $primaryKey = 'riwayat_trx_processing_batch_code';

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'processed_at' => 'date',
            'input_quantity' => 'decimal:3',
            'output_quantity' => 'decimal:3',
        ]);
    }
}