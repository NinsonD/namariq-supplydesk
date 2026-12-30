<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->string('name', 20)->primary();
            $table->unsignedBigInteger('value');
        });

        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->nullable()->unique();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('created_by')->constrained('users');
            $table->uuid('submission_key');
            $table->unique(['branch_id', 'submission_key']);
            $table->json('branch_snapshot')->nullable();
            $table->string('requested_by', 120);
            $table->string('priority', 12);
            $table->string('status', 25)->index();
            $table->text('remarks')->nullable();
            $table->text('approval_remarks')->nullable();
            $table->timestamp('submitted_at')->nullable()->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'status', 'submitted_at']);
        });

        Schema::create('request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained();
            $table->foreignId('category_id')->nullable()->constrained();
            $table->string('material_name', 160);
            $table->string('unit', 60);
            $table->unsignedInteger('requested_quantity');
            $table->unsignedInteger('approved_quantity')->nullable();
            $table->unsignedInteger('closed_quantity')->default(0);
            $table->text('approval_remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('request_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 40);
            $table->string('previous_status', 25)->nullable();
            $table->string('new_status', 25);
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained();
            $table->string('reference', 40)->unique();
            $table->date('dispatch_date');
            $table->string('prepared_by', 120);
            $table->foreignId('dispatched_by')->constrained('users');
            $table->string('delivery_method', 80);
            $table->string('driver_name', 120)->nullable();
            $table->string('vehicle_number', 80)->nullable();
            $table->string('tracking_reference', 120)->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('dispatch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_id')->constrained();
            $table->foreignId('request_item_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('approved_quantity');
            $table->unsignedInteger('previously_dispatched_quantity');
            $table->unsignedInteger('remaining_quantity');
            $table->timestamps();
            $table->unique(['dispatch_id', 'request_item_id']);
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispatch_id')->unique()->constrained();
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('received_by', 120);
            $table->date('receipt_date');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained();
            $table->foreignId('dispatch_item_id')->unique()->constrained();
            $table->unsignedInteger('received_quantity');
            $table->unsignedInteger('damaged_quantity');
            $table->unsignedInteger('missing_quantity');
            $table->timestamps();
        });

        Schema::create('delivery_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained();
            $table->foreignId('receipt_item_id')->unique()->constrained();
            $table->string('status', 12)->index();
            $table->string('resolution', 12)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->text('resolution_remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['delivery_issues', 'receipt_items', 'receipts', 'dispatch_items', 'dispatches', 'request_logs', 'request_items', 'requests', 'reference_sequences'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
