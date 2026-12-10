<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Avisos no topo do site (manutenção, evento, problema), com início e fim agendados. */
    public function up(): void
    {
        Schema::create('site_notices', function (Blueprint $table) {
            $table->id();
            $table->string('message', 300);
            // info | warning | danger | success
            $table->string('type', 12)->default('info');
            $table->string('link_url', 255)->nullable();
            $table->string('link_label', 40)->nullable();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->nullable()->index();
            $table->boolean('dismissible')->default(true);
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_notices');
    }
};
