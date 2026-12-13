<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        // $this->route('post') resolves the Post model from the route
        // because the route is: PATCH /posts/{post}
        $post = $this->route('post');

        return $this->user()->can('update', $post);
    }

    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'title' => [
                'required',
                'string',
                'max:255',
                // Unique — but ignore THIS post's own title
                Rule::unique('posts', 'title')->ignore($post->id),
            ],

            'body' => [
                'required',
                'string',
                'min:50',
            ],

            'category_id' => [
                'required',
                Rule::exists('categories', 'id'),
            ],

            'excerpt' => [
                'nullable',
                'string',
                'max:500',
            ],

            // Image is optional on update — only validate if present
            'cover_image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            'tags' => [
                'nullable',
                'array',
                'max:5',
            ],

            'tags.*' => [
                Rule::exists('tags', 'id'),
            ],

            'status' => [
                'required',
                Rule::in(['draft', 'published']),
            ],

            'allow_comments' => ['boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Your post needs a title.',
            'title.unique' => 'A post with this title already exists.',
            'body.min' => 'Please write at least 50 characters.',
            'category_id.required' => 'Please select a category.',
            'cover_image.image' => 'The cover must be an image file.',
            'cover_image.max' => 'The image must be smaller than 2MB.',
            'tags.max' => 'You can select at most 5 tags.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'cover_image' => 'cover image',
            'tags.*' => 'tag',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim($this->title ?? ''),
            'allow_comments' => $this->boolean('allow_comments'),
        ]);
    }
}
