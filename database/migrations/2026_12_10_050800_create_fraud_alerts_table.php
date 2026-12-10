<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antifraude: alertas gerados pelas regras (ot:detect-fraud e o aviso de contestação do Stripe). `fingerprint` evita
 * repetir o mesmo alerta; a equipe marca cada um como resolvido ou falso positivo. Nos pedidos, guarda o
 * payment_intent do Stripe (para achar o pedido de uma contestação) e quando o pagamento foi contestado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fraud_alerts', function (Blueprint $t) {
            $t->id();
            $t->string('rule', 30)->index();
            $t->string('fingerprint', 150)->unique();
            $t->unsignedInteger('account_id')->nullable()->index();
            $t->string('severity', 10);
            $t->string('title', 255);
            $t->json('details')->nullable();
            $t->string('status', 10)->default('open')->index();
            $t->string('note', 255)->nullable();
            $t->unsignedInteger('handled_by')->nullable();
            $t->timestamp('handled_at')->nullable();
            $t->timestamps();
        });

        Schema::table('shop_orders', function (Blueprint $t) {
            $t->string('stripe_payment_intent_id', 255)->nullable()->index();
            $t->timestamp('disputed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shop_orders', function (Blueprint $t) {
            $t->dropColumn(['stripe_payment_intent_id', 'disputed_at']);
        });
        Schema::dropIfExists('fraud_alerts');
    }
};
