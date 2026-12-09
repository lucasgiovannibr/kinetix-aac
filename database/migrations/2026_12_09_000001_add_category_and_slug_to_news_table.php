<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            // updates | events | community | guides (ícone da notícia)
            $table->string('category', 16)->default('updates')->after('type');
            $table->string('slug')->nullable()->unique()->after('title');
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['category', 'slug']);
        });
    }
};
