<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cleaner_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('cleaner_assignments', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (! Schema::hasColumn('cleaner_assignments', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cleaner_assignments', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('cleaner_assignments', 'created_at')) {
                $columns[] = 'created_at';
            }

            if (Schema::hasColumn('cleaner_assignments', 'updated_at')) {
                $columns[] = 'updated_at';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
