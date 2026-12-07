<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Inscription d'un collaborateur invité par le propriétaire : il choisit son nom et son mot de passe,
 * puis arrive directement dans son espace (caisse, écran cuisine, commandes…).
 */
class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $email = mb_strtolower(trim((string) $request->query('email')));
        $user = User::query()->where('email', $email)->first();
        $isValid = $user !== null && Password::broker('invitations')->tokenExists($user, $token);
        $membership = $isValid ? $user->restaurantMemberships()->where('is_active', true)
            ->when($request->filled('restaurant'), fn ($query) => $query->whereHas('restaurant', fn ($restaurantQuery) => $restaurantQuery->where('slug', $request->query('restaurant'))))
            ->with('restaurant')->first() : null;
        $restaurant = $membership?->restaurant;

        return view('auth.invitation', [
            'token' => $token,
            'email' => $email,
            'name' => $user?->name,
            'restaurantName' => $restaurant?->name,
            'restaurant' => $restaurant,
            'isValid' => $isValid,
        ]);
    }

    public function store(AcceptInvitationRequest $request): RedirectResponse
    {
        $status = Password::broker('invitations')->reset(
            $request->safe()->only(['email', 'password', 'password_confirmation', 'token']),
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'name' => $request->validated('name'),
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    // Le lien reçu par e-mail prouve l'adresse.
                    'email_verified_at' => $user->email_verified_at ?? now(),
                    'is_active' => true,
                ])->save();
            }
        );

        if ($status !== Password::PasswordReset) {
            return back()
                ->withErrors(['email' => "Ce lien d'invitation est invalide ou a expiré. Demandez au propriétaire de vous renvoyer une invitation."])
                ->onlyInput('email', 'name');
        }

        $user = User::query()->where('email', $request->validated('email'))->firstOrFail();
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $membership = $user->restaurantMemberships()->where('is_active', true)
            ->when($request->filled('restaurant'), fn ($query) => $query->whereHas('restaurant', fn ($restaurantQuery) => $restaurantQuery->where('slug', $request->validated('restaurant'))))
            ->with('restaurant')->first();
        if ($membership?->restaurant === null) {
            return redirect('/login');
        }

        return redirect($membership->role->homeUrl($membership->restaurant->slug))
            ->with('success', $membership->role->welcomeMessage($user->name));
    }
}
