<?php

namespace Tests\Feature\Api\V1;

use App\Models\QrCode;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class QrCodeControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_can_generate_missing_takeaway_qr_and_then_download_it(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $tableQr = QrCode::factory()->for($restaurant)->create(['type' => 'table']);
        $url = '/?view=restaurant&section=tables&restaurant='.$restaurant->slug;

        $this->actingAs($owner)->get($url)->assertOk()->assertSeeText('Générer le QR code à emporter');
        $response = $this->postJson("/api/v1/restaurants/{$restaurant->id}/qr-codes", ['type' => 'takeaway'])
            ->assertCreated()->assertJsonPath('data.type', 'takeaway')->assertJsonPath('data.table', null);
        $id = $response->json('data.id');
        $this->assertDatabaseHas('qr_codes', ['id' => $id, 'restaurant_id' => $restaurant->id, 'restaurant_table_id' => null, 'type' => 'takeaway', 'status' => 'active']);
        $this->assertDatabaseHas('qr_codes', ['id' => $tableQr->id, 'status' => 'active']);
        $this->get($url)->assertOk()->assertDontSeeText('Générer le QR code à emporter')
            ->assertSee('alt="QR code du menu à emporter à scanner"', false)
            ->assertSee("/qr-codes/{$id}/download?format=svg", false)
            ->assertSee("/qr-codes/{$id}/download?format=pdf", false);
        $this->get("/api/v1/restaurants/{$restaurant->id}/qr-codes/{$id}/download?format=svg&inline=1")
            ->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertHeader('Content-Disposition', 'inline')->assertSee('<svg', false);
        $this->getJson('/api/v1/public/qr-codes/'.$response->json('data.token'))
            ->assertOk()->assertJsonPath('data.type', 'takeaway')->assertJsonPath('data.table', null);
    }

    public function test_generating_new_table_qr_revokes_previous_code_and_public_route_resolves_context(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $restaurantTable = RestaurantTable::factory()->for($restaurant)->create(['label' => 'Table 12']);
        $oldQrCode = QrCode::factory()->for($restaurant)->create([
            'restaurant_table_id' => $restaurantTable->id,
            'type' => 'table',
        ]);

        $response = $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/qr-codes", [
            'type' => 'table',
            'restaurant_table_id' => $restaurantTable->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'table')
            ->assertJsonPath('data.table.label', 'Table 12');
        $token = $response->json('data.token');
        $this->assertSame(64, strlen($token));
        $this->assertDatabaseHas('qr_codes', ['id' => $oldQrCode->id, 'status' => 'revoked']);

        $this->getJson("/api/v1/public/qr-codes/{$token}")
            ->assertOk()
            ->assertJsonPath('data.restaurant.slug', $restaurant->slug)
            ->assertJsonPath('data.table.label', 'Table 12');
    }

    public function test_revoked_qr_code_is_not_publicly_resolvable(): void
    {
        $qrCode = QrCode::factory()->create(['status' => 'revoked', 'revoked_at' => now()]);

        $this->getJson("/api/v1/public/qr-codes/{$qrCode->token}")
            ->assertNotFound();
    }

    public function test_takeaway_qr_rejects_table_id_with_422(): void
    {
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        RestaurantMembership::factory()->owner()->for($restaurant)->for($owner)->create();
        $restaurantTable = RestaurantTable::factory()->for($restaurant)->create();

        $this->actingAs($owner)->postJson("/api/v1/restaurants/{$restaurant->id}/qr-codes", [
            'type' => 'takeaway',
            'restaurant_table_id' => $restaurantTable->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('restaurant_table_id');
    }

    public function test_browser_scanning_public_qr_code_redirects_to_client_menu(): void
    {
        $restaurant = Restaurant::factory()->create();
        $qrCode = QrCode::factory()->for($restaurant)->create();

        $this->get("/api/v1/public/qr-codes/{$qrCode->token}", [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        ])->assertRedirect("/?qr={$qrCode->token}");
    }

    public function test_short_qr_web_route_redirects_to_client_menu(): void
    {
        $this->get('/qr/some-token-value')
            ->assertRedirect('/?qr=some-token-value');
    }
}
