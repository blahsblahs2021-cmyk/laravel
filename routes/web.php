<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SearchController;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/sitemap.xml', function () {
    abort_unless(Storage::disk('local')->exists('sitemap.xml'), 404);

    return response(Storage::disk('local')->get('sitemap.xml'), 200, [
        'Content-Type' => 'application/xml',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('sitemap');

// a simple closure route (good for quick testing)
// Route::get('/',fn() => view('home'))->name('home');
Route::get('/', [HomeController::class, 'index'])->name('home');
// Public posts listing
Route::get('/posts', [PostController::class, 'index'])
    ->name('posts.index');
Route::middleware('auth')->get('/posts/create', [PostController::class, 'create'])
    ->name('posts.create');
Route::get('/posts/{post}', [PostController::class, 'show'])
    ->name('posts.show');

// Moderation: editors AND admins
Route::middleware(['auth', 'can:moderate-content'])
    ->prefix('admin')->name('admin.')->group(function () {

        Route::get('/', [AdminDashboard::class, 'index'])->name('dashboard');
        // Posts
        Route::get('/posts', [AdminPostController::class, 'index'])->name('posts.index');
        Route::patch('/posts/{post}/approve', [AdminPostController::class, 'approve'])->name('posts.approve');
        Route::patch('/posts/{post}/reject', [AdminPostController::class, 'reject'])->name('posts.reject');
        Route::patch('/posts/{post}/feature', [AdminPostController::class, 'feature'])->name('posts.feature');
        Route::get('/posts/{post}/preview', [AdminPostController::class, 'preview'])->name('posts.preview');

        Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments.index');
        Route::patch('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
        Route::delete('/comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');
        Route::post('/comments/bulk', [AdminCommentController::class, 'bulk'])->name('comments.bulk');
    });

// Admin routes
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        // Dashboard
        // Route::get('/', [AdminDashboard::class, 'index'])
        // ->name('dashboard');

        // Posts
        // Route::get('/posts', [AdminPostController::class, 'index'])
        // ->name('posts.index');
        // Route::patch('/posts/{post}/approve', [AdminPostController::class, 'approve'])
        // ->name('posts.approve');
        // Route::patch('/posts/{post}/feature', [AdminPostController::class, 'feature'])
        // ->name('posts.feature');
        Route::delete('/posts/{post}', [AdminPostController::class, 'destroy'])
            ->name('posts.destroy');

        // Users
        Route::get('/users', [AdminUserController::class, 'index'])
            ->name('users.index');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])
            ->name('users.role');
        Route::patch('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])
            ->name('users.toggle-active');

        // Comments
        /*Route::get('/comments', [AdminCommentController::class, 'index'])
             ->name('comments.index');
         Route::patch('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])
             ->name('comments.approve');
         Route::delete('/comments/{comment}', [AdminCommentController::class, 'destroy'])
             ->name('comments.destroy');
         Route::post('/comments/bulk', [AdminCommentController::class, 'bulk'])
             ->name('comments.bulk');*/

        // Categories
        Route::resource('categories', AdminCategoryController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names([
                'index' => 'categories.index',
                'store' => 'categories.store',
                'update' => 'categories.update',
                'destroy' => 'categories.destroy',
            ]);

        // Tags
        Route::resource('tags', AdminTagController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names([
                'index' => 'tags.index',
                'store' => 'tags.store',
                'update' => 'tags.update',
                'destroy' => 'tags.destroy',
            ]);

    });

// Route::resource('dashboard', DashboardController::class);
Route::middleware(['auth', 'active'])->get('/dashboard', fn () => view('dashboard'))->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile/edit', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/users/{username}', [ProfileController::class, 'show'])
        ->name('profile.show');

    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password');

    // Inside the existing auth middleware group
    Route::post('/users/{profile:username}/follow', [FollowController::class, 'toggle'])
        ->name('follow.toggle');

    Route::post('/posts/{post}/like', [LikeController::class, 'post'])
        ->name('posts.like');
    Route::post('/comments/{comment}/like', [LikeController::class, 'comment'])
        ->name('comments.like');

    Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');

    Route::post('/posts/{post}/bookmark', [BookmarkController::class, 'toggle'])
        ->middleware('throttle:60,1')
        ->name('posts.bookmark');

    Route::patch('/bookmarks/{post}', [BookmarkController::class, 'updateNote'])
        ->name('bookmarks.note');
});

Route::middleware('auth')->group(function () {
    Route::post('/posts', [PostController::class, 'store'])
        ->name('posts.store');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])
        ->name('posts.edit');
    Route::patch('/posts/{post}', [PostController::class, 'update'])
        ->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])
        ->name('posts.destroy');
});

// Public to see the followers and following lists
Route::get('/users/{profile:username}/followers', [FollowController::class, 'followers'])
    ->name('profile.followers');
Route::get('/users/{profile:username}/following', [FollowController::class, 'following'])
    ->name('profile.following');

// public search route
Route::get('/search', SearchController::class)
    ->middleware('throttle:30,1')      // search is the most expensive public route
    ->name('search');

// Comments — auth required
Route::middleware('auth')->group(function () {
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
        ->name('comments.store');

    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
        ->name('comments.destroy');
});

// notifications - auth required
Route::middleware('auth')->group(function () {

    Route::post('/notifications/{notification}/read',
        [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::post('/notifications/read-all',
        [NotificationController::class, 'markAllAsRead'])
        ->name('notifications.read-all');

    Route::delete('/notifications/{notification}',
        [NotificationController::class, 'destroy'])
        ->name('notifications.destroy');

});

// Named routes - you can give a name to a route to use that name in your code instead of the URL
Route::get('/about', function () {
    return view('about');
})->name('about');

if (app()->isLocal()) {
    Route::get('/preview/welcome-email', function () {
        $user = User::where('email', 'neowael2008@gmail.com')->first();

        return new WelcomeMail($user);
    })->middleware('auth');
}
