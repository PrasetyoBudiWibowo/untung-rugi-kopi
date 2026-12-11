<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_master_menu', function (Blueprint $table) {
            $table->string('riwayat_master_menu_code', 30);
            $table->string('master_menu_code', 30);
            $table->string('action', 15);
            $table->string('menu_code', 20);
            $table->string('name', 100);
            $table->decimal('selling_price', 14, 2);
            $table->boolean('is_active');
            $table->jsonb('changes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('user_name', 100)->nullable();
            $table->timestamp('action_at', 0);

            $table->primary('riwayat_master_menu_code');
            $table->index(
                ['master_menu_code', 'action_at'],
                'riwayat_master_menu_lookup_index'
            );
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE riwayat_master_menu
                ADD CONSTRAINT riwayat_master_menu_action_check
                CHECK (action IN ('created', 'updated', 'activated', 'deactivated', 'deleted'));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_master_menu');
    }
};