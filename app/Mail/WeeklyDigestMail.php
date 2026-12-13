<?php

// app/Mail/WeeklyDigestMail.php

namespace App\Mail;

use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class WeeklyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    public Collection $posts;

    public function __construct(
        public readonly User $user,
    ) {
        // Load the top 5 published posts from the last 7 days
        // Done here so it's fresh at send time — not at dispatch time
        $this->posts = Post::with('author.profile', 'category')
            ->withCount('comments')
            ->published()
            ->where('published_at', '>=', now()->subDays(7))
            ->orderByDesc('views_count')
            ->take(5)
            ->get();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your weekly digest from '.config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.weekly-digest',
            with: [
                'user' => $this->user,
                'posts' => $this->posts,
                'siteUrl' => route('home'),
                'postsUrl' => route('posts.index'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
