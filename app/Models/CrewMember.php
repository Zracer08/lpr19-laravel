<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrewMember extends Model
{
    protected $fillable = ['name'];

    public function flights(): BelongsToMany
    {
        return $this->belongsToMany(Flight::class);
    }
}
