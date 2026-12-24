<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('messages', 'transcript')) {
            Schema::table('messages', function (Blueprint $table) {
                // What a voice message says. Empty when it was listened to but not understood.
                $table->text('transcript')->nullable()->after('body');
            });
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('transcript'));
    }
};
