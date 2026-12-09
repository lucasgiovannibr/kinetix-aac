<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pedidos da loja. Coins e dias de VIP só são creditados quando o Stripe confirma o pagamento (webhook).
        Schema::create('shop_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->index();
            $table->string('product_type', 16); // coins | vip | subscription
            $table->string('product_id', 40);
            $table->string('product_name', 80);
            $table->unsignedInteger('coins')->default(0);
            $table->unsignedInteger('vip_days')->default(0);
            $table->unsignedInteger('amount'); // centavos
            $table->string('currency', 3);
            // pending | paid | failed | expired
            $table->string('status', 12)->default('pending')->index();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_subscription_id')->nullable()->index();
            $table->string('stripe_invoice_id')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('coins_credited_at')->nullable();
            $table->timestamp('vip_credited_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shop_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->index();
            $table->string('product_id', 40);
            $table->string('stripe_subscription_id')->unique();
            $table->string('status', 20)->default('active'); // status do Stripe: active, past_due, canceled...
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('current_period_end')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_subscriptions');
        Schema::dropIfExists('shop_orders');
    }
};
