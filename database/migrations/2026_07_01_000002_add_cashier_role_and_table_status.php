<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cafe_tables', function (Blueprint $table): void {
            $table->string('status', 20)->default('AVAILABLE')->after('is_active');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('pengguna','dapur','admin','kasir') NOT NULL DEFAULT 'pengguna'");
        }
    }
    public function down(): void
    {
        Schema::table('cafe_tables', fn (Blueprint $table) => $table->dropColumn('status'));
    }
};
