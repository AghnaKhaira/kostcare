<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('service_price_snapshot')->nullable();
            $table->unsignedTinyInteger('cleaner_percentage_snapshot')->default(60);
            $table->unsignedTinyInteger('company_percentage_snapshot')->default(40);
        });

        Schema::table('cleaner_honorariums', function (Blueprint $table) {
            $table->foreignId('assignment_id')->nullable()->unique()
                ->constrained('cleaner_assignments')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
        });

        Schema::create('cleaner_compensation_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('cleaner_percentage')->default(60);
            $table->unsignedTinyInteger('company_percentage')->default(40);
            $table->string('agreement_version', 40)->default('1.0');
            $table->enum('payment_cycle', ['weekly'])->default('weekly');
            $table->unsignedTinyInteger('payment_day_of_week')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });
        DB::table('cleaner_compensation_settings')->insert([
            'id' => 1,
            'cleaner_percentage' => 60,
            'company_percentage' => 40,
            'agreement_version' => '1.0',
            'payment_cycle' => 'weekly',
            'payment_day_of_week' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::create('cleaner_compensation_setting_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('cleaner_percentage');
            $table->unsignedTinyInteger('company_percentage');
            $table->string('agreement_version', 40);
            $table->enum('payment_cycle', ['weekly']);
            $table->unsignedTinyInteger('payment_day_of_week');
            $table->foreignId('changed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('created_at');
        });
        DB::table('cleaner_compensation_setting_histories')->insert([
            'cleaner_percentage' => 60,
            'company_percentage' => 40,
            'agreement_version' => '1.0',
            'payment_cycle' => 'weekly',
            'payment_day_of_week' => 1,
            'created_at' => now(),
        ]);

        Schema::create('cleaner_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('cleaner_assignments')->restrictOnDelete();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->string('issue_type', 80);
            $table->text('description');
            $table->string('evidence_path')->nullable();
            $table->enum('status', [
                'pending', 'reviewing', 'waiting_customer', 'rescheduled',
                'resolved', 'rejected', 'cancelled',
            ])->default('pending');
            $table->text('admin_response')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['cleaner_id', 'status']);
        });

        Schema::create('cleaner_issue_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaner_issue_id')->constrained('cleaner_issues')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('status', 40);
            $table->text('response')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('cleaner_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->string('agreement_version', 40);
            $table->unsignedTinyInteger('cleaner_percentage');
            $table->unsignedTinyInteger('company_percentage');
            $table->boolean('agreement_accepted');
            $table->longText('agreement_text');
            $table->timestamp('accepted_at');
            $table->timestamps();
            $table->unique(['cleaner_id', 'agreement_version']);
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('unit', 40)->default('unit');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_required')->default(1);
            $table->timestamps();
            $table->unique(['service_id', 'material_id']);
        });

        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('service_equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->constrained('equipments')->restrictOnDelete();
            $table->unsignedInteger('quantity_required')->default(1);
            $table->timestamps();
            $table->unique(['service_id', 'equipment_id']);
        });

        Schema::create('assignment_material_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('cleaner_assignments')->restrictOnDelete();
            $table->foreignId('material_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipments')->restrictOnDelete();
            $table->string('item_name_snapshot');
            $table->string('item_unit_snapshot', 40)->nullable();
            $table->unsignedInteger('quantity_required')->default(1);
            $table->unsignedInteger('quantity_prepared')->default(0);
            $table->enum('status', ['pending', 'prepared', 'missing', 'damaged', 'needs_extra', 'approved', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->text('admin_response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'material_id']);
            $table->unique(['assignment_id', 'equipment_id']);
        });
        Schema::create('assignment_material_usage_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usage_id')->constrained('assignment_material_usages')->restrictOnDelete();
            $table->foreignId('cleaner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('status', 40);
            $table->unsignedInteger('quantity_prepared');
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('cleaner_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaner_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('cleaner_payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->string('account_type', 40);
            $table->string('provider_name', 100);
            $table->string('account_number', 100);
            $table->string('account_holder_name');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['cleaner_id', 'is_primary']);
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->foreignId('payout_account_id')->constrained('cleaner_payout_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->enum('status', ['pending', 'approved', 'processing', 'paid', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['cleaner_id', 'status']);
        });

        Schema::create('withdrawal_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_request_id')->constrained('withdrawal_requests')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('note')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained('cleaner_wallets')->restrictOnDelete();
            $table->foreignId('honorarium_id')->nullable()->unique()->constrained('cleaner_honorariums')->restrictOnDelete();
            $table->foreignId('withdrawal_request_id')->nullable()->unique()->constrained('withdrawal_requests')->restrictOnDelete();
            $table->enum('transaction_type', ['honor_credit', 'withdrawal_debit', 'adjustment_credit', 'adjustment_debit']);
            $table->unsignedBigInteger('amount');
            $table->text('description');
            $table->enum('status', ['pending', 'available', 'completed', 'reversed'])->default('pending');
            $table->timestamp('available_at')->nullable();
            $table->timestamps();
            $table->index(['wallet_id', 'status']);
        });

        foreach (DB::table('cleaner_honorariums')->where('payment_status', 'pending')->orderBy('id')->get() as $honorarium) {
            DB::table('cleaner_wallets')->updateOrInsert(
                ['cleaner_id' => $honorarium->cleaner_id],
                ['created_at' => now(), 'updated_at' => now()]
            );
            $walletId = DB::table('cleaner_wallets')
                ->where('cleaner_id', $honorarium->cleaner_id)
                ->value('id');
            DB::table('wallet_transactions')->insertOrIgnore([
                'wallet_id' => $walletId,
                'honorarium_id' => $honorarium->id,
                'transaction_type' => 'honor_credit',
                'amount' => $honorarium->cleaner_amount,
                'description' => 'Honor menunggu verifikasi Admin untuk pesanan #'.$honorarium->order_id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('withdrawal_request_events');
        Schema::dropIfExists('withdrawal_requests');
        Schema::dropIfExists('cleaner_payout_accounts');
        Schema::dropIfExists('cleaner_wallets');
        Schema::dropIfExists('assignment_material_usage_updates');
        Schema::dropIfExists('assignment_material_usages');
        Schema::dropIfExists('service_equipments');
        Schema::dropIfExists('equipments');
        Schema::dropIfExists('service_materials');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('cleaner_agreements');
        Schema::dropIfExists('cleaner_issue_updates');
        Schema::dropIfExists('cleaner_issues');
        Schema::dropIfExists('cleaner_compensation_setting_histories');
        Schema::dropIfExists('cleaner_compensation_settings');

        Schema::table('cleaner_honorariums', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignment_id');
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn('verified_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'service_price_snapshot',
                'cleaner_percentage_snapshot',
                'company_percentage_snapshot',
            ]);
        });
    }
};
