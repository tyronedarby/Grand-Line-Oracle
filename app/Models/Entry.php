<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Entry extends Model
{
    use SoftDeletes;

    public const SECTIONS = [
        'theories' => ['▤', 'Theory Hub'],
        'predictions' => ['◉', 'Prediction Exchange'],
        'mysteries' => ['◇', 'Poneglyph Archives'],
        'chapters' => ['▧', 'Chapter Discussions'],
    ];

    public const PENDING_THEORY_STATUSES = ['Unconfirmed', 'Partially Confirmed'];

    public const CATEGORIES = [
        'Battle', 'Lore', 'Characters', 'Devil Fruits', 'Haki', 'Pirate Crews',
        'World Government', 'Void Century', 'Ancient Kingdom', 'Ancient Weapons',
        'Will of D.', 'One Piece Treasure', 'Final Saga', 'Upcoming Chapters',
        'Chapter Analysis', 'Exploration', 'Navigation', 'Voyages', 'Other',
    ];

    public const MEMBER_ENTRY_TYPES = [
        'theories' => 'theory',
        'predictions' => 'prediction',
        'mysteries' => 'mystery',
        'chapters' => 'chapter discussion',
    ];

    protected $fillable = ['section', 'author_id', 'title', 'category', 'summary', 'body', 'status', 'is_public', 'spoiler_chapter', 'spoiler_episode', 'published_at', 'wiki_page_id', 'wiki_page_title'];

    protected $casts = ['published_at' => 'datetime', 'is_public' => 'boolean'];

    public function scopePublishedMemberTheories(Builder $query): void
    {
        $query->where('section', 'theories')->whereNotNull('author_id')
            ->where('is_public', true)->where('published_at', '<=', now());
    }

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
        $query->with(['author', 'market' => fn ($m) => $m->withPool()])->withCount([
            'comments',
            'voters as upvotes_count' => fn ($votes) => $votes->where('theory_votes.direction', 1),
            'voters as downvotes_count' => fn ($votes) => $votes->where('theory_votes.direction', -1),
        ]);
        if (auth()->check()) {
            $query->addSelect(['viewer_vote' => DB::table('theory_votes')->select('direction')
                ->whereColumn('entry_id', 'entries.id')->where('user_id', auth()->id())]);
        }
    }

    public function scopeTopVoted(Builder $query): void
    {
        $query->orderByDesc(DB::table('theory_votes')->selectRaw('coalesce(sum(direction), 0)')
            ->whereColumn('entry_id', 'entries.id'));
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
