<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('messages', 'reply_to')) {
            Schema::table('messages', function (Blueprint $table) {
                // The channel's id of the message this one answers, or "story".
                $table->string('reply_to', 500)->collation('utf8mb4_bin')->nullable()->after('external_id');
            });
        }

        if (! Schema::hasColumn('messages', 'reaction')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->string('reaction', 32)->nullable()->after('transcript');
            });
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn(['reply_to', 'reaction']));
    }
};
