<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_master_ingredient', function (Blueprint $table) {
            $table->string('riwayat_master_ingredient_code', 30)->primary();
            $table->string('master_ingredient_code', 30);
            $table->string('action', 15);
            $table->string('ingredient_code', 20);
            $table->string('name', 100);
            $table->string('unit', 10);
            $table->string('type', 10);
            $table->string('source_master_ingredient_code', 30)->nullable();
            $table->boolean('is_active');
            $table->jsonb('changes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('user_name', 100)->nullable();
            $table->timestamp('action_at');

            $table->index(
                ['master_ingredient_code', 'action_at'],
                'riwayat_master_ingredient_lookup_index'
            );
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_master_ingredient
                ADD CONSTRAINT riwayat_master_ingredient_action_check
                CHECK (action IN ('created', 'updated', 'activated', 'deactivated', 'deleted'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_master_ingredient');
    }
};