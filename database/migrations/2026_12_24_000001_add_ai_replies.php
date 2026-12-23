<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checked one by one: MySQL cannot undo a half-finished update, so running it again must work.
        if (! Schema::hasTable('ai_instructions')) {
            Schema::create('ai_instructions', function (Blueprint $table) {
                $table->id();
                $table->string('title', 100);
                $table->text('body');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('conversations', 'ai_status')) {
            Schema::table('conversations', function (Blueprint $table) {
                // Null: the AI may answer. "paused": staff took over. "handoff": the AI asked for a person.
                $table->string('ai_status', 10)->nullable()->after('status');
            });
        }

        if (! Schema::hasColumn('messages', 'is_ai')) {
            Schema::table('messages', function (Blueprint $table) {
                $table->boolean('is_ai')->default(false)->after('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('messages', fn (Blueprint $table) => $table->dropColumn('is_ai'));
        Schema::table('conversations', fn (Blueprint $table) => $table->dropColumn('ai_status'));
        Schema::dropIfExists('ai_instructions');
    }
};
