<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_recipe_item', function (Blueprint $table) {
            $table->string('master_recipe_item_code', 30);
            $table->string('master_menu_code', 30);
            $table->string('master_ingredient_code', 30);
            $table->decimal('quantity', 12, 3);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at', 0);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('updated_at', 0);

            $table->primary('master_recipe_item_code');

            $table->foreign('master_menu_code')
                ->references('master_menu_code')
                ->on('master_menu')
                ->restrictOnDelete();

            $table->foreign('master_ingredient_code')
                ->references('master_ingredient_code')
                ->on('master_ingredient')
                ->restrictOnDelete();

            $table->unique(
                ['master_menu_code', 'master_ingredient_code'],
                'master_recipe_item_menu_ingredient_unique'
            );
            $table->index('master_ingredient_code');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE master_recipe_item
                ADD CONSTRAINT master_recipe_item_quantity_check
                CHECK (quantity > 0);
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('master_recipe_item');
    }
};