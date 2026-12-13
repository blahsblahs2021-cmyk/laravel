<?php

// app/Http/Controllers/FollowController.php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Notifications\NewFollowerNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FollowController extends Controller
{
    // POST /users/{profile:username}/follow
    public function toggle(Request $request, Profile $profile): RedirectResponse
    {
        $me = $request->user();

        if ($me->id === $profile->user_id) {
            return back()->with('error', "You can't follow yourself.");
        }

        $nowFollowing = $me->toggleFollow($profile->user_id);

        // Only notify on follow, never on unfollow
        if ($nowFollowing) {
            $profile->loadMissing('user');
            $profile->user->notify(new NewFollowerNotification($me));
        }

        return back()->with(
            'success',
            $nowFollowing
                ? "You are now following {$profile->username}."
                : "You unfollowed {$profile->username}."
        );
    }

    // GET /users/{profile:username}/followers
    public function followers(Profile $profile): View
    {
        $this->ensureVisible($profile);
        $profile->load('user');

        $users = $profile->user->followers()
            ->with('profile')                       // avatar_url needs it
            ->latest('follows.created_at')          // newest follow first
            ->paginate(20);

        return view('profile.connections', [
            'profile' => $profile,
            'users' => $users,
            'type' => 'followers',
            'myFollowingIds' => $this->myFollowingIds(),
        ]);
    }

    // GET /users/{profile:username}/following
    public function following(Profile $profile): View
    {
        $this->ensureVisible($profile);
        $profile->load('user');

        $users = $profile->user->following()
            ->with('profile')
            ->latest('follows.created_at')
            ->paginate(20);

        return view('profile.connections', [
            'profile' => $profile,
            'users' => $users,
            'type' => 'following',
            'myFollowingIds' => $this->myFollowingIds(),
        ]);
    }

    private function ensureVisible(Profile $profile): void
    {
        abort_if(! $profile->is_public && auth()->id() !== $profile->user_id, 404);
    }

    // ONE query that returns every id the viewer follows. Rows in the list
    // check this in memory, so showing follow state for 20 users costs 1 query, not 20.
    private function myFollowingIds(): Collection
    {
        return auth()->check()
            ? auth()->user()->following()->pluck('users.id')
            : collect();
    }
}
