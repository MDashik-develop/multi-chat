<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_apis', 'fields')) {
            Schema::table('ai_apis', function (Blueprint $table) {
                $table->text('fields')->nullable()->after('parameters');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ai_apis', fn (Blueprint $table) => $table->dropColumn('fields'));
    }
};
