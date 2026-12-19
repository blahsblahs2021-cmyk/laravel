<?php

namespace App\Providers;

use App\Events\CommentPosted;
use App\Events\PostPublished;
use App\Listeners\FlushPostCache;
use App\Listeners\NotifyPostAuthor;
use App\Listeners\SendPostPublishedNotification;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Channels\DatabaseChannel;
use App\Observers\CategoryObserver;
use App\Observers\CommentObserver;
use App\Observers\PostObserver;
use App\Policies\CommentPolicy;
use App\Policies\PostPolicy;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        //Model::preventLazyLoading(! app()->isProduction());
        Model::preventLazyLoading();                          // always on now

        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
            if (! app()->isProduction()) {
                throw new LazyLoadingViolationException($model, $relation);   // same as before
            }

            logger()->warning("Lazy loading [{$relation}] on [" . $model::class . ']');   // visible, harmless
        });

        DB::prohibitDestructiveCommands($this->app->isProduction());
        
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }


        RateLimiter::for('api', fn (Request $request) =>
            Limit::perMinute(60)->by($request->user()?->id ?: $request->ip())
        );

        // Notification Channel
        // Override the 'database' channel with out custom one
        $this->app->extend(ChannelManager::class, function ($manager) {
            $manager->extend('database', fn () => new DatabaseChannel);

            return $manager;
        });

        // Observer
        Post::observe(PostObserver::class);
        Category::observe(CategoryObserver::class);
        Comment::observe(CommentObserver::class);
        // ── Policies ───────────────────────────────────────────
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);

        // Like
        Relation::enforceMorphMap([
            'post' => Post::class,
            'comment' => Comment::class,
            'user' => User::class, // required: Sanctum's token table is polymorphic
        ]);
        // ── Gates ──────────────────────────────────────────────

        Gate::define('update', function (User $user, Post $post) {
            return $user->is_admin || ($user->is_editor && $user->id === $post->user_id);
        });

        // Can user access the admin panel?
        Gate::define('access-admin', function (User $user) {
            return $user->is_admin;
        });

        // Can user publish posts? (editors and admins)
        Gate::define('publish-posts', function (User $user) {
            return $user->is_editor;
        });

        // The editors can reach the queues
        Gate::define('moderate-content', fn (User $user) => $user->is_editor);

        // Can user moderate comments?
        Gate::define('moderate-comments', function (User $user) {
            return $user->is_editor;
        });

        // Can user view the analytics dashboard?
        Gate::define('view-analytics', function (User $user) {
            return $user->is_admin;
        });

        // Can user manage other users?
        Gate::define('manage-users', function (User $user) {
            return $user->is_admin;
        });

        View::share('user', (object) [
            'name' => 'Web Pro',
            'isAdmin' => true,
            'isSubscribed' => false,
        ]);
        View::composer('components.notification-sidebar', function ($view) {
            // temporary: hardcoded collection so the component works now
            // replace this in module 2 with a real eloquent query
            /*$notifications = collect([
                (object)['title'=>'New comment on your post', 'body'=> 'John replied to your post.'],
                (object)['title'=>'Your post was liked', 'body'=> 'Sara liked your post..'],
                (object)['title'=>'Welcome to the platform', 'body'=> 'Thanks for joining us!'],
            ]);*/

            /*$notifications = collect([
                (object)[
                    'type'=>'comment',
                    'title' => 'John replied to your post',
                    'body'=> 'Great article! Really helped me understand closures.',
                    'time'=>'2 min ago',
                    'read'=>false
                ],
                (object)[
                    'type'=>'like',
                    'title' => 'Sara liked your post',
                    'body'=> null,
                    'time'=>'10 min ago',
                    'read'=>false
                ],
                (object)[
                    'type'=>'follow',
                    'title' => 'Alex started following you',
                    'body'=> null,
                    'time'=>'1 hour ago',
                    'read'=>true
                ],
                (object)[
                    'type'=>'system',
                    'title' => 'Your account was verified',
                    'body'=> 'You can now publish posts.',
                    'time'=>'1 hour ago',
                    'read'=>true
                ],
                (object)[
                    'type'=>'unknown',
                    'title' => 'Something happened',
                    'body'=> 'We are not sure what.',
                    'time'=>'yesterday',
                    'read'=>false
                ],

            ]);*/

            // Now — real database query
            $notifications = auth()->check()
                ? auth()->user()
                    ->notifications()
                    ->latest()
                    ->take(10)
                    ->get()
                : collect();

            $view->with('notifications', $notifications);
        });

        // Map events to listeners explicitly
        /*Event::listen(
            PostPublished::class,
            FlushPostCache::class
        );
        Event::listen(
            PostPublished::class,
            SendPostPublishedNotification::class
        );
        Event::listen(CommentPosted::class, NotifyPostAuthor::class);*/

        // Listen to Laravel's built-in Registered event
        // Fires automatically when a new user registers
        /*Event::listen(Registered::class, function($event){
            //$event->user is the newly registered User
            \Log::info('New user registered', ['id'=>$event->user->id]);
        });*/

    }
}
