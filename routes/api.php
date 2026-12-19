<?php

// routes//api.php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Laravel mounts this file under /api, so these are /api/v1...
Route::prefix('v1')->middleware('throttle:api')->name('api.v1.')->group(function () {
    // ---Public------------------------------------
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')->name('login');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')->name('register');

    // --Token required-------------------------------
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');

        Route::get('/users/{username}', [UserController::class, 'show'])->name('users.show');

        // Reads need the posts:read ability (any of the listed)
        Route::middleware('ability:posts:read')->group(function () {
            Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
            Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
            Route::get('/posts/{post}/comments', [CommentController::class, 'index'])->name('posts.comments');
        });

        // Writes need posts:write. In 3.4 only store() checked this. so
        // update() and destroy() were open to read-only tokens.
        Route::middleware('ability:posts:write')->group(function () {
            Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
            Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
            Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        });
    });
});

/*//-- public - no token needed --------------------
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

//-- protected - valid Sanctum token required
Route::middleware('auth:sanctum')->group(function(){

    //Auth
    Route::get('/user',         [AuthController::class, 'me']);
    Route::post('/logout',      [AuthController::class, 'logout']);
    Route::post('/logout-all',  [AuthController::class, 'logoutAll']);

    //Posts
    Route::get('/posts',            [PostController::class, 'index']);
    Route::post('/posts',           [PostController::class, 'store']);
    Route::get('/posts/{post}',     [PostController::class, 'show']);
    Route::patch('/posts/{post}',   [PostController::class, 'update']);
    Route::delete('/posts/{post}',  [PostController::class, 'destroy']);

    //Users
    Route::get('/users/{username}', [UserController::class, 'show']);

});
*/
