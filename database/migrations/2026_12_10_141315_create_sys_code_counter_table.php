<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sys_code_counter', function (Blueprint $table) {
            $table->string('code_prefix', 10);
            $table->date('code_date');
            $table->unsignedInteger('last_number')->default(0);

            $table->primary(['code_prefix', 'code_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sys_code_counter');
    }
};
