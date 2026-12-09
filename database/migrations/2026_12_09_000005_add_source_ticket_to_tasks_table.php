<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Reference to the ticketing system's ticket that spawned this task.
            // IDs only — ticket data itself is never copied into the tracker.
            $table->integer('source_ticket_id')->nullable();
            $table->string('source_ticket_no')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['source_ticket_id', 'source_ticket_no']);
        });
    }
};
