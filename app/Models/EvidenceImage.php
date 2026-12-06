<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvidenceImage extends Model
{
    public const SECTIONS = ['theories', 'chapters', 'mysteries'];

    public const MAX_PER_ENTRY = 3;

    public const FILE_RULES = 'bail|required|file|max:2048|image|mimes:jpg,jpeg,png,webp|dimensions:max_width=4096,max_height=4096';

    protected $fillable = ['path'];
}
