<?php

use App\Http\Controllers\Admin\ApiFootballController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FixtureController as AdminFixtureController;
use App\Http\Controllers\Admin\PlayerController as AdminPlayerController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/* ---------------- Публичная часть ---------------- */
// Публічні сторінки. Мова — з адреси: ru без префікса, uk → /uk/…, kk → /kk/…
// Для uk/kk імена маршрутів мають префікс мови ('uk.fixtures'); посилання будує App\Support\Loc::route().
$publicRoutes = function () {
    Route::get('/', [PublicController::class, 'home'])->name('home');

    Route::get('/articles', [PublicController::class, 'posts'])->name('posts.index');
    Route::get('/articles/{post}', [PublicController::class, 'postShow'])->name('posts.show');

    Route::get('/news/{slug}', [PublicController::class, 'show'])->name('article.show');
    Route::get('/category/{slug}', [PublicController::class, 'category'])->name('category');

    Route::get('/fixtures/international', [PublicController::class, 'internationalFixtures'])
        ->name('fixtures.international');
    Route::get('/fixtures', [PublicController::class, 'fixtures'])->name('fixtures');
    Route::get('/table', [PublicController::class, 'table'])->name('table');
    Route::get('/transfers', [PublicController::class, 'transfers'])->name('transfers');
    Route::get('/players', [PublicController::class, 'players'])->name('players');
    Route::get('/match/{slug}', [PublicController::class, 'match'])->name('match.show');

    Route::post('/comments/{type}/{id}', [\App\Http\Controllers\CommentController::class, 'store'])
        ->whereIn('type', ['article', 'post'])->whereNumber('id')
        ->middleware('throttle:12,1')->name('comments.store');

    Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact');
    Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'send'])
        ->middleware('throttle:10,1')->name('contact.send');
};

Route::middleware(\App\Http\Middleware\SetLocale::class . ':' . config('locales.default', 'ru'))
    ->group($publicRoutes);

foreach (array_keys(config('locales.supported', [])) as $loc) {
    if ($loc === config('locales.default', 'ru')) {
        continue;
    }

    Route::prefix($loc)
        ->name("$loc.")
        ->middleware(\App\Http\Middleware\SetLocale::class . ':' . $loc)
        ->group($publicRoutes);
}

// SEO
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

/* ---------------- Админка ---------------- */
Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('run/scrape-news', [DashboardController::class, 'scrapeNews'])->name('run.scrapeNews');
    Route::post('run/edit-pending', [DashboardController::class, 'editPending'])->name('run.editPending');
    Route::post('run/scrape-fixtures', [DashboardController::class, 'scrapeFixtures'])->name('run.scrapeFixtures');
    Route::post('run/sync-standings', [DashboardController::class, 'syncStandings'])->name('run.syncStandings');
    Route::post('run/sync-transfers', [DashboardController::class, 'syncTransfers'])->name('run.syncTransfers');
    Route::post('run/sync-euro', [DashboardController::class, 'syncEuro'])->name('run.syncEuro');

    Route::get('articles', [ArticleController::class, 'index'])->name('articles');
    Route::get('articles/{article:id}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
    Route::post('articles/{article:id}/ai-edit', [ArticleController::class, 'aiEdit'])->name('articles.aiEdit');
    Route::put('articles/{article:id}', [ArticleController::class, 'update'])->name('articles.update');
    Route::post('articles/{article:id}/publish', [ArticleController::class, 'publish'])->name('articles.publish');
    Route::post('articles/{article:id}/unpublish', [ArticleController::class, 'unpublish'])->name('articles.unpublish');
    Route::delete('articles/{article:id}', [ArticleController::class, 'destroy'])->name('articles.destroy');

    Route::get('posts', [PostController::class, 'index'])->name('posts');
    Route::get('posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::put('posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::post('posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::post('posts/{post}/unpublish', [PostController::class, 'unpublish'])->name('posts.unpublish');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('fixtures', [AdminFixtureController::class, 'index'])->name('fixtures');
    Route::get('fixtures/create', [AdminFixtureController::class, 'create'])->name('fixtures.create');
    Route::post('fixtures', [AdminFixtureController::class, 'store'])->name('fixtures.store');
    Route::get('fixtures/{fixture}/edit', [AdminFixtureController::class, 'edit'])->name('fixtures.edit');
    Route::put('fixtures/{fixture}', [AdminFixtureController::class, 'update'])->name('fixtures.update');
    Route::delete('fixtures/{fixture}', [AdminFixtureController::class, 'destroy'])->name('fixtures.destroy');
    Route::post('fixtures/{fixture}/load-stats', [AdminFixtureController::class, 'loadStats'])->name('fixtures.loadStats');

    // Игроки
    Route::get('players', [AdminPlayerController::class, 'index'])->name('players');
    Route::post('players/sync', [AdminPlayerController::class, 'sync'])->name('players.sync');
    Route::put('players/{player}', [AdminPlayerController::class, 'update'])->name('players.update');

    Route::get('api-football', [ApiFootballController::class, 'index'])->name('apifootball');
    Route::put('api-football', [ApiFootballController::class, 'update'])->name('apifootball.update');
    Route::post('api-football/test', [ApiFootballController::class, 'test'])->name('apifootball.test');

    // Комментарии (модерация)
    Route::get('comments', [\App\Http\Controllers\Admin\CommentController::class, 'index'])->name('comments');
    Route::post('comments/bulk', [\App\Http\Controllers\Admin\CommentController::class, 'bulk'])->name('comments.bulk');
    Route::post('comments/purge-spam', [\App\Http\Controllers\Admin\CommentController::class, 'purgeSpam'])->name('comments.purgeSpam');
    Route::post('comments/{comment}/approve', [\App\Http\Controllers\Admin\CommentController::class, 'approve'])->name('comments.approve');
    Route::post('comments/{comment}/unapprove', [\App\Http\Controllers\Admin\CommentController::class, 'unapprove'])->name('comments.unapprove');
    Route::post('comments/{comment}/spam', [\App\Http\Controllers\Admin\CommentController::class, 'spam'])->name('comments.spam');
    Route::post('comments/{comment}/reply', [\App\Http\Controllers\Admin\CommentController::class, 'reply'])->name('comments.reply');
    Route::put('comments/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'update'])->name('comments.update');
    Route::delete('comments/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'destroy'])->name('comments.destroy');

    // Сообщения из формы контактов
    Route::get('messages', [\App\Http\Controllers\Admin\MessageController::class, 'index'])->name('messages');
    Route::post('messages/read-all', [\App\Http\Controllers\Admin\MessageController::class, 'readAll'])->name('messages.readAll');
    Route::get('messages/{message}', [\App\Http\Controllers\Admin\MessageController::class, 'show'])->name('messages.show');
    Route::post('messages/{message}/toggle', [\App\Http\Controllers\Admin\MessageController::class, 'toggleRead'])->name('messages.toggle');
    Route::delete('messages/{message}', [\App\Http\Controllers\Admin\MessageController::class, 'destroy'])->name('messages.destroy');

    // Переводы (uk / kk) новостей и статей
    Route::get('translations', [\App\Http\Controllers\Admin\TranslationController::class, 'index'])->name('translations');
    Route::post('translations/run', [\App\Http\Controllers\Admin\TranslationController::class, 'runBatch'])->name('translations.run');
    Route::get('translations/{type}/{id}', [\App\Http\Controllers\Admin\TranslationController::class, 'edit'])
        ->whereIn('type', ['article', 'post'])->whereNumber('id')->name('translations.edit');
    Route::post('translations/{type}/{id}/auto', [\App\Http\Controllers\Admin\TranslationController::class, 'auto'])
        ->whereIn('type', ['article', 'post'])->whereNumber('id')->name('translations.auto');
    Route::put('translations/{type}/{id}/{locale}', [\App\Http\Controllers\Admin\TranslationController::class, 'update'])
        ->whereIn('type', ['article', 'post'])->whereNumber('id')->name('translations.update');
    Route::delete('translations/{type}/{id}/{locale}', [\App\Http\Controllers\Admin\TranslationController::class, 'destroy'])
        ->whereIn('type', ['article', 'post'])->whereNumber('id')->name('translations.destroy');

    Route::get('seo', [SeoController::class, 'edit'])->name('seo');
    Route::put('seo', [SeoController::class, 'update'])->name('seo.update');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
});

/* ---------------- Breeze auth ---------------- */
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
