<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['reference', 'amount'];

    public function label(): string
    {
        if (preg_match('/^theory-upvote-([0-9]+)-[0-9]+$/D', $this->reference, $match)) {
            return 'Thumbs-up on theory #'.$match[1];
        }

        return ucfirst(str_replace('-', ' ', $this->reference));
    }
}
