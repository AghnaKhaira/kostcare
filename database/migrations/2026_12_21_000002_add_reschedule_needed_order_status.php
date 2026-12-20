<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'perlu_dijadwalkan_ulang', 'dikonfirmasi', 'dikerjakan', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        DB::table('orders')
            ->where('status', 'perlu_dijadwalkan_ulang')
            ->update(['status' => 'pending']);

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'dikonfirmasi', 'dikerjakan', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending'");
        }
    }
};
