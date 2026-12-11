<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_master_recipe_item', function (Blueprint $table) {
            $table->string('riwayat_master_recipe_item_code', 30);
            $table->string('master_recipe_item_code', 30);
            $table->string('action', 15);
            $table->string('master_menu_code', 30);
            $table->string('menu_name', 100);
            $table->string('master_ingredient_code', 30);
            $table->string('ingredient_name', 100);
            $table->string('ingredient_unit', 10);
            $table->decimal('quantity', 12, 3);
            $table->jsonb('changes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('user_name', 100)->nullable();
            $table->timestamp('action_at', 0);

            $table->primary('riwayat_master_recipe_item_code');
            $table->index(
                ['master_menu_code', 'action_at'],
                'riwayat_master_recipe_item_menu_index'
            );
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_master_recipe_item
                ADD CONSTRAINT riwayat_master_recipe_item_action_check
                CHECK (action IN ('created', 'updated', 'deleted'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_master_recipe_item');
    }
};