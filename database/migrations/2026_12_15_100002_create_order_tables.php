<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 30)->nullable()->index();
            $t->string('email')->nullable()->index();
            $t->boolean('is_generic')->default(false);          // "Pelanggan umum" walk-in
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('cashier_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('shift_no')->nullable();     // 1 / 2
            $t->timestamp('opened_at');
            $t->unsignedBigInteger('opening_cash')->default(0);
            $t->timestamp('closed_at')->nullable();
            $t->unsignedBigInteger('expected_cash')->nullable();
            $t->unsignedBigInteger('closing_cash')->nullable();
            $t->bigInteger('difference')->nullable();
            $t->string('status')->default('open')->index();      // open | closed
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_no')->unique();
            $t->string('tracking_token', 64)->unique();
            $t->string('pickup_code', 10)->unique();
            $t->string('source')->index();                       // website | walk_in | whatsapp
            $t->string('status')->index();
            $t->string('payment_status')->default('unpaid')->index();
            $t->string('payment_term')->default('now');          // now | on_pickup
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('customer_name');
            $t->string('customer_phone', 30)->nullable();
            $t->string('customer_email')->nullable();
            $t->timestamp('arrival_at')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('estimated_total')->default(0);
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('addons_total')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->unsignedBigInteger('paid_total')->default(0);
            $t->unsignedBigInteger('refunded_total')->default(0);
            $t->timestamp('received_at')->nullable();
            $t->timestamp('weighed_at')->nullable();
            $t->timestamp('invoice_approved_at')->nullable();
            $t->timestamp('deadline_at')->nullable();
            $t->timestamp('ready_at')->nullable();
            $t->timestamp('picked_up_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancel_reason')->nullable();
            $t->string('cancelled_by_type')->nullable();         // customer | admin | system
            $t->timestamp('no_show_at')->nullable();
            $t->timestamp('reminder_sent_at')->nullable();
            $t->string('picked_up_by_name')->nullable();
            $t->text('pickup_note')->nullable();
            $t->string('idempotency_key', 64)->nullable()->unique();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('arrival_at');
            $t->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_variant_id')->nullable()->constrained()->nullOnDelete();
            // snapshot
            $t->string('category_name');
            $t->string('service_name');
            $t->string('speed_code');
            $t->string('speed_name');
            $t->string('speed_kind');                            // calendar | same_day
            $t->unsignedInteger('duration_hours');
            $t->enum('price_unit', ['kg', 'pcs']);
            $t->unsignedBigInteger('unit_price');
            $t->decimal('min_qty', 8, 2)->nullable();
            $t->decimal('rounding_step', 5, 2)->default(0);
            $t->decimal('estimated_qty', 10, 2)->default(0);
            $t->decimal('actual_qty', 10, 2)->nullable();
            $t->decimal('billed_qty', 10, 2)->nullable();
            $t->unsignedBigInteger('line_total')->default(0);    // harga layanan
            $t->unsignedBigInteger('addons_total')->default(0);
            $t->string('status')->default('pending')->index();   // pending | in_production | ready | done | cancelled
            $t->timestamp('deadline_at')->nullable();
            $t->timestamp('ready_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('order_item_addons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('addon_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('unit');                                  // order | kg | pcs
            $t->unsignedBigInteger('unit_price');
            $t->decimal('qty', 10, 2)->default(1);
            $t->unsignedBigInteger('total')->default(0);
            $t->timestamps();
        });

        Schema::create('order_item_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $t->string('code');
            $t->string('name');
            $t->unsignedInteger('sort_order')->default(0);
            $t->string('status')->default('pending');           // pending | in_progress | done
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $t->string('from_status')->nullable();
            $t->string('to_status');
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('invoice_no')->unique();
            $t->string('status')->default('issued');             // issued | approved | void
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('addons_total')->default(0);
            $t->unsignedBigInteger('total')->default(0);
            $t->json('snapshot')->nullable();
            $t->timestamp('issued_at');
            $t->timestamp('approved_at')->nullable();
            $t->string('approval_method')->nullable();           // customer_online | counter
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $t->string('method');                                // cash | transfer | midtrans
            $t->string('status')->index();                       // pending | paid | failed | expired | duplicate
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('tendered')->nullable();      // tunai diterima
            $t->string('reference')->nullable();
            $t->string('midtrans_order_id')->nullable()->unique();
            $t->string('snap_token')->nullable();
            $t->string('payment_type')->nullable();
            $t->boolean('is_sandbox')->default(false);
            $t->json('raw_notification')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->text('note')->nullable();
            $t->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('amount');
            $t->text('reason');
            $t->string('status')->index();                       // requested | approved | rejected | completed
            $t->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->text('decision_note')->nullable();
            $t->string('method')->nullable();                    // cash | transfer | midtrans_sandbox
            $t->string('reference')->nullable();
            $t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('completed_at')->nullable();
            $t->boolean('is_sandbox')->default(false);
            $t->foreignId('cashier_shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('cash_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cashier_shift_id')->constrained('cashier_shifts')->cascadeOnDelete();
            $t->string('type');                                  // sale | in | out | refund
            $t->unsignedBigInteger('amount');
            $t->string('description')->nullable();
            $t->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('refund_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->string('ticket_no')->unique();
            $t->string('type')->default('complaint');            // complaint | cancellation_request
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->string('email')->nullable();
            $t->string('subject');
            $t->text('message');
            $t->string('status')->default('open')->index();      // open | in_review | resolved | rejected
            $t->text('resolution')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action')->index();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description')->nullable();
            $t->json('properties')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('email_logs', function (Blueprint $t) {
            $t->id();
            $t->string('to');
            $t->string('subject')->nullable();
            $t->string('kind')->nullable();
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status');                                // sent | failed
            $t->text('error')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['email_logs', 'activity_logs', 'complaints', 'cash_movements', 'refunds', 'payments', 'invoices', 'order_status_histories', 'order_item_steps', 'order_item_addons', 'order_items', 'orders', 'cashier_shifts', 'customers'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
