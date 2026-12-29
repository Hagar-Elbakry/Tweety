<?php

namespace App\Actions\Post;

use App\Models\Post;
use App\Models\User;
use App\Notifications\NewLikeNotification;
use Maize\Markable\Mark;
use Maize\Markable\Models\Like;

final class LikePostAction
{
    public function execute(Post $post, User $user): bool
    {
        $liked = Like::toggle($post, $user) instanceof Mark;
        if ($liked && $post->user_id !== $user->id) {
            $this->notifyOwner($post, $user);
        }

        return $liked;
    }

    private function notifyOwner(Post $post, User $user): void
    {
        $owner = $post->user;

        $alreadyNotified = $owner->notifications()
            ->where('type', 'Like')
            ->where('data->user_id', $user->id)
            ->where('data->post_id', $post->id)
            ->exists();

        if (!$alreadyNotified) {
            $owner->notify(new NewLikeNotification($user, $post));
        }
    }
}
