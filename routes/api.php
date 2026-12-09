<?php

use App\Http\Controllers\TicketTaskController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['status' => 'ok']));

// Server-to-server: ticketing raises a delivery task from a support ticket.
Route::post('/tickets/create-task', [TicketTaskController::class, 'store']);

// Server-to-server: ticketing checks whether a task already exists for a ticket.
Route::get('/tickets/task-status', [TicketTaskController::class, 'show']);
