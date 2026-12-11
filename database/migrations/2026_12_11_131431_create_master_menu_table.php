<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_menu', function (Blueprint $table) {
            $table->string('master_menu_code', 30);
            $table->string('menu_code', 20)->unique();
            $table->string('name', 100);
            $table->decimal('selling_price', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at', 0);
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('updated_at', 0);

            $table->primary('master_menu_code');
            $table->index('is_active');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE master_menu
                ADD CONSTRAINT master_menu_code_format_check
                CHECK (menu_code ~ '^[A-Z0-9_-]+$');

            ALTER TABLE master_menu
                ADD CONSTRAINT master_menu_selling_price_check
                CHECK (selling_price > 0);

            CREATE UNIQUE INDEX master_menu_name_unique
                ON master_menu (LOWER(name));
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('master_menu');
    }
};