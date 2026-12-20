<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['customer', 'cleaner'])->default('customer')->after('password');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->renameColumn('customer_name', 'mahasiswa_name');
            $table->renameColumn('customer_phone', 'mahasiswa_phone');
            $table->renameColumn('customer_address', 'mahasiswa_address');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('service_id')
                ->references('id')
                ->on('services')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['service_id']);
            $table->renameColumn('mahasiswa_name', 'customer_name');
            $table->renameColumn('mahasiswa_phone', 'customer_phone');
            $table->renameColumn('mahasiswa_address', 'customer_address');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('service_id')
                ->references('id')
                ->on('services')
                ->cascadeOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
