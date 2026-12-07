<?php

namespace App\Notifications;

use App\Models\Restaurant;
use App\RestaurantRole;
use App\Services\RestaurantBrandColor;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * E-mail envoyé à un collaborateur ajouté à l'équipe d'un établissement.
 *
 * Avec un jeton, le collaborateur n'a pas encore de compte utilisable : le lien l'amène
 * à la page où il choisit son mot de passe. Sans jeton, il se connecte avec son compte existant.
 */
class RestaurantInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Restaurant $restaurant,
        public readonly RestaurantRole $role,
        public readonly string $inviterName,
        public readonly ?string $token = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->view(['html' => 'auth.invitation-email', 'text' => 'auth.invitation-email-text'], [
                'restaurantName' => $this->restaurant->name,
                'restaurantInitial' => mb_strtoupper(mb_substr($this->restaurant->name, 0, 1)),
                'restaurantLogoUrl' => $this->restaurant->logo_path === null ? null : url(Storage::disk('public')->url($this->restaurant->logo_path)),
                'brandColor' => app(RestaurantBrandColor::class)->colorFor($this->restaurant) ?? RestaurantBrandColor::DefaultColor,
            ])
            ->subject("Invitation à rejoindre {$this->restaurant->name} sur Qreatery")
            ->greeting("Bonjour {$notifiable->name},")
            ->line("{$this->inviterName} vous a ajouté à l'équipe de {$this->restaurant->name} avec le rôle « {$this->role->label()} ».");

        if ($this->token === null) {
            return $message
                ->line('Connectez-vous avec votre compte habituel pour accéder à votre espace.')
                ->action('Me connecter', url('/login'));
        }

        return $message
            ->line('Pour accéder à votre espace, créez votre mot de passe en cliquant sur le bouton ci-dessous.')
            ->action('Créer mon compte', $this->invitationUrl($notifiable))
            ->line('Ce lien est valable 7 jours. Si vous ne connaissez pas cet établissement, ignorez cet e-mail.');
    }

    public function invitationUrl(object $notifiable): string
    {
        if ($this->token !== null && str_starts_with($this->token, 'invite_')) {
            return route('invitation.show', ['token' => $this->token]);
        }

        return route('invitation.show', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
            'restaurant' => $this->restaurant->slug,
        ]);
    }
}
