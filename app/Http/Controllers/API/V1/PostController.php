<?php

namespace App\Http\Controllers\API\V1;

use App\Actions\Post\BookmarkPostAction;
use App\Actions\Post\LikePostAction;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Post\DeletePostRequest;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{
    public function __construct(
        protected PostService $postService
    ) {
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        try {
            $post->load('user')
                ->loadCount(Post::COUNTED_RELATIONS)
                ->loadViewerState($request->user());

            return ApiResponse::success(message: 'Post retrieved successfully', data: new PostResource($post));
        } catch (Exception $e) {
            Log::error('Error retrieving post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to retrieve post, please try again later.', status: 500);
        }
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        try {
            $post = $this->postService->create($request->validated(), $request->user());

            return ApiResponse::success(
                message: 'Post created successfully',
                data: new PostResource($post),
                status: 201
            );
        } catch (Exception $e) {
            Log::error('Error creating post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to create post, please try again later.', status: 500);
        }
    }

    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        try {
            $post = $this->postService->update($request->validated(), $post);

            return ApiResponse::success(message: 'Post updated successfully', data: new PostResource($post));
        } catch (Exception $e) {
            Log::error('Error updating post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to update post, please try again later.', status: 500);
        }
    }

    public function destroy(DeletePostRequest $request, Post $post): JsonResponse
    {
        try {
            $this->postService->delete($post);

            return ApiResponse::success(message: 'Post deleted successfully');
        } catch (Exception $e) {
            Log::error('Error deleting post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to delete post, please try again later.', status: 500);
        }
    }

    public function like(Request $request, Post $post, LikePostAction $action): JsonResponse
    {
        try {
            $liked = $action->execute($post, $request->user());

            return ApiResponse::success(
                message: $liked ? 'Post liked successfully.' : 'Post unliked successfully.',
                data: [
                    'liked' => $liked,
                    'likes_count' => $post->loadCount('likes')->likes_count,
                ]
            );
        } catch (Exception $e) {
            Log::error('Error liking post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to like post, please try again later.', status: 500);
        }
    }

    public function bookmark(Request $request, Post $post, BookmarkPostAction $action): JsonResponse
    {
        try {
            $bookmarked = $action->execute($post, $request->user());
            return ApiResponse::success(
                message: $bookmarked ? 'Post bookmarked successfully' : 'Post unbookmarked successfully',
                data: [
                    'bookmarked' => $bookmarked,
                    'bookmarks_count' => $post->loadCount('bookmarks')->bookmarks_count,
                ]
            );
        } catch (Exception $e) {
            Log::error('Error bookmarking post: '.$e->getMessage(), [
                'stack' => $e->getTraceAsString(),
            ]);

            return ApiResponse::error(message: 'Failed to bookmark post, please try again later.', status: 500);
        }
    }
}
