<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('ai_apis', 'method')) {
            Schema::table('ai_apis', function (Blueprint $table) {
                $table->string('method', 6)->default('GET')->after('purpose');
            });
        }

        if (! Schema::hasColumn('ai_apis', 'signing_secret')) {
            Schema::table('ai_apis', function (Blueprint $table) {
                $table->text('signing_secret')->nullable()->after('header_value'); // encrypted
            });
        }
    }

    public function down(): void
    {
        Schema::table('ai_apis', fn (Blueprint $table) => $table->dropColumn(['method', 'signing_secret']));
    }
};
