<?php

use App\Http\Controllers\Api\V1\Admin\RestaurantController as AdminRestaurantController;
use App\Http\Controllers\Api\V1\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Auth\AcceptInvitationController;
use App\Http\Controllers\Auth\AuthenticatedUserController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutAllController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::prefix('api/v1/auth')->name('api.v1.auth.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::post('register', RegisterController::class)
            ->middleware('throttle:registration')
            ->name('register');
        Route::post('login', LoginController::class)
            ->middleware('throttle:login')
            ->name('login');
        Route::post('forgot-password', ForgotPasswordController::class)
            ->middleware('throttle:password-recovery')
            ->name('password.email');
        Route::post('reset-password', ResetPasswordController::class)
            ->middleware('throttle:password-recovery')
            ->name('password.update');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', AuthenticatedUserController::class)->name('me');
        Route::post('logout', LogoutController::class)->name('logout');
        Route::post('logout-all', LogoutAllController::class)->name('logout-all');
        Route::patch('password', ChangePasswordController::class)->name('password.change');
        Route::post('email/verification-notification', EmailVerificationNotificationController::class)
            ->middleware('throttle:verification')
            ->name('verification.send');
    });
});

Route::get('api/v1/auth/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->middleware(['auth:sanctum', 'signed', 'throttle:verification'])
    ->name('verification.verify');

Route::get('/reset-password/{token}', function (Request $request, string $token) {
    return view('auth.password-recovery', ['resetToken' => $token, 'email' => $request->string('email')->toString()]);
})->middleware('guest')->name('password.reset');

Route::get('/forgot-password', fn () => view('auth.password-recovery', ['resetToken' => null, 'email' => '']))
    ->middleware('guest')->name('password.request');

// Invitation d'un collaborateur : il crée son mot de passe à partir du lien reçu par e-mail.
Route::get('/invitation/{token}', [AcceptInvitationController::class, 'show'])->name('invitation.show');
Route::post('/invitation', [AcceptInvitationController::class, 'store'])
    ->middleware('throttle:password-recovery')
    ->name('invitation.store');

Route::get('/', function (Request $request) {
    if ($request->query('view') === 'admin' || $request->has('admin')) {
        if (! Auth::check()) {
            return redirect('/login')->withErrors(['email' => 'Connectez-vous avec votre compte administrateur pour accéder à cet espace.']);
        }
        if (! Auth::user()->is_platform_admin) {
            return redirect('/login')->withErrors(['email' => 'Ce compte n\'a pas accès à l\'administration de la plateforme.']);
        }
    }

    // Caisse, écran cuisine et espace gérant : réservés aux comptes connectés et rattachés à l'établissement.
    // Même ordre de priorité que welcome.blade.php.
    $staffView = match (true) {
        $request->query('view') === 'kds' || $request->has('kds') => 'kds',
        $request->query('view') === 'pos' || $request->has('pos') => 'pos',
        in_array($request->query('view'), ['restaurant', 'restaurant-admin', 'resto'], true) => 'restaurant',
        default => null,
    };

    if ($staffView !== null) {
        if (! Auth::check()) {
            return redirect('/login')->withErrors(['email' => 'Connectez-vous pour accéder à votre espace.']);
        }

        $user = Auth::user();
        if (! $user->is_platform_admin) {
            $memberships = $user->restaurantMemberships()->where('is_active', true)->with('restaurant')->get()
                ->filter(fn ($membership) => $membership->restaurant !== null);

            if ($memberships->isEmpty()) {
                return response()->view('auth.no-restaurant');
            }

            // Un établissement qui n'est pas le sien (ou aucun) : on ouvre le sien.
            $requestedSlug = $request->query('restaurant');
            if (! $memberships->contains(fn ($membership) => $membership->restaurant->slug === $requestedSlug)) {
                $query = $request->query();
                unset($query['pos'], $query['kds']);
                $query['view'] = $staffView;
                $query['restaurant'] = $memberships->first()->restaurant->slug;

                return redirect('/?'.http_build_query($query));
            }

            // Chaque collaborateur reste dans son espace (caisse, écran cuisine, commandes) ;
            // le propriétaire, l'administrateur et le gérant ont accès à tous les tableaux de bord.
            $membership = $memberships->first(fn ($membership) => $membership->restaurant->slug === $requestedSlug);
            $section = (string) $request->query('section', 'dashboard');
            if (! $membership->role->canOpenView($staffView)
                || ($staffView === 'restaurant' && ! $membership->role->canOpenSection($section))) {
                return redirect($membership->role->homeUrl($membership->restaurant->slug));
            }
        }
    }

    $plans = [];
    try {
        if (Schema::hasTable('plans')) {
            $plans = Plan::query()->where('is_active', true)->orderBy('price_minor')->get();
        }
    } catch (Throwable) {
        $plans = [];
    }

    return view('welcome', compact('plans'));
});

Route::get('/login', function (Request $request) {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->is_platform_admin) {
            return redirect('/?view=admin');
        }
        $membership = $user->restaurantMemberships()->where('is_active', true)->with('restaurant')->first();
        if ($membership) {
            return redirect($membership->role->homeUrl($membership->restaurant?->slug ?? 'restaurant-repos'));
        }

        return redirect('/?view=restaurant');
    }

    return view('welcome', ['view' => 'login']);
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ]);

    $authenticated = Auth::attempt([
        'email' => $credentials['email'],
        'password' => $credentials['password'],
        'is_active' => true,
    ], $request->boolean('remember'));

    if (! $authenticated) {
        return back()->withErrors([
            'email' => 'Les identifiants fournis sont incorrects ou le compte est inactif.',
        ])->onlyInput('email');
    }

    $request->session()->regenerate();
    $user = Auth::user();
    $user->forceFill(['last_login_at' => now()])->save();

    if ($user->is_platform_admin) {
        return redirect('/?view=admin')->with('success', "Bienvenue {$user->name}");
    }

    $membership = $user->restaurantMemberships()->where('is_active', true)->with('restaurant')->first();
    if ($membership) {
        return redirect($membership->role->homeUrl($membership->restaurant?->slug ?? 'restaurant-repos'))
            ->with('success', $membership->role->welcomeMessage($user->name));
    }

    return redirect('/?view=restaurant')->with('success', "Bienvenue {$user->name}");
});

Route::match(['get', 'post'], '/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login')->with('success', 'Vous avez été déconnecté avec succès.');
})->name('logout');

Route::get('/qr/{token}', function (string $token) {
    return redirect('/?qr='.$token);
})->name('qr.redirect');

Route::post('/admin/restaurants', [AdminRestaurantController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('admin.restaurants.store');

Route::post('/admin/subscriptions', [AdminSubscriptionController::class, 'createGlobal'])
    ->middleware(['auth', 'verified'])
    ->name('admin.subscriptions.store');
