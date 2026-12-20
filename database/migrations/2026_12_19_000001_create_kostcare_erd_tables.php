<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cleaners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->enum('payment_method', ['transfer', 'cash']);
            $table->enum('payment_status', ['pending', 'paid', 'failed'])->default('pending');
            $table->decimal('amount', 10, 2);
            $table->dateTime('payment_date')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('proof_image')->nullable();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->text('description')->nullable();
            $table->integer('price');
            $table->string('image')->nullable();
            $table->integer('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('cleaner_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('admins')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->string('status');
            $table->text('notes')->nullable();
        });

        Schema::create('task_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('cleaner_assignments')->restrictOnDelete();
            $table->string('status');
            $table->timestamp('changed_at');
            $table->text('notes')->nullable();
        });

        Schema::create('task_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('cleaner_assignments')->restrictOnDelete();
            $table->string('photo_type');
            $table->string('file_path');
            $table->timestamp('uploaded_at');
        });

        Schema::create('cleaner_honorariums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('cleaner_id')->constrained()->restrictOnDelete();
            $table->integer('service_price');
            $table->unsignedTinyInteger('cleaner_percentage');
            $table->integer('cleaner_amount');
            $table->integer('company_amount');
            $table->enum('payment_status', ['pending', 'paid'])->default('pending');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleaner_honorariums');
        Schema::dropIfExists('task_photos');
        Schema::dropIfExists('task_status_history');
        Schema::dropIfExists('cleaner_assignments');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('cleaners');
    }
};
