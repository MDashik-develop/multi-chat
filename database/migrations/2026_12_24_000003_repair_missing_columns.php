<?php

use Illuminate\Database\Migrations\Migration;

/** Some servers recorded earlier updates as done although a column was missing. Those updates only add what is absent. */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            '2026_12_23_000002_add_orders_and_stats_index',
            '2026_12_23_000003_add_avatar_to_conversations_table',
            '2026_12_24_000001_add_ai_replies',
            '2026_12_24_000002_create_ai_apis_table',
        ] as $update) {
            (require database_path("migrations/{$update}.php"))->up();
        }
    }

    public function down(): void
    {
        // The updates above undo themselves.
    }
};
