<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer company, stored in the ticketing system's database
 * (shared registry — single source of truth for both apps).
 */
class SharedCompany extends Model
{
    protected $connection = 'ticketing';

    protected $table = 'companies';

    public $timestamps = false;

    protected $fillable = ['name'];

    public function projects(): HasMany
    {
        return $this->hasMany(SharedProject::class, 'company_id');
    }
}
