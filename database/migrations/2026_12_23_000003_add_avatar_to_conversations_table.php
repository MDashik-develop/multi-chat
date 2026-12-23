<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('conversations', 'avatar_path')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->string('avatar_path')->nullable()->after('username');
            });
        }

        if (! Schema::hasColumn('conversations', 'profile_checked_at')) {
            Schema::table('conversations', function (Blueprint $table) {
                $table->dateTime('profile_checked_at')->nullable()->after('avatar_path');
            });
        }
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['avatar_path', 'profile_checked_at']);
        });
    }
};
