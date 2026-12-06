<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Entry extends Model
{
    public const SECTIONS = [
        'theories' => ['▤', 'Theory Hub'],
        'predictions' => ['◉', 'Prediction Exchange'],
        'mysteries' => ['◇', 'Poneglyph Archives'],
        'chapters' => ['▧', 'Chapter Discussions'],
        'crews' => ['⚑', 'Pirate Crews'],
    ];

    public const MEMBER_ENTRY_TYPES = [
        'theories' => 'theory',
        'predictions' => 'prediction',
        'mysteries' => 'mystery',
        'chapters' => 'chapter discussion',
    ];

    protected $fillable = ['section', 'author_id', 'title', 'category', 'summary', 'body', 'status', 'is_public', 'spoiler_chapter', 'spoiler_episode', 'published_at'];

    protected $casts = ['published_at' => 'datetime', 'is_public' => 'boolean'];

    public function scopeVisible(Builder $query, array $prefs): void
    {
        $query->where('is_public', true)->where('published_at', '<=', now())
            ->where(fn ($q) => $q->where('section', '!=', 'predictions')
                ->orWhereHas('market', fn ($m) => $m->where('state', '!=', 'draft')));
        if ($prefs['warnings'] ?? true) {
            $anime = ($prefs['reader'] ?? 'manga') === 'anime';
            $field = $anime ? 'spoiler_episode' : 'spoiler_chapter';
            $query->where(function ($q) use ($field, $prefs, $anime) {
                $q->where(fn ($safe) => $safe->whereNull('spoiler_episode')->whereNull('spoiler_chapter'))
                    ->orWhere($field, '<=', $prefs[$anime ? 'episode' : 'chapter'] ?? 0);
            });
        }
    }

    public function scopeCards(Builder $query): void
    {
        $query->with(['author', 'market' => fn ($m) => $m->withPool()])->withCount(['comments', 'voters']);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function market()
    {
        return $this->hasOne(Market::class);
    }

    public function evidenceImages()
    {
        return $this->hasMany(EvidenceImage::class)->orderBy('id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function voters()
    {
        return $this->belongsToMany(User::class, 'theory_votes');
    }

    public function url(): string
    {
        return route('entries.show', [$this->section, $this->id]);
    }
}
