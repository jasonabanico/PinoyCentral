<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Account\ItemController;
use App\Http\Controllers\Account\StatsController;
use App\Http\Controllers\Site\BlogController;
use App\Http\Controllers\Site\ChannelController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MarketController;
use App\Http\Controllers\Site\MemberController;
use App\Http\Controllers\Site\OrganisationController;
use App\Http\Controllers\Site\OutController;
use App\Http\Controllers\Site\PartnerController;
use App\Http\Controllers\Site\PlaceController;
use App\Http\Controllers\Site\SearchController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------------------------------
// Public site. Read-only: everything is written in the member area (/account) or the admin.
// Addresses are built in App\Site\Urls.
// ---------------------------------------------------------------------------------------------

foreach (['state', 'city', 'article', 'business', 'organisation', 'blog', 'post', 'username', 'event', 'partner'] as $parameter) {
    Route::pattern($parameter, '[A-Za-z0-9-]+');
}

Route::get('/', [HomeController::class, 'index']);
Route::get('/search', SearchController::class);
Route::get('/out/{item}', OutController::class)->whereUuid('item');

Route::get('/states', [PlaceController::class, 'states']);
// A state or city page is an overview of its channels; each channel has its own page (see ChannelController).
$channels = ['marketplace' => 'marketplace', 'blogs' => 'blogs', 'communities' => 'communities', 'whats-happening' => 'events'];
Route::get('/states/{state}', [ChannelController::class, 'overview']);
Route::get('/cities/{state}/{city}', [ChannelController::class, 'overview']);
foreach ($channels as $slug => $action) {
    Route::get("/states/{state}/{$slug}", [ChannelController::class, $action]);
    Route::get("/cities/{state}/{city}/{$slug}", [ChannelController::class, $action]);
}
Route::get('/cities/{state}/{city}/whats-happening/{event}', [ChannelController::class, 'event']);
Route::get('/cities/{state}/{city}/whats-happening/{event}/{article}', [ChannelController::class, 'eventArticle']);
Route::get('/states/{state}/{article}', [PlaceController::class, 'stateArticle']);
Route::get('/cities/{state}/{city}/{article}', [ChannelController::class, 'cityArticle']);

Route::get('/partners', [PartnerController::class, 'index']);
Route::get('/partners/{partner}', [PartnerController::class, 'show']);

Route::get('/market', [MarketController::class, 'index']);
Route::get('/market/{state}', [MarketController::class, 'state']);
Route::get('/market/{state}/{city}', [MarketController::class, 'city']);
Route::get('/market/{state}/{city}/{business}', [MarketController::class, 'show']);
Route::post('/market/{state}/{city}/{business}/contact', [MarketController::class, 'contact'])->middleware('throttle:enquiry');
Route::get('/market/{state}/{city}/{business}/{article}', [MarketController::class, 'article']);

Route::get('/organisations', [OrganisationController::class, 'index']);
Route::get('/organisations/{organisation}', [OrganisationController::class, 'show']);
Route::get('/organisations/{organisation}/{article}', [OrganisationController::class, 'article']);

Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/blogs/{blog}', [BlogController::class, 'show']);
Route::get('/blogs/{blog}/{post}', [BlogController::class, 'post']);

Route::get('/ambassadors', [MemberController::class, 'ambassadors']);
Route::get('/users', [MemberController::class, 'index']);
Route::get('/users/{username}', [MemberController::class, 'show']);
Route::get('/users/{username}/{article}', [MemberController::class, 'article']);

// ---------------------------------------------------------------------------------------------
// Signing in, and the member area.
// ---------------------------------------------------------------------------------------------

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister']);
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::middleware('auth')->prefix('account')->group(function () {
    Route::get('/', [AccountController::class, 'dashboard']);
    Route::get('/stats', StatsController::class);
    Route::get('/profile', [AccountController::class, 'editProfile']);
    Route::put('/profile', [AccountController::class, 'updateProfile']);

    Route::put('/ambassadors/{id}', [AccountController::class, 'setAmbassador']);

    Route::get('/new/{type}', [ItemController::class, 'create']);
    Route::post('/new/{type}', [ItemController::class, 'store']);
    Route::get('/items/{id}/edit', [ItemController::class, 'edit']);
    Route::put('/items/{id}', [ItemController::class, 'update']);
    Route::delete('/items/{id}', [ItemController::class, 'destroy']);
    Route::post('/items/{id}/approve', [ItemController::class, 'approve']);
    Route::post('/items/{id}/managers', [ItemController::class, 'addManager']);
    Route::delete('/items/{id}/managers/{userId}', [ItemController::class, 'removeManager'])->whereNumber('userId');
});

// ---------------------------------------------------------------------------------------------
// RegalCms admin (React). The built admin (npm run publish:server in src/Client/RegalCms.Client.Web)
// lives in public/admin. Its assets are served as static files; every other /admin path gets the app
// shell for the router. The shell is shell.html, not index.html: PHP's built-in server (artisan serve)
// would otherwise treat public/admin as the script root and hand Laravel the wrong path.
// ---------------------------------------------------------------------------------------------

Route::get('/admin/{path?}', function () {
    $shell = public_path('admin/shell.html');
    abort_unless(is_file($shell), 404, 'The admin is not built. Run npm run publish:server in src/Client/RegalCms.Client.Web.');

    return response()->file($shell);
})->where('path', '.*');
