<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_apis')) {
            return;
        }

        Schema::create('ai_apis', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->text('purpose');
            $table->string('url', 500);
            $table->string('header_name', 100)->nullable();
            $table->text('header_value')->nullable(); // encrypted
            $table->text('parameters'); // encrypted, may hold fixed keys
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_apis');
    }
};
