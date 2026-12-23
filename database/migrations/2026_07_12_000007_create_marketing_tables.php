<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Commission Ledger (owned by the Marketing package)
        if (!Schema::hasTable('marketing_commission_ledger')) {
        Schema::create('marketing_commission_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('marketing_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('customer_user_id')->constrained('users')->restrictOnDelete();
            // Kolom order bersifat generik (ULID nullable) agar package bisa dipakai
            // tanpa commerce ter-install. Host app mengisi sesuai domain masing-masing
            // (mis. commerce_orders untuk KiosKit, bookings untuk HomeDevSystem).
            $table->ulid('order_id')->nullable();
            $table->ulid('order_item_id')->nullable();
            // Breakdown komisi: gross - cost - discount = gross_profit; commission = gross_profit * rate.
            $table->decimal('rate', 5, 2);
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('cost_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('gross_profit', 15, 2)->default(0);
            $table->decimal('commission_amount', 15, 2);
            $table->string('status', 50)->default('on_hold');
            $table->timestamp('recognized_at')->nullable();
            $table->timestamp('hold_release_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['marketing_user_id', 'status']);
            $table->index(['order_id', 'status']);
        });
        }

        // The following tables are owned by the host application (KiosKit),
        // which already implements attribution, promos and promo usages.
        // Only create them when absent (idempotent for monolith setups).
        if (!Schema::hasTable('marketing_attribution_logs')) {
            Schema::create('marketing_attribution_logs', function (Blueprint $table) {
                $table->id();
            $table->foreignUlid('customer_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('from_marketing_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('to_marketing_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('source', 50)->nullable();
            $table->ulid('performed_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('promos')) {
            Schema::create('promos', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('type', 50);
                $table->decimal('discount_value', 15, 2);
                $table->decimal('minimum_order', 15, 2)->default(0);
                $table->decimal('maximum_discount', 15, 2)->nullable();
                $table->integer('usage_limit')->nullable();
                $table->integer('usage_limit_per_user')->nullable();
                $table->timestamp('start_date')->nullable();
                $table->timestamp('end_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('applies_to', 50)->nullable();
                $table->json('applicable_ids')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('promo_usages')) {
            Schema::create('promo_usages', function (Blueprint $table) {
                $table->id();
            $table->foreignId('promo_id')->constrained('promos')->restrictOnDelete();
            $table->ulid('order_id')->nullable();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
                $table->decimal('discount_amount', 15, 2);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('promo_usages')) {
            Schema::dropIfExists('promo_usages');
        }
        if (Schema::hasTable('promos')) {
            Schema::dropIfExists('promos');
        }
        if (Schema::hasTable('marketing_attribution_logs')) {
            Schema::dropIfExists('marketing_attribution_logs');
        }
        Schema::dropIfExists('marketing_commission_ledger');
    }
};
