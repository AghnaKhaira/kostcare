<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
        }

        // Step 2: Update existing data from English to Indonesian
        DB::table('orders')->where('status', 'confirmed')->update(['status' => 'dikonfirmasi']);
        DB::table('orders')->where('status', 'in_progress')->update(['status' => 'dikerjakan']);
        DB::table('orders')->where('status', 'completed')->update(['status' => 'selesai']);
        DB::table('orders')->where('status', 'cancelled')->update(['status' => 'dibatalkan']);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'dikonfirmasi', 'dikerjakan', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending'");
        }

        // Step 2: Revert Indonesian to English
        DB::table('orders')->where('status', 'dikonfirmasi')->update(['status' => 'confirmed']);
        DB::table('orders')->where('status', 'dikerjakan')->update(['status' => 'in_progress']);
        DB::table('orders')->where('status', 'selesai')->update(['status' => 'completed']);
        DB::table('orders')->where('status', 'dibatalkan')->update(['status' => 'cancelled']);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'confirmed', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");
        }
    }
};
