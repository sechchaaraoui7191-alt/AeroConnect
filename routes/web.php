<?php

use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationPhotoController;
use App\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AirportSearchController;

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

Route::middleware(['auth:web', \App\Http\Middleware\RecordDailyUserActivity::class])->group(function () {
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/flux', [\App\Http\Controllers\NotificationController::class, 'feed'])->middleware('throttle:20,1,notifications-feed')->name('notifications.feed');
        Route::post('/notifications/lire', [\App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/ouvrir', [\App\Http\Controllers\NotificationController::class, 'open'])->whereNumber('notification')->name('notifications.open');
        Route::get('/reclamations/creer', [\App\Http\Controllers\ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/reclamations', [\App\Http\Controllers\ComplaintController::class, 'store'])->middleware('throttle:5,1,complaints-create')->name('complaints.store');
        Route::get('/reclamations/{complaint}', [\App\Http\Controllers\ComplaintController::class, 'show'])->name('complaints.show');
    });
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/profil', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profil', [\App\Http\Controllers\ProfileController::class, 'update'])->middleware('throttle:15,1,profile-edit')->name('profile.update');
        Route::put('/profil/mot-de-passe', [\App\Http\Controllers\ProfileController::class, 'password'])->middleware('throttle:5,1,profile-password')->name('profile.password');
        Route::get('/membres/{member}/photo', [\App\Http\Controllers\ProfileController::class, 'avatar'])->name('profile.avatar');
    });
    Route::middleware(['role:voyageur,administrateur', 'cache.headers:no_store;private'])->group(function () {
        Route::get('/avis', [\App\Http\Controllers\TravelerReviewController::class, 'index'])->name('reviews.index');
        Route::get('/avis/destinations', [\App\Http\Controllers\TravelerReviewController::class, 'search'])->middleware('throttle:20,1,review-search')->name('reviews.search');
        Route::post('/avis', [\App\Http\Controllers\TravelerReviewController::class, 'store'])->middleware('throttle:10,1,review-publish')->name('reviews.store');
        Route::get('/avis/{review}/photos/{photo}', [\App\Http\Controllers\TravelerReviewController::class, 'image'])->whereNumber('photo')->name('reviews.photo');
        Route::get('/posts', [\App\Http\Controllers\PostController::class, 'index'])->name('posts.index');
        Route::get('/posts/creer', [\App\Http\Controllers\PostController::class, 'create'])->name('posts.create');
        Route::post('/posts', [\App\Http\Controllers\PostController::class, 'store'])->middleware('throttle:15,1,posts-create')->name('posts.store');
        Route::get('/posts/{post}', [\App\Http\Controllers\PostController::class, 'show'])->name('posts.show');
        Route::get('/posts/{post}/image', [\App\Http\Controllers\PostController::class, 'image'])->name('posts.image');
        Route::get('/posts/{post}/photos/{photo}', [\App\Http\Controllers\PostController::class, 'image'])->whereNumber('photo')->name('posts.photo');
        Route::get('/posts/{post}/modifier', [\App\Http\Controllers\PostController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [\App\Http\Controllers\PostController::class, 'update'])->name('posts.update');
        Route::get('/posts/{post}/supprimer', [\App\Http\Controllers\PostController::class, 'confirmDelete'])->name('posts.confirm-delete');
        Route::delete('/posts/{post}', [\App\Http\Controllers\PostController::class, 'destroy'])->name('posts.destroy');
        Route::post('/posts/{post}/likes', [\App\Http\Controllers\PostInteractionController::class, 'like'])->middleware('throttle:60,1,post-likes')->name('posts.like');
        Route::delete('/posts/{post}/likes', [\App\Http\Controllers\PostInteractionController::class, 'unlike'])->middleware('throttle:60,1,post-likes')->name('posts.unlike');
        Route::post('/posts/{post}/commentaires', [\App\Http\Controllers\PostInteractionController::class, 'storeComment'])->middleware('throttle:20,1,post-comments')->name('posts.comments.store');
        Route::get('/commentaires/{comment}/modifier', [\App\Http\Controllers\PostInteractionController::class, 'editComment'])->name('posts.comments.edit');
        Route::put('/commentaires/{comment}', [\App\Http\Controllers\PostInteractionController::class, 'updateComment'])->name('posts.comments.update');
        Route::get('/commentaires/{comment}/supprimer', [\App\Http\Controllers\PostInteractionController::class, 'confirmDeleteComment'])->name('posts.comments.confirm-delete');
        Route::delete('/commentaires/{comment}', [\App\Http\Controllers\PostInteractionController::class, 'destroyComment'])->name('posts.comments.destroy');
    });

    Route::get('/annonces/{announcement}/photos/{photo}', \App\Http\Controllers\AnnouncementImageController::class)
        ->whereNumber('photo')->middleware('role:voyageur,administrateur')->name('announcements.photo');

    Route::get('/annonces/{announcement}/image', \App\Http\Controllers\AnnouncementImageController::class)
        ->middleware('role:voyageur,administrateur')->name('announcements.image');

    Route::prefix('gestion/annonces')->name('admin.announcements.')
        ->middleware(['role:administrateur', 'cache.headers:no_store;private'])
        ->controller(\App\Http\Controllers\Admin\AnnouncementController::class)->group(function () {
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
