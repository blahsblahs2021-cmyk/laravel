<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /*public function show(string $username): JsonResponse
    {
        $profile = Profile::with('user')
                            ->where('username', $username)
                            ->firstOrFail();
        return response()->json([
            'user' => [
                'id' => $profile->user->id,
                'username' => $profile->username,
                'name' => $profile->user->name,
                'avatar_url' => $profile->user->avatar_url,
            ],
        ]);
    }*/

    // GET /api/v1/users/{username}
    public function show(Request $request, string $username): UserResource
    {
        $user = User::active()
            ->whereHas('profile', fn ($q) => $q->where('username', $username))
            ->with('profile')
            ->firstOrFail();

        // Private profiles are visible only to their owner
        abort_if(! $user->profile->is_public && $request->user()->id !== $user->id, 404);

        return new UserResource($user);
    }
}
