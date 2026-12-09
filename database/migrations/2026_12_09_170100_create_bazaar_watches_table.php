<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leilões que a conta marcou para acompanhar no site.
        Schema::create('bazaar_watches', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id');
            $table->unsignedInteger('auction_id');
            $table->timestamps();
            $table->unique(['account_id', 'auction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bazaar_watches');
    }
};
