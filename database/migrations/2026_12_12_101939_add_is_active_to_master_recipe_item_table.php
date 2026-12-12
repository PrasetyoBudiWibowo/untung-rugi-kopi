<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_recipe_item', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->index('is_active');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_master_recipe_item
                DROP CONSTRAINT riwayat_master_recipe_item_action_check;

            ALTER TABLE riwayat_master_recipe_item
                ADD CONSTRAINT riwayat_master_recipe_item_action_check
                CHECK (action IN ('created', 'updated', 'activated', 'deactivated', 'deleted'));
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_master_recipe_item
                DROP CONSTRAINT riwayat_master_recipe_item_action_check;

            ALTER TABLE riwayat_master_recipe_item
                ADD CONSTRAINT riwayat_master_recipe_item_action_check
                CHECK (action IN ('created', 'updated', 'deleted'));
        SQL);

        Schema::table('master_recipe_item', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
