<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Fixture;
use App\Models\Post;
use App\Support\Loc;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [];

        // Кожна сторінка — у всіх мовних версіях: [мова => URL].
        $alts = fn (string $name, mixed $params = []) => collect(Loc::all())
            ->mapWithKeys(fn ($l) => [$l => Loc::route($name, $params, $l)])
            ->all();

        $urls[] = ['alts' => $alts('home'), 'freq' => 'hourly', 'pri' => '1.0'];
        $urls[] = ['alts' => $alts('posts.index'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['alts' => $alts('fixtures'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['alts' => $alts('fixtures.international'), 'freq' => 'daily', 'pri' => '0.6'];
        $urls[] = ['alts' => $alts('table'), 'freq' => 'daily', 'pri' => '0.7'];
        $urls[] = ['alts' => $alts('transfers'), 'freq' => 'daily', 'pri' => '0.6'];
        $urls[] = ['alts' => $alts('players'), 'freq' => 'weekly', 'pri' => '0.7'];
        $urls[] = ['alts' => $alts('contact'), 'freq' => 'yearly', 'pri' => '0.3'];

        foreach (Category::ordered()->get() as $c) {
            $urls[] = ['alts' => $alts('category', $c->slug), 'freq' => 'daily', 'pri' => '0.6'];
        }

        Article::published()->get()->each(function (Article $a) use (&$urls) {
            $urls[] = [
                'alts'     => $alts('article.show', $a),
                'lastmod' => optional($a->published_at)->toAtomString(),
                'freq'    => 'weekly',
                'pri'     => '0.8',
            ];
        });

        Post::published()->get()->each(function (Post $p) use (&$urls) {
            $urls[] = [
                'alts'     => $alts('posts.show', $p),
                'lastmod' => optional($p->updated_at)->toAtomString(),
                'freq'    => 'weekly',
                'pri'     => '0.8',
            ];
        });

        // Страницы сыгранных матчей.
        Fixture::whereNotNull('home_score')->orderByDesc('kickoff_at')->limit(200)->get()
            ->each(function (Fixture $f) use (&$urls) {
                $urls[] = [
                    'alts'     => $alts('match.show', $f->matchSlug()),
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
