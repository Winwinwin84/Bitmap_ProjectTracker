<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer project, stored in the ticketing system's database
 * (shared registry — single source of truth for both apps).
 */
class SharedProject extends Model
{
    protected $connection = 'ticketing';

    protected $table = 'projects';

    public $timestamps = false;

    protected $fillable = ['company_id', 'name', 'description'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(SharedCompany::class, 'company_id');
    }
}
