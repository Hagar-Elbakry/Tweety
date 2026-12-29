<?php

use App\Models\Post;
use App\Models\User;
use App\Notifications\NewLikeNotification;
use Maize\Markable\Models\Like;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->fan = User::factory()->create();
    $this->existingPost = $this->owner->posts()->create(['body' => 'test post']);
});

function likeAs(User $user, Post|int $post)
{
    return test()->actingAs($user, 'sanctum')->postJson(route('posts.like', $post));
}

it('likes a post and returns the new state', function () {
    Notification::fake();

    likeAs($this->fan, $this->existingPost)
        ->assertStatus(200)
        ->assertJsonPath('message', 'Post liked successfully.')
        ->assertJsonPath('data.liked', true)
        ->assertJsonPath('data.likes_count', 1);

    Notification::assertSentTo($this->owner, NewLikeNotification::class);
});

it('unlikes on the second call and returns the new state', function () {
    likeAs($this->fan, $this->existingPost);

    likeAs($this->fan, $this->existingPost)
        ->assertStatus(200)
        ->assertJsonPath('message', 'Post unliked successfully.')
        ->assertJsonPath('data.liked', false)
        ->assertJsonPath('data.likes_count', 0);
});

it('counts the likes of different users', function () {
    $another = User::factory()->create();

    likeAs($this->fan, $this->existingPost);
    likeAs($another, $this->existingPost)->assertJsonPath('data.likes_count', 2);

    likeAs($this->fan, $this->existingPost)->assertJsonPath('data.likes_count', 1);
});

it('does not notify anyone when you like your own post', function () {
    Notification::fake();

    likeAs($this->owner, $this->existingPost)
        ->assertStatus(200)
        ->assertJsonPath('data.liked', true);

    Notification::assertNothingSent();
});

it('does not notify on unlike', function () {
    Notification::fake();

    likeAs($this->fan, $this->existingPost);
    likeAs($this->fan, $this->existingPost);

    Notification::assertSentToTimes($this->owner, NewLikeNotification::class, 1);
});

it('notifies only once per user and post, however many times they like again', function () {
    $another = User::factory()->create();

    foreach (range(1, 3) as $round) {
        likeAs($this->fan, $this->existingPost);
        likeAs($this->fan, $this->existingPost);
    }
    likeAs($this->fan, $this->existingPost);
    likeAs($another, $this->existingPost);

    expect($this->owner->notifications()->where('type', 'Like')->count())->toBe(2);
});

it('removes the likes of a deleted post', function () {
    likeAs($this->fan, $this->existingPost)->assertStatus(200);

    $this->actingAs($this->owner, 'sanctum')
        ->deleteJson(route('posts.destroy', $this->existingPost))
        ->assertStatus(200);

    expect(
        Like::where('markable_id', $this->existingPost->id)
            ->where('markable_type', $this->existingPost->getMorphClass())
            ->count()
    )->toBe(0);
});
