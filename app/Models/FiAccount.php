<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FiAccount extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'normal_balance',
    ];

    public function journalLines(): HasMany
    {
        return $this->hasMany(FiJournalLine::class, 'account_id');
    }
}
