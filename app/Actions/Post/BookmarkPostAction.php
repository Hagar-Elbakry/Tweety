<?php

namespace App\Actions\Post;

use App\Models\Post;
use App\Models\User;
use Maize\Markable\Mark;
use Maize\Markable\Models\Bookmark;

final class BookmarkPostAction
{
    public function execute(Post $post, User $user): bool
    {
        return Bookmark::toggle($post, $user) instanceof Mark;
    }
}
