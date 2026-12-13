<?php

namespace App\Http\Requests;

use App\Models\Post;
use App\Rules\NoSpam;
use App\Rules\SafeUrl;
use App\Rules\UniqueSlug;
use App\Rules\WordCount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    // --authorize()*--------------------
    // Runs BEFORE the rules() -- return false = 403 immediatey
    // Move authorization here so the controller doesn't need to
    public function authorize(): bool
    {
        return Gate::allows('create', Post::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    // rules()--------------------
    // the validation rules - same format as $request->validate
    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
                // Rule::unique('posts','title'),
                // Rule class gives you a fluent interface for complex rules
                // Built-in unique + our custom slug uniqueness check
                new UniqueSlug,
            ],
            'body' => [
                'required',
                'string',
                // 'min:50',
                // Custom word count - min 50 words no max
                new WordCount(min: 50),
                // Custom spam check - only for non-admin users
                Rule::when(! auth()->user()->is_admin, [new NoSpam]),
            ],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id'),
            ],
            'excerpt' => [
                'nullable',
                'string',
                'max:500',
                Rule::when(
                    $this->filled('excerpt'),
                    [new NoSpam]
                ),
            ],
            'cover_image' => [
                'nullable',
                'image',                // must be an image file
                'mimes:jgp,jpeg,png,webp',  // allowed types
                'max:2048',                  // max 2MB (in kilobytes)
                Rule::dimensions()->minWidth(400)->minHeight(200),
            ],
            'tags' => [
                'nullable',
                'array',
                'max:5', // max 5 tags per post
            ],
            'tags.*' => [
                // each tag ID must exist in the tags table
                Rule::exists('tags', 'id'),
            ],
            'status' => [
                'required',
                Rule::in('draft', 'published'),
            ],
            'allow_comments' => [
                'boolean',
            ],
            'meta_title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'meta_description' => [
                'nullable',
                'string',
                'max:500',
            ],
            'website' => [
                'nullable',
                // Custom safe URL check
                new SafeUrl,
            ],

        ];
    }

    // Runs after rules() — add extra validation logic
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            // If publishing, body must be at least 200 chars
            if ($this->input('status') === 'published') {
                $body = strip_tags($this->input('body', ''));

                if (strlen($body) < 200) {
                    $validator->errors()->add(
                        'body',
                        'Published posts must have at least 200 characters.'
                    );
                }
            }

            // Cross-field: published post needs a category
            if ($this->input('status') === 'published' &&
                ! $this->filled('category_id')) {
                $validator->errors()->add(
                    'category_id',
                    'A category is required before publishing.'
                );
            }

            // Can't feature a post that's still a draft
            if ($this->boolean('is_featured') &&
                $this->input('status') === 'draft') {
                $validator->errors()->add(
                    'is_featured',
                    'Only published posts can be featured.'
                );
            }

        });
    }

    // --messages()------------
    // custom error messages - override the default Laravel messages
    public function messages(): array
    {
        return [
            'title.required' => 'Your post needs a title.',
            'title.unique' => 'A post with this title already exists.',
            'title.max' => 'The title can\'t be longer than 255 characters.',
            'body.required' => 'The post body can\'t be empty.',
            'body.min' => 'Please write at least 50 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists' => 'The selected category does not exist.',
            'cover_image.image' => 'The cover must be an image file.',
            'cover_image.mimes' => 'Accepted formats: JPG, PNG, WebP.',
            'cover_image.max' => 'The cover image must be smaller than 2MB',
            'tags.max' => 'You can select at most 5 tags.',
            'tags.*.exists' => 'One or more selected tags are invalid.',
            'status.in' => 'Status must be draft or published.',

        ];
    }

    // --attributes()--------------------
    // Human readable field names - used in default error messages
    // 'the category_id field is required' -> "The Category field is required"
    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'meta_title' => 'SEO title',
            'meta_description' => 'SEO description',
            'cover_image' => 'cover image',
            'tags.*' => 'tag',
        ];
    }

    // --prepareForValidation()--------------------
    // Mutate input BEFORE validation runs
    // Clean up data, set defaults, derive valus
    protected function prepareForValidation(): void
    {
        $this->merge([
            // Trim whitespace from title
            'title' => trim($this->title ?? ''),

            // Normalize allow_comments checkbox
            // Checkbox either sends 1 or is absent - normalize to boolean
            'allow_comments' => $this->boolean('allow_comments'),

            // Default status to 'draft' if not provided
            'status' => $this->input('status', 'draft'),
        ]);
    }

    // --passedValidation()-------------
    // Runs AFTER Validation passes - final transformations
    public function passedValidation(): void
    {
        // Nothing here for now but useful for:
        // -hashing values
        // -transforming data before the controller uses it
        // -sending notifications
    }
}
