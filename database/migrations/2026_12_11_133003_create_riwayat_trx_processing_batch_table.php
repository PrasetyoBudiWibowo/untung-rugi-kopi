<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_trx_processing_batch', function (Blueprint $table) {
            $table->string('riwayat_trx_processing_batch_code', 30);
            $table->string('trx_processing_batch_code', 30);
            $table->string('action', 15);
            $table->string('master_ingredient_code', 30);
            $table->string('ingredient_name', 100);
            $table->string('ingredient_unit', 10);
            $table->date('processed_at');
            $table->decimal('input_quantity', 12, 3);
            $table->decimal('output_quantity', 12, 3);
            $table->string('status', 10);
            $table->string('cancel_reason', 255)->nullable();
            $table->jsonb('changes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('user_name', 100)->nullable();
            $table->timestamp('action_at', 0);

            $table->primary('riwayat_trx_processing_batch_code');
            $table->index(
                ['trx_processing_batch_code', 'action_at'],
                'riwayat_trx_processing_batch_lookup_index'
            );
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_trx_processing_batch
                ADD CONSTRAINT riwayat_trx_processing_batch_action_check
                CHECK (action IN ('created', 'updated', 'cancelled'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_trx_processing_batch');
    }
};