<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trx_processing_batch', function (Blueprint $table) {
            $table->string('trx_processing_batch_code', 30);
            $table->string('master_ingredient_code', 30);
            $table->date('processed_at');
            $table->decimal('input_quantity', 12, 3);
            $table->decimal('output_quantity', 12, 3);
            $table->string('status', 10)->default('active');
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('cancelled_at', 0)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at', 0);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('updated_at', 0);

            $table->primary('trx_processing_batch_code');

            $table->foreign('master_ingredient_code')
                ->references('master_ingredient_code')
                ->on('master_ingredient')
                ->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE trx_processing_batch
                ADD CONSTRAINT trx_processing_batch_input_quantity_check
                CHECK (input_quantity > 0);

            ALTER TABLE trx_processing_batch
                ADD CONSTRAINT trx_processing_batch_output_quantity_check
                CHECK (output_quantity > 0);

            ALTER TABLE trx_processing_batch
                ADD CONSTRAINT trx_processing_batch_status_check
                CHECK (status IN ('active', 'cancelled'));

            ALTER TABLE trx_processing_batch
                ADD CONSTRAINT trx_processing_batch_cancel_consistency_check
                CHECK (
                    (status = 'active'
                        AND cancelled_by_user_id IS NULL
                        AND cancelled_at IS NULL
                        AND cancel_reason IS NULL)
                    OR
                    (status = 'cancelled'
                        AND cancelled_by_user_id IS NOT NULL
                        AND cancelled_at IS NOT NULL
                        AND cancel_reason IS NOT NULL)
                );

            CREATE INDEX trx_processing_batch_latest_active_index
                ON trx_processing_batch (master_ingredient_code, processed_at DESC, created_at DESC)
                WHERE status = 'active';
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('trx_processing_batch');
    }
};