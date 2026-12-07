<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreateRestaurantMemberAction;
use App\Actions\RecordAuditLogAction;
use App\Actions\RevokeUserAccessAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRestaurantMemberRequest;
use App\Http\Requests\UpdateRestaurantMemberRequest;
use App\Http\Resources\RestaurantMembershipResource;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Notifications\RestaurantInvitationNotification;
use App\RestaurantRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Throwable;

class RestaurantMemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Restaurant $restaurant): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', [RestaurantMembership::class, $restaurant]);

        return RestaurantMembershipResource::collection(
            $restaurant->memberships()->with('user')->latest()->paginate()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(
        StoreRestaurantMemberRequest $request,
        Restaurant $restaurant,
        CreateRestaurantMemberAction $createMember,
        RecordAuditLogAction $recordAuditLog,
    ): JsonResponse {
        $membership = $createMember->handle($restaurant, $request->validated());
        $recordAuditLog->handle($request->user(), 'membership.created', $membership, $restaurant, [
            'user_id' => $membership->user_id,
            'role' => $membership->role->value,
            'permissions' => $membership->permissions,
        ]);
        $invitationSent = $this->sendInvitation($membership, $request->user()->name);

        return (new RestaurantMembershipResource($membership))
            ->additional(['meta' => ['invitation_sent' => $invitationSent]])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Renvoie l'e-mail d'invitation (e-mail perdu, lien expiré, envoi qui avait échoué).
     */
    public function resendInvitation(Request $request, Restaurant $restaurant, RestaurantMembership $membership): JsonResponse
    {
        $this->ensureBelongsToRestaurant($restaurant, $membership);
        Gate::authorize('update', $membership);
        abort_unless($membership->is_active, 404);

        if (! $this->sendInvitation($membership->load('user', 'restaurant'), $request->user()->name)) {
            return response()->json([
                'message' => "L'e-mail d'invitation n'a pas pu être envoyé. Vérifiez la configuration e-mail du serveur (Brevo).",
            ], 503);
        }

        return response()->json(['message' => 'Invitation renvoyée.']);
    }

    /**
     * Display the specified resource.
     */
    public function show(Restaurant $restaurant, RestaurantMembership $membership): RestaurantMembershipResource
    {
        $this->ensureBelongsToRestaurant($restaurant, $membership);
        Gate::authorize('view', $membership);

        return new RestaurantMembershipResource($membership->load('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateRestaurantMemberRequest $request,
        Restaurant $restaurant,
        RestaurantMembership $membership,
        RecordAuditLogAction $recordAuditLog,
    ): RestaurantMembershipResource {
        $this->ensureBelongsToRestaurant($restaurant, $membership);
        $before = $membership->only(['role', 'permissions', 'is_active']);
        $attributes = $request->validated();
        // Un changement de rôle sans droits précisés applique les droits du nouveau rôle.
        if (isset($attributes['role']) && ! $request->has('permissions')) {
            $attributes['permissions'] = RestaurantRole::from($attributes['role'])->defaultPermissions();
        }
        $membership->update($attributes);
        $recordAuditLog->handle($request->user(), 'membership.updated', $membership, $restaurant, [
            'before' => $before,
            'after' => $membership->fresh()->only(['role', 'permissions', 'is_active']),
        ]);

        return new RestaurantMembershipResource($membership->refresh()->load('user'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(
        Restaurant $restaurant,
        RestaurantMembership $membership,
        RevokeUserAccessAction $revokeUserAccess,
        RecordAuditLogAction $recordAuditLog,
    ): Response {
        $this->ensureBelongsToRestaurant($restaurant, $membership);
        Gate::authorize('delete', $membership);

        $membership->update(['is_active' => false]);
        $recordAuditLog->handle(request()->user(), 'membership.deactivated', $membership, $restaurant, [
            'user_id' => $membership->user_id,
        ]);
        $user = $membership->user;

        if (! $user->restaurantMemberships()->where('is_active', true)->exists()) {
            $user->forceFill(['is_active' => false])->save();
            $revokeUserAccess->handle($user);
        }

        return response()->noContent();
    }

    public function reactivate(
        Restaurant $restaurant,
        RestaurantMembership $membership,
        RecordAuditLogAction $recordAuditLog,
    ): RestaurantMembershipResource {
        $this->ensureBelongsToRestaurant($restaurant, $membership);
        Gate::authorize('restore', $membership);

        $membership->update(['is_active' => true]);
        $membership->user->forceFill(['is_active' => true])->save();
        $recordAuditLog->handle(request()->user(), 'membership.reactivated', $membership, $restaurant, [
            'user_id' => $membership->user_id,
        ]);

        return new RestaurantMembershipResource($membership->refresh()->load('user'));
    }

    /**
     * Envoie l'e-mail d'invitation : un collaborateur qui ne s'est jamais connecté reçoit
     * un lien pour créer son mot de passe, les autres un simple lien de connexion.
     */
    private function sendInvitation(RestaurantMembership $membership, string $inviterName): bool
    {
        $user = $membership->user;
        // Un envoi d'e-mail en échec (service e-mail mal configuré) ne doit pas annuler l'ajout du membre.
        try {
            DB::transaction(function () use ($user, $membership, $inviterName): void {
                $token = $user->last_login_at === null
                    ? Password::broker('invitations')->createToken($user)
                    : null;

                $user->notify(new RestaurantInvitationNotification(
                    $membership->restaurant,
                    $membership->role,
                    $inviterName,
                    $token,
                ));
            });
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }

    private function ensureBelongsToRestaurant(Restaurant $restaurant, RestaurantMembership $membership): void
    {
        abort_unless($membership->restaurant_id === $restaurant->id, 404);
    }
}
