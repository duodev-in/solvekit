<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A 1-5 star rating of SolveKit with an optional comment. No IP address or user agent is stored.
 */
class SiteRating extends Model
{
    protected $fillable = [
        'rating',
        'comment',
        'tool_path',
        'calculators_used',
        'edit_token_hash',
        'commented_at',
    ];

    protected $hidden = ['edit_token_hash'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'calculators_used' => 'integer',
            'commented_at' => 'datetime',
        ];
    }
}
