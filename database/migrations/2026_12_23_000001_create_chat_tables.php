<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable(); // encrypted
            $table->timestamps();
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);
            // The customer's id on the channel: PSID, IGSID, or WhatsApp user id / phone.
            $table->string('external_id', 191)->collation('utf8mb4_bin');
            $table->string('phone', 32)->nullable();
            $table->string('name')->nullable();
            $table->string('username')->nullable();
            $table->text('note')->nullable();
            $table->string('status', 10)->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('unread_count')->default(0);
            $table->string('preview')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->dateTime('last_inbound_at')->nullable();
            $table->dateTime('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'external_id']);
            $table->index(['channel', 'phone']);
            $table->index(['status', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction', 3); // in | out
            // Channel message ids are case sensitive, so the column must be too.
            $table->string('external_id', 500)->collation('utf8mb4_bin')->nullable()->unique();
            $table->string('type', 20)->default('text');
            $table->text('body')->nullable();
            $table->text('media_ref')->nullable(); // WhatsApp media id or attachment URL
            $table->string('media_path')->nullable();
            $table->string('media_mime')->nullable();
            $table->string('media_name')->nullable();
            $table->string('status', 10)->default('received');
            $table->text('error')->nullable();
            $table->dateTime('sent_at', 3);
            $table->timestamps();

            $table->index(['conversation_id', 'sent_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('settings');
    }
};
