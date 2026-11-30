<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Fixture;
use App\Models\Post;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [];

        $urls[] = ['loc' => route('home'), 'freq' => 'hourly', 'pri' => '1.0'];
        $urls[] = ['loc' => route('posts.index'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['loc' => route('fixtures'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['loc' => route('fixtures.international'), 'freq' => 'daily', 'pri' => '0.6'];
        $urls[] = ['loc' => route('table'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['loc' => route('transfers'), 'freq' => 'daily', 'pri' => '0.6'];
        $urls[] = ['loc' => route('players'), 'freq' => 'weekly', 'pri' => '0.7'];

        foreach (Category::ordered()->get() as $c) {
            $urls[] = ['loc' => route('category', $c->slug), 'freq' => 'daily', 'pri' => '0.6'];
        }

        Article::published()->get()->each(function (Article $a) use (&$urls) {
            $urls[] = [
                'loc'     => route('article.show', $a),
                'lastmod' => optional($a->published_at)->toAtomString(),
                'freq'    => 'weekly',
                'pri'     => '0.8',
            ];
        });

        Post::published()->get()->each(function (Post $p) use (&$urls) {
            $urls[] = [
                'loc'     => route('posts.show', $p),
                'lastmod' => optional($p->updated_at)->toAtomString(),
                'freq'    => 'weekly',
                'pri'     => '0.8',
            ];
        });

        // Страницы сыгранных матчей.
        Fixture::whereNotNull('home_score')->orderByDesc('kickoff_at')->limit(200)->get()
            ->each(function (Fixture $f) use (&$urls) {
                $urls[] = [
                    'loc'     => route('match.show', $f->matchSlug()),
                    'lastmod' => optional($f->stats_synced_at ?? $f->updated_at)->toAtomString(),
                    'freq'    => 'monthly',
                    'pri'     => '0.5',
                ];
            });

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $body = "User-agent: *\n"
            . "Allow: /\n"
            . "Disallow: /admin\n"
            . "Disallow: /login\n"
            . "Disallow: /dashboard\n\n"
            . 'Sitemap: ' . url('/sitemap.xml') . "\n";

        return response($body, 200)->header('Content-Type', 'text/plain');
    }
}
