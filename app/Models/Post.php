<?php

namespace App\Models;

use App\Policies\PostPolicy;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Maize\Markable\Markable;
use Maize\Markable\Models\Bookmark;
use Maize\Markable\Models\Like;

#[UsePolicy(PostPolicy::class)]
class Post extends Model
{
    use Markable;

    public const COUNTED_RELATIONS = ['comments', 'likes', 'bookmarks', 'reposts'];

    protected static $marks = [
        Like::class,
        Bookmark::class,
    ];

    protected $fillable = ['body', 'image', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reposts(): HasMany
    {
        return $this->hasMany(PostRepost::class);
    }

    public function scopeWithViewerState(Builder $query, User $viewer): void
    {
        $query->withExists(self::viewerStateConstraints($viewer));
    }

    private static function viewerStateConstraints(User $viewer): array
    {
        return [
            'likes as is_liked' => fn($query) => $query->where('user_id', $viewer->id),
            'bookmarks as is_bookmarked' => fn($query) => $query->where('user_id', $viewer->id),
        ];
    }

    public function loadViewerState(User $viewer): static
    {
        return $this->loadExists(self::viewerStateConstraints($viewer));
    }
}
