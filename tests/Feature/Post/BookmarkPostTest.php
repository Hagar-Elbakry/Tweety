<?php

use App\Models\Post;
use App\Models\User;
use Maize\Markable\Models\Bookmark;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->fan = User::factory()->create();
    $this->existingPost = $this->owner->posts()->create(['body' => 'test post']);
});

function bookmarkAs(User $user, Post|int $post)
{
    return test()->actingAs($user, 'sanctum')->postJson(route('posts.bookmark', $post));
}

it('bookmarks a post and returns the new state', function () {
    bookmarkAs($this->fan, $this->existingPost)
        ->assertStatus(200)
        ->assertJsonPath('message', 'Post bookmarked successfully')
        ->assertJsonPath('data.bookmarked', true)
        ->assertJsonPath('data.bookmarks_count', 1);
});

it('removes the bookmark on the second call', function () {
    bookmarkAs($this->fan, $this->existingPost);

    bookmarkAs($this->fan, $this->existingPost)
        ->assertStatus(200)
        ->assertJsonPath('message', 'Post unbookmarked successfully')
        ->assertJsonPath('data.bookmarked', false)
        ->assertJsonPath('data.bookmarks_count', 0);
});

it('does not mix up the bookmarks of different users', function () {
    $another = User::factory()->create();

    bookmarkAs($this->fan, $this->existingPost);
    bookmarkAs($another, $this->existingPost)->assertJsonPath('data.bookmarks_count', 2);

    bookmarkAs($this->fan, $this->existingPost)->assertJsonPath('data.bookmarks_count', 1);
});

it('lets you bookmark your own post', function () {
    bookmarkAs($this->owner, $this->existingPost)->assertJsonPath('data.bookmarked', true);
});

it('never notifies the owner about a bookmark', function () {
    Notification::fake();

    bookmarkAs($this->fan, $this->existingPost);

    Notification::assertNothingSent();
});

it('removes the bookmarks of a deleted post', function () {
    bookmarkAs($this->fan, $this->existingPost)->assertStatus(200);

    $this->actingAs($this->owner, 'sanctum')
        ->deleteJson(route('posts.destroy', $this->existingPost))
        ->assertStatus(200);

    expect(
        Bookmark::where('markable_id', $this->existingPost->id)
            ->where('markable_type', $this->existingPost->getMorphClass())
            ->count()
    )->toBe(0);
});
