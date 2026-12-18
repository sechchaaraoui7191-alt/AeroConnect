<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\AirportSearchController;
use App\Http\Controllers\AnnouncementImageController;
use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationPhotoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostInteractionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\TravelerReviewController;
use App\Http\Middleware\RecordDailyUserActivity;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/connexion');

Route::middleware('guest:web')->group(function () {
    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])
        ->middleware('throttle:5,1,register')
        ->name('register.store');

    Route::get('/connexion', [LoginController::class, 'show'])
        ->name('login')
        ->block(10, 10);

    Route::post('/connexion', [LoginController::class, 'login'])
        ->middleware('throttle:10,1,login')
        ->name('login.submit')
        ->block(30, 10);

    Route::get('/connexion/code', [LoginCodeController::class, 'show'])
        ->name('auth.code.show')
        ->block(10, 10);

    Route::post('/connexion/code', [LoginCodeController::class, 'verify'])
        ->middleware('throttle:10,1,login-code')
        ->name('auth.code.verify')
        ->block(10, 10);

    Route::post('/connexion/code/renvoyer', [LoginCodeController::class, 'resend'])
        ->middleware('throttle:5,1,login-code-resend')
        ->name('auth.code.resend')
        ->block(30, 10);

    Route::get('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'create'])
        ->middleware('cache.headers:no_store;private')
        ->name('password.request');

    Route::post('/mot-de-passe-oublie', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1,password-reset-email')
        ->name('password.email')
        ->block(30, 10);

    Route::get('/reinitialiser-mot-de-passe/{token}', [NewPasswordController::class, 'create'])
        ->middleware('cache.headers:no_store;private')
        ->name('password.reset');

    Route::post('/reinitialiser-mot-de-passe', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1,password-reset-submit')
        ->name('password.update')
        ->block(10, 10);
});

Route::middleware(['auth:web', RecordDailyUserActivity::class])->group(function () {
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/flux', [NotificationController::class, 'feed'])->middleware('throttle:20,1,notifications-feed')->name('notifications.feed');
        Route::post('/notifications/lire', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/ouvrir', [NotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
        Route::get('/reclamations/creer', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/reclamations', [ComplaintController::class, 'store'])->middleware('throttle:5,1,complaints-create')->name('complaints.store');
        Route::get('/reclamations/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    });
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [ProfileController::class, 'update'])->middleware('throttle:15,1,profile-edit')->name('profile.update');
        Route::put('/profil/mot-de-passe', [ProfileController::class, 'password'])->middleware('throttle:5,1,profile-password')->name('profile.password');
        Route::get('/membres/{member}/photo', [ProfileController::class, 'avatar'])->name('profile.avatar');
    });
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/avis', [TravelerReviewController::class, 'index'])->name('reviews.index');
        Route::put('/avis/{review}', [TravelerReviewController::class, 'update'])->name('reviews.update');
        Route::delete('/avis/{review}', [TravelerReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::get('/avis/destinations', [TravelerReviewController::class, 'search'])->middleware('throttle:20,1,review-search')->name('reviews.search');
        Route::post('/avis', [TravelerReviewController::class, 'store'])->middleware('throttle:10,1,review-publish')->name('reviews.store');
        Route::get('/avis/{review}/photos/{photo}', [TravelerReviewController::class, 'image'])->whereNumber('photo')->name('reviews.photo');
        Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
        Route::get('/posts/creer', [PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:15,1,posts-create')->name('posts.store');
        Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
        Route::get('/posts/{post}/image', [PostController::class, 'image'])->name('posts.image');
        Route::get('/posts/{post}/photos/{photo}', [PostController::class, 'image'])->whereNumber('photo')->name('posts.photo');
        Route::get('/posts/{post}/modifier', [PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
        Route::get('/posts/{post}/supprimer', [PostController::class, 'confirmDelete'])->name('posts.confirm-delete');
        Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
        Route::post('/posts/{post}/likes', [PostInteractionController::class, 'like'])->middleware('throttle:60,1,post-likes')->name('posts.like');
        Route::delete('/posts/{post}/likes', [PostInteractionController::class, 'unlike'])->middleware('throttle:60,1,post-likes')->name('posts.unlike');
        Route::post('/posts/{post}/commentaires', [PostInteractionController::class, 'storeComment'])->middleware('throttle:20,1,post-comments')->name('posts.comments.store');
        Route::get('/commentaires/{comment}/modifier', [PostInteractionController::class, 'editComment'])->name('posts.comments.edit');
        Route::put('/commentaires/{comment}', [PostInteractionController::class, 'updateComment'])->name('posts.comments.update');
        Route::get('/commentaires/{comment}/supprimer', [PostInteractionController::class, 'confirmDeleteComment'])->name('posts.comments.confirm-delete');
        Route::delete('/commentaires/{comment}', [PostInteractionController::class, 'destroyComment'])->name('posts.comments.destroy');
    });

    Route::get('/annonces/{announcement}/photos/{photo}', AnnouncementImageController::class)
        ->whereNumber('photo')->middleware('role:voyageur,administrateur')->name('announcements.photo');

    Route::get('/annonces/{announcement}/image', AnnouncementImageController::class)
        ->middleware('role:voyageur,administrateur')->name('announcements.image');

    Route::prefix('gestion/annonces')->name('admin.announcements.')
        ->middleware(['role:administrateur', 'cache.headers:no_store;private'])
        ->controller(AnnouncementController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/creer', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{announcement}/modifier', 'edit')->name('edit');
            Route::put('/{announcement}', 'update')->name('update');
            Route::get('/{announcement}/supprimer', 'confirmDelete')->name('confirm-delete');
            Route::delete('/{announcement}', 'destroy')->name('destroy');
        });

    Route::get('/dashboard', DashboardController::class)
        ->middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])
        ->name('dashboard');
                        
    Route::get('/billet/simulation', [
    \App\Http\Controllers\TicketController::class,
    'create'
])
    ->middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])
    ->name('tickets.create');

   Route::post('/billet/simulation/confirmation', [
    \App\Http\Controllers\TicketController::class,
    'confirm'
])
    ->middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])
    ->name('tickets.confirm');
    Route::get('/api/airports', AirportSearchController::class)
        ->middleware([
            'role:voyageur,administrateur',
            'cache.headers:no_store;private',
            'throttle:30,1,airport-search',
        ])
        ->name('airports.search');

    Route::get('/destinations/photo', DestinationPhotoController::class)
        ->middleware([
            'role:voyageur,administrateur',
            'cache.headers:no_store;private',
            'throttle:30,1,destination-photo',
        ])
        ->name('destinations.photo');

    Route::post('/deconnexion', [LoginController::class, 'logout'])
        ->name('logout')
        ->block(10, 10);
});
