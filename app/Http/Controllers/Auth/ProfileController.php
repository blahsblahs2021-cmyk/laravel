<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Post;
use App\Models\Profile;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private ImageService $imageService
    ) {}

    /**
     * Handle the incoming request.
     */

    // GET /users/{username}
    public function show(string $username): View
    {
        // Find profile by username - 404 if not found
        $profile = Profile::with('user')
            ->where('username', $username)
            ->firstOrFail();
        if (! $profile->is_public && auth()->id() != $profile->user_id) {
            abort(404);
        }

        // Load the user's published posts
        $posts = Post::with('author.profile', 'category', 'tags')
            ->withCount('comments')
            ->where('user_id', $profile->user_id)
            ->published()
            ->latest('published_at')
            ->paginate(9);

        $isFollowing = auth()->check()
            && auth()->id() !== $profile->user_id
            && auth()->user()->isFollowing($profile->user_id);

        return view('profile.show', compact('profile', 'posts', 'isFollowing'));
    }

    // GET /profile
    public function edit(Request $request): View
    {
        // Load user with profile — avoid N+1
        /* $user = $request->user()->load('profile');

         return view('auth.profile', compact('user'));*/
        return view('auth.profile', [
            'user' => $request->user()->load('profile'),
            'status' => session('status'),
        ]);
    }

    // PATCH /profile - update name email
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /*$user    = $request->user();
        $profile = $user->profile;

        // ── Validate user fields ───────────────────────────────
        $userValidated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
        ]);

        // ── Validate profile fields ────────────────────────────
        $profileValidated = $request->validate([
            'username'   => [
                'required',
                'string',
                'max:50',
                'alpha_dash',   // only letters, numbers, dashes, underscores
                Rule::unique('profiles')->ignore($profile->id),
            ],
            'bio'        => ['nullable', 'string', 'max:500'],
            'website'    => ['nullable', 'url', 'max:255'],
            'location'   => ['nullable', 'string', 'max:100'],
            'twitter'    => ['nullable', 'string', 'max:50'],
            'github'     => ['nullable', 'string', 'max:50'],
            'linkedin'   => ['nullable', 'string', 'max:50'],
            'theme'      => ['nullable', 'in:light,dark,system'],
            'email_notifications' => ['boolean'],
            'avatar'     => ['nullable', 'image', 'max:1024'], // max 1MB
        ]);

        // ── Handle avatar upload ───────────────────────────────
        if ($request->hasFile('avatar')) {
            // Delete old avatar
            if ($profile->avatar) {
                Storage::disk('public')->delete($profile->avatar);
            }

            $profileValidated['avatar'] = $request
                ->file('avatar')
                ->store('avatars', 'public');
        }

        // ── Update user ────────────────────────────────────────
        $user->fill($userValidated);

        // Email changed → require re-verification
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // ── Update profile ─────────────────────────────────────
        $profile->update($profileValidated);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profile updated successfully.');*/

        $user = $request->user();
        $profile = $user->profile;

        // Split validated data between user and profile tables
        $userFields = ['name', 'email'];
        $profileFields = ['username', 'bio', 'website', 'location',
            'twitter', 'github', 'linkedin', 'theme',
            'email_notifications', 'is_public'];

        $validated = $request->validated();

        // Update user
        $user->fill($request->safe()->only($userFields));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        // Handle avatar upload
        $profileData = $request->safe()->only($profileFields);

        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            /*//Delete old avatar if it exists
            if ($profile->avatar) {
                \Storage::disk('public')->delete($profile->avatar);
            }
            //Store new avatar
            //store() auto-generates: 'avatars/Abc123XyZ.jpg'
            $profileData['avatar'] = $request
                ->file('avatar')
                ->store('avatars', 'public');*/
            $profileData['avatar'] = $this->imageService->storeAvatar(
                $request->file('avatar'),
                $profile->avatar // old path - will be deleted
            );
        }

        $profile->update($profileData);

        return redirect()
            ->route('profile.edit')
            ->with('success', 'profile-updated.');
    }

    // PATCH /profile/password - update password separately
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('status', 'password-updated');
    }

    // DELETE /profile
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Profile deleted via cascadeOnDelete — no manual deletion needed
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Account deleted.');
    }
}
