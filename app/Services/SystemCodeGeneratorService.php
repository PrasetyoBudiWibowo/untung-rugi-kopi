<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SystemCodeGeneratorService
{

    public function generate(string $prefix): string
    {
        if (! preg_match('/^[A-Z]{2,6}$/', $prefix)) {
            throw new InvalidArgumentException("Awalan kode tidak valid: {$prefix}");
        }

        $now = now();

        $row = DB::selectOne(
            'INSERT INTO sys_code_counter (code_prefix, code_date, last_number)
                VALUES (?, ?, 1)
                ON CONFLICT (code_prefix, code_date)
                DO UPDATE SET last_number = sys_code_counter.last_number + 1
                RETURNING last_number',
            [$prefix, $now->toDateString()]
        );

        return sprintf('%s-%s-%04d', $prefix, $now->format('Ymd'), $row->last_number);
    }
}