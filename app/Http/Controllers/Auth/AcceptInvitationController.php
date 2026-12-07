<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AcceptInvitationRequest;
use App\Models\User;
use App\Services\RestaurantInvitationLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Inscription d'un collaborateur invité par le propriétaire : il choisit son nom et son mot de passe,
 * puis arrive directement dans son espace (caisse, écran cuisine, commandes…).
 */
class AcceptInvitationController extends Controller
{
    public function __construct(private readonly RestaurantInvitationLinks $invitationLinks) {}

    public function show(Request $request, string $token): Response
    {
        $email = mb_strtolower(trim((string) $request->query('email')));
        $user = User::query()->where('email', $email)->first();
        $isValid = $user !== null && Password::broker('invitations')->tokenExists($user, $token);
        $membership = $isValid ? $user->restaurantMemberships()->where('is_active', true)
            ->when($request->filled('restaurant'), fn ($query) => $query->whereHas('restaurant', fn ($restaurantQuery) => $restaurantQuery->where('slug', $request->query('restaurant'))))
            ->with('restaurant')->first() : null;
        $restaurant = $membership?->restaurant;
        $isValid = $isValid && $membership !== null && $user->is_active;

        if (str_starts_with($token, 'invite_')) {
            $membership = $this->invitationLinks->resolve($token);
            $user = $membership?->user;
            $email = $user?->email ?? '';
            $restaurant = $membership?->restaurant;
            $isValid = $membership !== null;
        }

        return response()->view('auth.invitation', [
            'token' => $token,
            'email' => $email,
            'name' => $user?->name,
            'restaurantName' => $restaurant?->name,
            'restaurant' => $restaurant,
            'isValid' => $isValid,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(AcceptInvitationRequest $request): RedirectResponse
    {
        $membership = null;
        if (str_starts_with($request->validated('token'), 'invite_')) {
            $membership = $this->invitationLinks->accept(
                $request->validated('token'), $request->validated('email'),
                $request->validated('name'), $request->validated('password'),
            );
            $status = $membership === null ? Password::InvalidToken : Password::PasswordReset;
        } else {
            $legacyUser = User::query()->where('email', $request->validated('email'))->where('is_active', true)->first();
            $membership = $legacyUser?->restaurantMemberships()->where('is_active', true)
                ->when($request->filled('restaurant'), fn ($query) => $query->whereHas('restaurant', fn ($restaurantQuery) => $restaurantQuery->where('slug', $request->validated('restaurant'))))
                ->with('user', 'restaurant')->first();
            if ($membership === null) {
                return back()->withErrors(['email' => "Ce lien d'invitation est invalide ou les accès ont été suspendus."])->onlyInput('email', 'name');
            }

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
        }

        if ($status !== Password::PasswordReset) {
            return back()
                ->withErrors(['email' => "Ce lien d'invitation est invalide ou a expiré. Demandez au propriétaire de vous renvoyer une invitation."])
                ->onlyInput('email', 'name');
        }

        $user = $membership?->user ?? User::query()->where('email', $request->validated('email'))->firstOrFail();
        $this->invitationLinks->revoke($user);
        Password::broker('invitations')->deleteToken($user);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $membership ??= $user->restaurantMemberships()->where('is_active', true)
            ->when($request->filled('restaurant'), fn ($query) => $query->whereHas('restaurant', fn ($restaurantQuery) => $restaurantQuery->where('slug', $request->validated('restaurant'))))
            ->with('restaurant')->first();
        if ($membership?->restaurant === null) {
            return redirect('/login');
        }

        return redirect($membership->role->homeUrl($membership->restaurant->slug))
            ->with('success', $membership->role->welcomeMessage($user->name));
    }
}
