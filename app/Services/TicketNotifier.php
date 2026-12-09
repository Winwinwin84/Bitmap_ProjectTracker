<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\DB;

class TicketNotifier
{
    /**
     * Drop an internal work-log note on the source ticket when a linked
     * task is completed. Additive-only write — ticketing still owns all
     * ticket state; support decides what the customer is told.
     */
    public static function taskCompleted(Task $task): void
    {
        if (! $task->source_ticket_id) {
            return;
        }

        try {
            DB::connection('ticketing')->table('work_logs')->insert([
                'ticket_id' => $task->source_ticket_id,
                'author_id' => null,
                'action' => 'Tracker Task',
                'work_done' => "Tracker task \"{$task->title}\" was marked Completed in the project tracker — please verify with the client.",
                'internal_note' => '',
                'visibility' => 'internal',
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Never let ticketing hiccups break task saving.
            report($e);
        }
    }
}
