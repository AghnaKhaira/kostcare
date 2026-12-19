<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add points column to users table
        Schema::table('users', function (Blueprint $table) {
            $table->integer('points')->default(0)->after('password');
        });

        // Add user_id column to orders table (nullable for guest orders)
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->onDelete('set null');
            $table->boolean('points_awarded')->default(false)->after('notes');
            $table->boolean('is_free')->default(false)->after('points_awarded');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'points_awarded', 'is_free']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
