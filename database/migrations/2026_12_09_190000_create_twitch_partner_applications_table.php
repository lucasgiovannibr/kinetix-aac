<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Inscrições de streamers no programa de parceiros. Uma por conta; a equipe decide com `php artisan ot:twitch-partner`.
        Schema::create('twitch_partner_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->unique();
            $table->string('channel', 50);
            $table->string('status', 12)->default('pending'); // pending | approved | rejected
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('twitch_partner_applications');
    }
};
