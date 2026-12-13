<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Users can only update their own profile
        return true; // auth middleware already ensures they're logged in
    }

    public function rules(): array
    {
        $user = $this->user();
        $profile = $user->profile;

        return [
            // User table fields
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email',
                'lowercase',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            // Profile table fields
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                // Only letters, numbers, dashes, underscores
                Rule::unique('profiles', 'username')->ignore($profile->id),
            ],

            'bio' => [
                'nullable',
                'string',
                'max:500',
            ],

            'website' => [
                'nullable',
                'url',
                'max:255',
            ],

            'location' => [
                'nullable',
                'string',
                'max:100',
            ],

            // Social handles — no @ sign, no full URL
            'twitter' => [
                'nullable',
                'string',
                'max:50',
                // Strip @ if user pastes it
            ],

            'github' => [
                'nullable',
                'string',
                'max:50',
            ],

            'linkedin' => [
                'nullable',
                'string',
                'max:100',
            ],

            'theme' => [
                'nullable',
                Rule::in(['light', 'dark', 'system']),
            ],

            'email_notifications' => ['boolean'],
            'is_public' => ['boolean'],

            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,gif,webp',
                'max:1024',                     // 1MB max
                Rule::dimensions()
                    ->minWidth(100)
                    ->minHeight(100)
                    ->maxWidth(4000)
                    ->maxHeight(4000),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'username.alpha_dash' => 'Username can only contain letters, numbers, dashes and underscores.',
            'username.unique' => 'This username is already taken.',
            'email.unique' => 'This email is already registered.',
            'website.url' => 'Please enter a valid URL including https://',
            'avatar.dimensions' => 'Avatar must be between 100×100 and 4000×4000 pixels.',
            'avatar.max' => 'Avatar must be smaller than 1MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'email_notifications' => 'email notifications',
            'is_public' => 'public profile',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Strip @ from social handles if pasted
        $this->merge([
            'twitter' => ltrim($this->twitter ?? '', '@'),
            'github' => ltrim($this->github ?? '', '@'),
            'email_notifications' => $this->boolean('email_notifications'),
            'is_public' => $this->boolean('is_public'),
        ]);
    }
}
