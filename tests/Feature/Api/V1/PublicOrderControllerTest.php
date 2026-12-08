<?php

namespace Tests\Feature\Api\V1;

use App\Actions\CreateOrderAction;
use App\Events\OrderCreated;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\QrCode;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PublicOrderControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_takeaway_qr_creates_an_order_without_a_table_and_cannot_be_used_for_dine_in(): void
    {
        Event::fake([OrderCreated::class]);
        $restaurant = Restaurant::factory()->create(['settings' => ['order_modes' => ['dine_in', 'takeaway']]]);
        $qr = QrCode::factory()->for($restaurant)->create(['type' => 'takeaway', 'restaurant_table_id' => null]);
        $product = Product::factory()->for($restaurant)->create();
        $payload = ['mode' => 'takeaway', 'qr_token' => $qr->token, 'items' => [['product_id' => $product->id, 'quantity' => 1]]];
        $url = '/api/v1/public/restaurants/'.$restaurant->slug.'/orders';

        $response = $this->postJson($url, $payload)->assertCreated()->assertJsonPath('data.mode', 'takeaway')->assertJsonPath('data.table', null);
        $this->assertDatabaseHas('orders', ['id' => $response->json('data.id'), 'mode' => 'takeaway', 'restaurant_table_id' => null]);
        $this->postJson($url, [...$payload, 'mode' => 'dine_in'])->assertUnprocessable()->assertJsonValidationErrors('qr_token');
        Event::assertDispatchedTimes(OrderCreated::class, 1);
    }

    public function test_public_order_recalculates_totals_and_preserves_item_snapshot(): void
    {
        Event::fake([OrderCreated::class]);
        $restaurant = Restaurant::factory()->create([
            'slug' => 'maquis-order',
            'settings' => ['order_modes' => ['dine_in'], 'tax_rate' => 10, 'service_fee_minor' => 500],
        ]);
        $restaurantTable = RestaurantTable::factory()->for($restaurant)->create();
        $qrCode = QrCode::factory()->for($restaurant)->create([
            'restaurant_table_id' => $restaurantTable->id,
            'type' => 'table',
        ]);
        $product = Product::factory()->for($restaurant)->create(['name' => 'Poulet braisé', 'price_minor' => 5000]);
        $variant = ProductVariant::factory()->for($product)->create(['name' => 'Grand', 'price_delta_minor' => 1000, 'is_active' => true]);
        $optionGroup = OptionGroup::factory()->for($restaurant)->create(['minimum_selections' => 1, 'maximum_selections' => 1]);
        $option = Option::factory()->for($optionGroup)->create(['name' => 'Frites', 'price_delta_minor' => 500]);
        $product->optionGroups()->attach($optionGroup);

        $response = $this->postJson('/api/v1/public/restaurants/maquis-order/orders', [
            'mode' => 'dine_in',
            'qr_token' => $qrCode->token,
            'total_minor' => 1,
            'items' => [[
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'option_ids' => [$option->id],
                'quantity' => 2,
                'instructions' => 'Sans piment',
            ]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.subtotal_minor', 13000)
            ->assertJsonPath('data.tax_minor', 1300)
            ->assertJsonPath('data.service_fee_minor', 500)
            ->assertJsonPath('data.total_minor', 14800)
            ->assertJsonPath('data.items.0.product_name', 'Poulet braisé')
            ->assertJsonPath('data.items.0.variant_name', 'Grand')
            ->assertJsonPath('data.items.0.options.0.option_name', 'Frites');

        $trackingToken = $response->json('data.tracking_token');
        $this->assertTrue($restaurantTable->fresh()->is_occupied);
        $this->assertSame(64, strlen($trackingToken));
        $this->assertDatabaseHas('orders', ['restaurant_id' => $restaurant->id, 'total_minor' => 14800]);
        $this->assertDatabaseHas('order_items', ['product_name' => 'Poulet braisé', 'unit_price_minor' => 6500, 'quantity' => 2]);
        $this->assertDatabaseHas('order_status_histories', ['from_status' => null, 'to_status' => 'pending']);
        Event::assertDispatched(OrderCreated::class, fn (OrderCreated $event): bool => $event->order->id === $response->json('data.id'));

        $product->update(['name' => 'Nouveau nom', 'price_minor' => 9999]);
        $this->getJson("/api/v1/public/orders/{$trackingToken}")
            ->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Poulet braisé')
            ->assertJsonPath('data.items.0.unit_price_minor', 6500);
    }

    public function test_unavailable_product_returns_422_without_creating_order(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'indisponible']);
        $product = Product::factory()->for($restaurant)->create(['is_available' => false]);

        $this->postJson('/api/v1/public/restaurants/indisponible/orders', [
            'mode' => 'takeaway',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.product_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_product_from_another_restaurant_returns_422(): void
    {
        $restaurant = Restaurant::factory()->create(['slug' => 'restaurant-a']);
        $foreignProduct = Product::factory()->create();

        $this->postJson('/api/v1/public/restaurants/restaurant-a/orders', [
            'mode' => 'takeaway',
            'items' => [['product_id' => $foreignProduct->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_public_order_accepts_short_qr_token(): void
    {
        $restaurant = Restaurant::factory()->create([
            'slug' => 'short-token-resto',
            'settings' => ['order_modes' => ['dine_in']],
        ]);
        $table = RestaurantTable::factory()->for($restaurant)->create();
        $qrCode = QrCode::factory()->for($restaurant)->create([
            'restaurant_table_id' => $table->id,
            'type' => 'table',
            'token' => 'qr-repos-table-1',
        ]);
        $product = Product::factory()->for($restaurant)->create(['price_minor' => 1000]);

        $this->postJson('/api/v1/public/restaurants/short-token-resto/orders', [
            'mode' => 'dine_in',
            'qr_token' => $qrCode->token,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();
    }

    public function test_second_order_on_a_table_with_an_active_order_asks_for_confirmation(): void
    {
        Event::fake([OrderCreated::class]);
        [$qrCode, $product] = $this->tableContext('table-occupee');
        $order = fn (array $extra = []) => $this->postJson('/api/v1/public/restaurants/table-occupee/orders', [
            'mode' => 'dine_in',
            'qr_token' => $qrCode->token,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ...$extra,
        ]);

        $order()->assertCreated();
        $qrCode->restaurant->orders()->update(['payment_status' => 'paid']);

        $order()
            ->assertStatus(409)
            ->assertJsonPath('code', 'table_has_active_order')
            ->assertJsonPath('active_orders_count', 1)
            ->assertJsonPath('message', 'Cette table a déjà une commande en cours. Voulez-vous passer une nouvelle commande en plus ?');
        $this->assertSame(1, $qrCode->restaurant->orders()->count());

        $order(['confirm_shared_table' => true])->assertCreated();
        $this->assertSame(2, $qrCode->restaurant->orders()->count());
    }

    public function test_table_whose_orders_are_finished_takes_a_new_order_without_warning(): void
    {
        Event::fake([OrderCreated::class]);
        [$qrCode, $product] = $this->tableContext('table-liberee');
        $payload = [
            'mode' => 'dine_in',
            'qr_token' => $qrCode->token,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $this->postJson('/api/v1/public/restaurants/table-liberee/orders', $payload)->assertCreated();
        $qrCode->restaurant->orders()->update(['preparation_status' => 'completed', 'payment_status' => 'paid']);

        $this->postJson('/api/v1/public/restaurants/table-liberee/orders', $payload)->assertCreated();
    }

    public function test_unpaid_or_partially_paid_order_blocks_new_orders_even_when_confirmed_or_completed(): void
    {
        Event::fake([OrderCreated::class]);
        [$qrCode, $product] = $this->tableContext('table-impayee');
        $payload = ['mode' => 'dine_in', 'qr_token' => $qrCode->token, 'items' => [['product_id' => $product->id, 'quantity' => 1]]];
        $this->postJson('/api/v1/public/restaurants/table-impayee/orders', $payload)->assertCreated();

        foreach (['unpaid', 'partially_paid'] as $paymentStatus) {
            $qrCode->restaurant->orders()->update(['payment_status' => $paymentStatus, 'preparation_status' => 'completed']);
            $this->postJson('/api/v1/public/restaurants/table-impayee/orders', [...$payload, 'confirm_shared_table' => true])
                ->assertConflict()->assertJsonPath('code', 'table_has_unpaid_order')->assertJsonPath('unpaid_orders_count', 1);
            $this->assertSame(1, $qrCode->restaurant->orders()->count());
        }
    }

    public function test_order_creation_itself_rechecks_unpaid_orders_under_the_table_lock(): void
    {
        Event::fake([OrderCreated::class]);
        [$qrCode, $product] = $this->tableContext('table-verrouillee');
        $payload = ['mode' => 'dine_in', 'qr_token' => $qrCode->token, 'items' => [['product_id' => $product->id, 'quantity' => 1]]];
        $action = app(CreateOrderAction::class);
        $action->handle($qrCode->restaurant, $payload);

        try {
            $action->handle($qrCode->restaurant, $payload);
            $this->fail('Une seconde commande impayée ne doit pas être créée.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('qr_token', $exception->errors());
        }
        $this->assertSame(1, $qrCode->restaurant->orders()->count());
    }

    /** @return array{QrCode, Product} */
    private function tableContext(string $slug): array
    {
        $restaurant = Restaurant::factory()->create([
            'slug' => $slug,
            'settings' => ['order_modes' => ['dine_in', 'takeaway']],
        ]);
        $table = RestaurantTable::factory()->for($restaurant)->create();
        $qrCode = QrCode::factory()->for($restaurant)->create([
            'restaurant_table_id' => $table->id,
            'type' => 'table',
        ]);
        $product = Product::factory()->for($restaurant)->create(['price_minor' => 1000]);

        return [$qrCode, $product];
    }
}
