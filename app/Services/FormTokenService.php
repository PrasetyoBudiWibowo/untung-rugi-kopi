<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormTokenService
{
    public function issue(): string
    {
        return Str::random(40);
    }

    public function consume(string $token, string $formName, ?int $userId): bool
    {
        $inserted = DB::table('sys_form_token')->insertOrIgnore([
            'token' => $token,
            'form_name' => $formName,
            'user_id' => $userId,
            'created_at' => now(),
        ]);

        return $inserted === 1;
    }
}