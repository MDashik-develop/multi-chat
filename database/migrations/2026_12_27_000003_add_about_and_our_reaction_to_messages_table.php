<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('messages', 'about')) {
            Schema::table('messages', function (Blueprint $table) {
                // Which product a picture sent by the AI shows, so "how much is this one?" can be answered.
                $table->text('about')->nullable()->after('transcript');
            });
        }

        if (! Schema::hasColumn('messages', 'our_reaction')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('our_reaction', 32)->nullable()->after('reaction');
            });
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn(['about', 'our_reaction']));
    }
};
