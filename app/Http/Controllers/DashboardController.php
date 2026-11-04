<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Post;
use App\Models\Survey;
use App\Models\User;
use App\Models\CorporateHighlight;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $channels = Channel::orderBy('name')->get();

        $channelSlug = $request->query('channel');
        $activeChannel = null;
        if ($channelSlug) {
            $activeChannel = Channel::where('slug', $channelSlug)->first();
        }

        $posts = Post::with([
                'user.upt', 
                'user.kanwil', 
                'channel', 
                'comments.user', 
                'reactions'
            ])
            ->when($activeChannel, function ($query) use ($activeChannel) {
                $query->where('channel_id', $activeChannel->id);
            })
            ->latest()
            ->get()
            ->map(function ($post) {
                $userId = auth()->id();
                
                $likesCount = $post->reactions->where('type', 'like')->count();
                $bulbsCount = $post->reactions->where('type', 'bulb')->count();

                $userLiked = $post->reactions->where('user_id', $userId)->where('type', 'like')->isNotEmpty();
                $userBulbed = $post->reactions->where('user_id', $userId)->where('type', 'bulb')->isNotEmpty();
                
                return [
                    'id' => $post->id,
                    'content' => $post->content,
                    'time' => $post->created_at->diffForHumans(),
                    'category' => $post->channel?->name ?? 'General Feed',
                    'channel_slug' => $post->channel?->slug,
                    'author_id' => $post->user_id,
                    'author' => [
                        'name' => $post->user->name,
                        'role' => $post->user->upt?->name ?? ($post->user->kanwil ? 'Kanwil ' . $post->user->kanwil->name : 'Kantor Pusat'),
                        'avatar' => $post->user->avatar_url
                    ],
                    'attachment' => $post->attachment_path ? [
                        'name' => $post->attachment_name,
                        'path' => ($post->attachment_type === 'link' || str_starts_with($post->attachment_path, 'http')) ? $post->attachment_path : asset('storage/' . $post->attachment_path),
                        'type' => $post->attachment_type,
                        'size' => $post->attachment_size
                    ] : null,
                    'likes' => $likesCount,
                    'bulbs' => $bulbsCount,
                    'liked' => $userLiked,
                    'bulbed' => $userBulbed,
                    'comments' => $post->comments->map(function ($comment) {
                        return [
                            'id' => $comment->id,
                            'author_id' => $comment->user_id,
                            'author' => [
                                'name' => $comment->user->name,
                                'avatar' => $comment->user->avatar_url
                            ],
                            'time' => $comment->created_at->diffForHumans(),
                            'content' => $comment->content
                        ];
                    })
                ];
            });

        $surveys = Survey::with(['user.upt', 'user.kanwil', 'channel'])
            ->withCount('responses')
            ->withExists(['responses as has_responded' => function($query) {
                $query->where('user_id', auth()->id());
            }])
            ->where('status', 'published')
            ->when($activeChannel, function ($query) use ($activeChannel) {
                $query->where(function($q) use ($activeChannel) {
                    $q->where('channel_id', $activeChannel->id)
                      ->orWhere('visibility', 'public')
                      ->orWhere('visibility', 'internal');
                });
            })
            ->latest()
            ->get()
            ->map(function ($survey) {
                return [
                    'id' => 'survey_' . $survey->id, // prefix to avoid key collision
                    'survey_id' => $survey->id,
                    'is_survey' => true,
                    'title' => $survey->title,
                    'description' => $survey->description,
                    'time' => $survey->created_at->diffForHumans(),
                    'created_at_ts' => $survey->created_at->timestamp,
                    'category' => $survey->channel?->name ?? 'General Feed',
                    'channel_slug' => $survey->channel?->slug,
                    'author_id' => $survey->user_id,
                    'author' => [
                        'name' => $survey->user->name,
                        'role' => $survey->user->upt?->name ?? ($survey->user->kanwil ? 'Kanwil ' . $survey->user->kanwil->name : 'Kantor Pusat'),
                        'avatar' => $survey->user->avatar_url
                    ],
                    'responses_count' => $survey->responses_count,
                    'has_responded' => $survey->has_responded,
                ];
            });

        // Merge posts and surveys, sort by time (latest first)
        $feedItems = collect($posts)->map(function ($p) {
            $p['is_survey'] = false;
            // Re-calculate timestamp for sorting if needed, or assume latest() order
            // actually diffForHumans doesn't sort, we need timestamp
            $postModel = Post::find($p['id']);
            $p['created_at_ts'] = $postModel ? $postModel->created_at->timestamp : 0;
            return $p;
        })->concat($surveys)
          ->sortByDesc('created_at_ts')
          ->values();

        $directoryUsers = User::with(['upt', 'kanwil'])
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', now()->subMinutes(15))
            ->orderBy('last_seen_at', 'desc')
            ->get()
            ->map(function ($user) {
                $isOnline = $user->last_seen_at >= now()->subMinutes(5);
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->upt?->name ?? ($user->kanwil ? 'Kanwil ' . $user->kanwil->name : 'Kantor Pusat'),
                    'avatar' => $user->avatar_url,
                    'status' => $isOnline ? 'online' : 'idle'
                ];
            });

        $highlights = CorporateHighlight::latest()->take(5)->get()->map(function ($h) {
            return [
                'id' => $h->id,
                'title' => $h->title,
                'description' => $h->description,
                'link' => $h->link ?? '#'
            ];
        });

        return Inertia::render('Dashboard', [
            'posts' => $feedItems,
            'channels' => $channels,
            'directoryUsers' => $directoryUsers,
            'activeChannel' => $activeChannel,
            'highlights' => $highlights
        ]);
    }
}
