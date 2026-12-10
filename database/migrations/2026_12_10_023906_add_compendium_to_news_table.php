<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            // Categoria no Compendium do client (MAJOR UPDATES, PLAYER GUIDE...); null = não aparece lá.
            $table->string('compendium', 20)->nullable()->after('category');
            // Grupo do Compendium: a notícia aparece dentro de outra (um nível só).
            $table->foreignId('compendium_parent_id')->nullable()->after('compendium')->constrained('news')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropConstrainedForeignId('compendium_parent_id');
            $table->dropColumn('compendium');
        });
    }
};
