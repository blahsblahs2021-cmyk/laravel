<?php

// app/Console/Commands/GenerateSitemap.php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Generate the XML sitemap';

    public function handle(): int
    {
        $this->info('Generating sitemap...');

        $xml = $this->buildSitemap();

        // Save to public directory
        file_put_contents(public_path('sitemap.xml'), $xml);

        $this->info('Sitemap generated at public/sitemap.xml');

        return Command::SUCCESS;
    }

    private function buildSitemap(): string
    {
        $urls = collect();

        // Static pages
        $urls->push(['loc' => route('home'),        'priority' => '1.0', 'changefreq' => 'daily']);
        $urls->push(['loc' => route('posts.index'), 'priority' => '0.9', 'changefreq' => 'hourly']);

        // Published posts
        Post::published()
            ->select('slug', 'updated_at')
            ->latest('published_at')
            ->each(function ($post) use ($urls) {
                $urls->push([
                    'loc' => route('posts.show', $post->slug),
                    'lastmod' => $post->updated_at->toAtomString(),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                ]);
            });

        // Category pages
        Category::visible()->each(function ($category) use ($urls) {
            $urls->push([
                'loc' => route('posts.index', ['category' => $category->id]),
                'priority' => '0.6',
                'changefreq' => 'weekly',
            ]);
        });

        // Build XML
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$url['loc']}</loc>\n";

            if (isset($url['lastmod'])) {
                $xml .= "    <lastmod>{$url['lastmod']}</lastmod>\n";
            }
            if (isset($url['changefreq'])) {
                $xml .= "    <changefreq>{$url['changefreq']}</changefreq>\n";
            }
            if (isset($url['priority'])) {
                $xml .= "    <priority>{$url['priority']}</priority>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }
}
