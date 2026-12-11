<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_ingredient', function (Blueprint $table) {
            $table->string('master_ingredient_code', 30);
            $table->string('ingredient_code', 20)->unique();
            $table->string('name', 100);
            $table->string('unit', 10);
            $table->string('type', 10);
            $table->string('source_master_ingredient_code', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at', 0);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('updated_at', 0);

            $table->primary('master_ingredient_code');
            $table->foreign('source_master_ingredient_code')
                ->references('master_ingredient_code')
                ->on('master_ingredient')
                ->restrictOnDelete();

            $table->index(['type', 'is_active']);
            $table->index('source_master_ingredient_code');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE master_ingredient
                ADD CONSTRAINT master_ingredient_code_format_check
                CHECK (ingredient_code ~ '^[A-Z0-9_-]+$');

            ALTER TABLE master_ingredient
                ADD CONSTRAINT master_ingredient_unit_check
                CHECK (unit IN ('gram', 'ml', 'pcs'));

            ALTER TABLE master_ingredient
                ADD CONSTRAINT master_ingredient_type_check
                CHECK (type IN ('raw', 'processed'));

            ALTER TABLE master_ingredient
                ADD CONSTRAINT master_ingredient_source_check
                CHECK (
                    (type = 'raw' AND source_master_ingredient_code IS NULL)
                    OR
                    (type = 'processed'
                        AND source_master_ingredient_code IS NOT NULL
                        AND source_master_ingredient_code <> master_ingredient_code)
                );

            CREATE UNIQUE INDEX master_ingredient_name_unique
                ON master_ingredient (LOWER(name));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('master_ingredient');
    }
};