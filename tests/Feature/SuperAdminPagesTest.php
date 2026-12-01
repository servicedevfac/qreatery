<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SuperAdminPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function superAdminSectionProvider(): array
    {
        return [
            'tableau de bord' => ['/?view=admin', "Vue d'ensemble de la plateforme"],
            'restaurants' => ['/?view=admin&section=restaurants', 'Nouveau restaurant'],
            'formules' => ['/?view=admin&section=plans', 'Formules et tarifs'],
            'abonnements' => ['/?view=admin&section=subscriptions', 'Abonnements et règlements'],
            'journal' => ['/?view=admin&section=audit-logs', 'Historique des actions'],
        ];
    }

    #[DataProvider('superAdminSectionProvider')]
    public function test_super_admin_sections_render_without_technical_wording(string $url, string $expectedHeading): void
    {
        $admin = User::factory()->platformAdmin()->create();

        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee($expectedHeading, false)
            ->assertSee('Se déconnecter', false)
            ->assertDontSee('SaaS')
            ->assertDontSee('Temps réel API')
            ->assertDontSee('DEC-07')
            ->assertDontSee('Tenants')
            ->assertDontSee('/admin?section=', false);
    }

    public function test_audit_log_page_lists_actions_in_plain_french(): void
    {
        $admin = User::factory()->platformAdmin()->create(['name' => 'Awa Admin']);
        $restaurant = Restaurant::factory()->create(['name' => 'Chez Tantie']);

        AuditLog::query()->create([
            'actor_id' => $admin->id,
            'restaurant_id' => $restaurant->id,
            'action' => 'restaurant.status_changed',
            'auditable_type' => Restaurant::class,
            'auditable_id' => $restaurant->id,
            'metadata' => ['from_status' => 'active', 'to_status' => 'suspended', 'reason' => 'Impayé de novembre'],
        ]);

        $this->actingAs($admin)
            ->get('/?view=admin&section=audit-logs')
            ->assertOk()
            ->assertSee('Statut du restaurant modifié')
            ->assertSee('Awa Admin')
            ->assertSee('Chez Tantie')
            ->assertSee('Impayé de novembre')
            ->assertDontSeeText('restaurant.status_changed');
    }

    public function test_restaurant_suspension_reason_is_kept_in_audit_log(): void
    {
        $admin = User::factory()->platformAdmin()->create();
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/restaurants/{$restaurant->id}/status", [
                'status' => 'suspended',
                'reason' => 'Défaut de paiement',
            ])
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'restaurant.status_changed',
            'restaurant_id' => $restaurant->id,
        ]);

        $auditLog = AuditLog::query()->where('action', 'restaurant.status_changed')->latest('id')->first();
        $this->assertSame('Défaut de paiement', $auditLog->metadata['reason']);
    }

    public function test_validation_messages_are_in_french(): void
    {
        app()->setLocale('fr');
        $admin = User::factory()->platformAdmin()->create();
        $restaurant = Restaurant::factory()->create();

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/restaurants/{$restaurant->id}/status", [
                'status' => 'suspended',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.reason.0', 'Indiquez le motif de ce changement.');
    }
}
