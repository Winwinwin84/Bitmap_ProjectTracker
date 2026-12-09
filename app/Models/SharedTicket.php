<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A support ticket, stored in the ticketing system's database.
 * Read-only from the tracker's side — ticketing owns ticket state.
 */
class SharedTicket extends Model
{
    protected $connection = 'ticketing';

    protected $table = 'tickets';

    public $timestamps = false;

    protected $casts = [
        'issued_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
