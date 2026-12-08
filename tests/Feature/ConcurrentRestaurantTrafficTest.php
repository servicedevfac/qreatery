<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Restaurant;
use App\Models\RestaurantMembership;
use App\Models\RestaurantTable;
use App\Models\User;
use App\RestaurantRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\Process;
use Tests\TestCase;

#[Group('load')]
class ConcurrentRestaurantTrafficTest extends TestCase
{
    public function test_ten_restaurants_and_fifty_concurrent_users_keep_orders_and_access_isolated(): void
    {
        if (getenv('QREATERY_RUN_LOAD_TESTS') !== '1') {
            $this->markTestSkipped('Opt-in load test: set QREATERY_RUN_LOAD_TESTS=1. Uses only a temporary SQLite database.');
        }

        $databaseFile = tempnam(sys_get_temp_dir(), 'qreatery-load-');
        $this->assertNotFalse($databaseFile);
        $database = [
            'driver' => 'sqlite', 'database' => $databaseFile, 'prefix' => '',
            'foreign_key_constraints' => true, 'busy_timeout' => 60000,
            'journal_mode' => 'WAL', 'transaction_mode' => 'IMMEDIATE',
        ];
        config(['database.default' => 'sqlite', 'database.connections.sqlite' => $database, 'hashing.bcrypt.rounds' => 12]);
        DB::purge('sqlite');

        try {
            $this->artisan('migrate', ['--force' => true, '--no-interaction' => true])->assertSuccessful();
            $password = 'LoadTestPassword2026!';
            $passwordHash = Hash::make($password, ['rounds' => 12]);
            $actors = [];
            $restaurants = [];
            $jobs = [];
            $roles = [RestaurantRole::Owner, RestaurantRole::Cashier, RestaurantRole::Kitchen, RestaurantRole::Waiter, RestaurantRole::Manager];

            for ($restaurantIndex = 0; $restaurantIndex < 10; $restaurantIndex++) {
                $restaurant = Restaurant::factory()->create(['slug' => 'load-restaurant-'.$restaurantIndex]);
                $restaurants[] = $restaurant;
                $product = Product::factory()->for($restaurant)->create(['price_minor' => 1000]);
                foreach ($roles as $roleIndex => $role) {
                    $user = User::factory()->create(['email' => "load-{$restaurantIndex}-{$roleIndex}@example.test", 'password' => $passwordHash]);
                    RestaurantMembership::factory()->for($restaurant)->for($user)->create([
                        'role' => $role, 'permissions' => $role->defaultPermissions(),
                    ]);
                    $actors[] = ['user_id' => $user->id, 'restaurant_id' => $restaurant->id, 'restaurant_index' => $restaurantIndex, 'token' => $user->createToken('isolated-load-test')->plainTextToken];
                    $table = RestaurantTable::factory()->for($restaurant)->create();
                    $qr = QrCode::factory()->for($restaurant)->create(['restaurant_table_id' => $table->id, 'type' => 'table']);
                    $jobs[] = [
                        'method' => 'POST', 'path' => "/api/v1/public/restaurants/{$restaurant->slug}/orders",
                        'data' => ['mode' => 'dine_in', 'qr_token' => $qr->token, 'items' => [['product_id' => $product->id, 'quantity' => 1]]],
                    ];
                }
            }

            $loginJobs = User::query()->get()->map(fn (User $user): array => [
                'method' => 'POST', 'path' => '/api/v1/auth/login', 'data' => ['email' => $user->email, 'password' => $password],
            ])->all();
            $report = [];
            $logins = $this->runConcurrent($loginJobs, $database, 'logins', $report);
            foreach ($logins as $index => $result) {
                $this->assertSame(200, $result['status'], json_encode($result));
                $this->assertSame($actors[$index]['user_id'], $result['id']);
                $actors[$index]['cookies'] = $result['cookies'];
            }

            $orders = $this->runConcurrent($jobs, $database, 'orders_distinct_tables', $report);
            foreach ($orders as $index => $result) {
                $this->assertSame(201, $result['status'], json_encode($result));
                $this->assertSame($actors[$index]['restaurant_id'], Order::findOrFail($result['id'])->restaurant_id);
            }
            $this->assertSame(50, Order::count());
            $this->assertSame(50, Order::query()->distinct()->count('number'));
            foreach ($restaurants as $restaurant) {
                $this->assertSame(5, $restaurant->orders()->count());
            }

            $this->assertSame(250, DB::table('notifications')->count());
            $restaurantsByUser = array_column($actors, 'restaurant_id', 'user_id');
            foreach (DB::table('notifications')->get() as $notification) {
                $data = json_decode($notification->data, true, 512, JSON_THROW_ON_ERROR);
                $this->assertSame($restaurantsByUser[$notification->notifiable_id], $data['restaurant_id']);
            }

            $menuJobs = array_map(fn (array $actor): array => [
                'method' => 'GET', 'path' => '/api/v1/public/restaurants/'.$restaurants[$actor['restaurant_index']]->slug.'/menu',
            ], $actors);
            $menus = $this->runConcurrent($menuJobs, $database, 'public_menus', $report);
            foreach ($menus as $index => $result) {
                $this->assertSame(200, $result['status'], json_encode($result));
                $this->assertSame($restaurants[$actors[$index]['restaurant_index']]->slug, $result['restaurant_slug']);
            }

            $ownOrderJobs = array_map(fn (array $actor): array => [
                'method' => 'GET', 'path' => '/api/v1/restaurants/'.$actor['restaurant_id'].'/orders', 'token' => $actor['token'],
            ], $actors);
            $lists = $this->runConcurrent($ownOrderJobs, $database, 'own_restaurant_orders', $report);
            foreach ($lists as $result) {
                $this->assertSame(200, $result['status'], json_encode($result));
                $this->assertSame(5, $result['data_count']);
            }

            $isolationJobs = array_map(fn (array $actor): array => [
                'method' => 'GET', 'path' => '/api/v1/restaurants/'.$restaurants[($actor['restaurant_index'] + 1) % 10]->id.'/orders',
                'token' => $actor['token'],
            ], $actors);
            $isolations = $this->runConcurrent($isolationJobs, $database, 'cross_restaurant_access', $report);
            foreach ($isolations as $result) {
                $this->assertSame(404, $result['status'], json_encode($result));
            }

            $restaurant = $restaurants[0];
            $table = RestaurantTable::factory()->for($restaurant)->create();
            $qr = QrCode::factory()->for($restaurant)->create(['restaurant_table_id' => $table->id, 'type' => 'table']);
            $job = ['method' => 'POST', 'path' => "/api/v1/public/restaurants/{$restaurant->slug}/orders", 'data' => [
                'mode' => 'dine_in', 'qr_token' => $qr->token, 'confirm_shared_table' => true,
                'items' => [['product_id' => $restaurant->products()->firstOrFail()->id, 'quantity' => 1]],
            ]];
            $contenders = $this->runConcurrent(array_fill(0, 10, $job), $database, 'same_table_race', $report);
            $this->assertSame(1, count(array_filter($contenders, fn (array $result): bool => $result['status'] === 201)));
            foreach ($contenders as $result) {
                $this->assertContains($result['status'], [201, 409, 422], json_encode($result));
            }
            $this->assertSame(1, $table->orders()->count());
            $this->assertTrue($table->fresh()->is_occupied);

            $paymentJobs = [];
            foreach ($actors as $actor) {
                $restaurant = $restaurants[$actor['restaurant_index']];
                $order = $restaurant->orders()->oldest('id')->firstOrFail();
                $paymentJobs[] = ['method' => 'POST', 'path' => "/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/payments", 'token' => $actors[$actor['restaurant_index'] * 5]['token'], 'data' => [
                    'amount_minor' => 400, 'method' => 'cash', 'idempotency_key' => 'load-payment-'.$restaurant->id,
                ]];
            }
            $payments = $this->runConcurrent($paymentJobs, $database, 'duplicate_payments', $report);
            $this->assertSame(10, DB::table('payments')->where('type', 'charge')->count());
            foreach ($payments as $index => $result) {
                $this->assertSame(201, $result['status'], json_encode($result));
                $this->assertSame($payments[(int) floor($index / 5) * 5]['id'], $result['id']);
            }

            $balanceJobs = [];
            foreach ($paymentJobs as $index => $job) {
                $job['data']['amount_minor'] = 600;
                $job['data']['idempotency_key'] = 'load-balance-'.$index;
                $balanceJobs[] = $job;
            }
            $balances = $this->runConcurrent($balanceJobs, $database, 'competing_balance_payments', $report);
            $this->assertSame(10, count(array_filter($balances, fn (array $result): bool => $result['status'] === 201)));
            foreach ($balances as $result) {
                $this->assertContains($result['status'], [201, 422], json_encode($result));
            }
            $this->assertSame(10000, (int) DB::table('payments')->where('type', 'charge')->sum('amount_minor'));

            $refundJobs = [];
            foreach ($actors as $actor) {
                $restaurant = $restaurants[$actor['restaurant_index']];
                $payment = $restaurant->payments()->where('idempotency_key', 'load-payment-'.$restaurant->id)->firstOrFail();
                $refundJobs[] = ['method' => 'POST', 'path' => "/api/v1/restaurants/{$restaurant->id}/payments/{$payment->id}/refunds", 'token' => $actors[$actor['restaurant_index'] * 5]['token'], 'data' => [
                    'amount_minor' => 200, 'reason' => 'Concurrent refund test', 'idempotency_key' => 'load-refund-'.$restaurant->id,
                ]];
            }
            $refunds = $this->runConcurrent($refundJobs, $database, 'duplicate_refunds', $report);
            foreach ($refunds as $index => $result) {
                $this->assertSame(201, $result['status'], json_encode($result));
                $this->assertSame($refunds[(int) floor($index / 5) * 5]['id'], $result['id']);
            }
            $this->assertSame(10, DB::table('payments')->where('type', 'refund')->count());

            $competingRefundJobs = [];
            foreach ($refundJobs as $index => $job) {
                $job['data']['idempotency_key'] = 'load-competing-refund-'.$index;
                $competingRefundJobs[] = $job;
            }
            $competingRefunds = $this->runConcurrent($competingRefundJobs, $database, 'competing_refunds', $report);
            $this->assertSame(10, count(array_filter($competingRefunds, fn (array $result): bool => $result['status'] === 201)));
            foreach ($competingRefunds as $result) {
                $this->assertContains($result['status'], [201, 422], json_encode($result));
            }
            $this->assertSame(4000, (int) DB::table('payments')->where('type', 'refund')->sum('amount_minor'));

            $collisionJobs = [];
            foreach ($actors as $index => $actor) {
                $restaurant = $restaurants[$actor['restaurant_index']];
                $order = $restaurant->orders()->oldest('id')->skip($index % 5)->firstOrFail();
                $collisionJobs[] = ['method' => 'POST', 'path' => "/api/v1/restaurants/{$restaurant->id}/orders/{$order->id}/payments", 'token' => $actors[$actor['restaurant_index'] * 5]['token'], 'data' => [
                    'amount_minor' => 200, 'method' => 'cash', 'idempotency_key' => 'cross-order-key-'.$restaurant->id,
                ]];
            }
            $collisions = $this->runConcurrent($collisionJobs, $database, 'same_key_different_orders', $report);
            $this->assertSame(10, count(array_filter($collisions, fn (array $result): bool => $result['status'] === 201)));
            foreach ($collisions as $result) {
                $this->assertContains($result['status'], [201, 422], json_encode($result));
            }
            $this->assertSame(12000, (int) DB::table('payments')->where('type', 'charge')->sum('amount_minor'));

            foreach ($restaurants as $restaurant) {
                Order::factory()->for($restaurant)->count(500)->create(['payment_status' => 'paid', 'preparation_status' => 'completed']);
            }
            $historyJobs = [];
            foreach ($actors as $index => $actor) {
                if (! in_array($index % 5, [0, 3, 4], true)) {
                    continue;
                }
                $historyJobs[] = ['method' => 'GET', 'path' => '/?view=restaurant&section=orders&restaurant='.$restaurants[$actor['restaurant_index']]->slug, 'cookies' => $actor['cookies'], 'accept' => 'text/html'];
            }
            $history = $this->runConcurrent($historyJobs, $database, 'history_page_500_orders_per_restaurant', $report);
            foreach ($history as $result) {
                $this->assertSame(200, $result['status'], json_encode($result));
                $this->assertSame(25, $result['html_order_rows']);
            }

            fwrite(STDERR, PHP_EOL.'LOAD_REPORT '.json_encode(['engine' => 'temporary_sqlite_wal_immediate', 'http_kernel_without_network' => true, 'restaurants' => 10, 'users' => 50, 'bcrypt_rounds' => 12, 'external_broadcast_disabled' => true, 'stages' => $report], JSON_UNESCAPED_SLASHES).PHP_EOL);
        } finally {
            DB::disconnect('sqlite');
            foreach ([$databaseFile.'-wal', $databaseFile.'-shm', $databaseFile] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    /**
     * @param  list<array{method: string, path: string, data?: array<string, mixed>, token?: string, cookies?: array<string, string>, accept?: string}>  $jobs
     * @param  array<string, mixed>  $database
     * @param  array<string, mixed>  $report
     * @return list<array<string, mixed>>
     */
    private function runConcurrent(array $jobs, array $database, string $stage, array &$report): array
    {
        $barrier = tempnam(sys_get_temp_dir(), 'qreatery-barrier-');
        $this->assertNotFalse($barrier);
        unlink($barrier);
        $processes = [];
        $worker = <<<'PHP'
require getcwd().'/vendor/autoload.php';
$job = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app = require getcwd().'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$app['env'] = 'testing';
config([
    'app.debug' => false, 'app.key' => $job['key'], 'app.url' => 'http://localhost',
    'database.default' => 'sqlite', 'database.connections.sqlite' => $job['database'],
    'session.driver' => 'database', 'cache.default' => 'array', 'mail.default' => 'array',
    'broadcasting.default' => 'null', 'queue.default' => 'sync', 'hashing.bcrypt.rounds' => 12,
]);
Illuminate\Support\Facades\DB::purge('sqlite');
echo "READY\n";
flush();
$waitUntil = microtime(true) + 90;
while (!is_file($job['barrier'])) {
    if (microtime(true) > $waitUntil) { exit(2); }
    usleep(10000);
}
$server = ['HTTP_ACCEPT' => $job['accept'] ?? 'application/json', 'CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '127.0.0.1'];
if (!empty($job['token'])) { $server['HTTP_AUTHORIZATION'] = 'Bearer '.$job['token']; }
$request = Illuminate\Http\Request::create('http://localhost'.$job['path'], $job['method'], [], $job['cookies'] ?? [], [], $server, json_encode($job['data'] ?? []));
$start = microtime(true);
$response = $kernel->handle($request);
$end = microtime(true);
$body = json_decode($response->getContent(), true);
$cookies = [];
foreach ($response->headers->getCookies() as $cookie) { $cookies[$cookie->getName()] = $cookie->getValue(); }
echo json_encode(['status' => $response->getStatusCode(), 'id' => $body['data']['id'] ?? null, 'cookies' => $cookies, 'restaurant_slug' => $body['data']['restaurant']['slug'] ?? null, 'data_count' => is_array($body['data'] ?? null) ? count($body['data']) : null, 'html_order_rows' => substr_count($response->getContent(), 'class="order-row '), 'message' => $body['message'] ?? null, 'started' => $start, 'finished' => $end, 'ms' => ($end - $start) * 1000], JSON_THROW_ON_ERROR);
$kernel->terminate($request, $response);
PHP;
        try {
            foreach ($jobs as $job) {
                $process = new Process([PHP_BINARY, '-r', $worker], base_path(), timeout: 150);
                $process->setInput(json_encode([...$job, 'database' => $database, 'barrier' => $barrier, 'key' => config('app.key')], JSON_THROW_ON_ERROR));
                $process->start();
                $processes[] = $process;
            }
            $deadline = microtime(true) + 90;
            do {
                $ready = 0;
                foreach ($processes as $process) {
                    $process->isRunning();
                    if (str_starts_with($process->getOutput(), "READY\n")) {
                        $ready++;
                    } elseif (! $process->isRunning()) {
                        $this->fail('Load worker failed to boot: '.$process->getErrorOutput().$process->getOutput());
                    }
                }
                if ($ready === count($processes)) {
                    break;
                }
                if (microtime(true) >= $deadline) {
                    $this->fail('Load workers did not become ready.');
                }
                usleep(10000);
            } while (true);
            file_put_contents($barrier, 'start');
            $results = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
                $results[] = json_decode(substr($process->getOutput(), strlen("READY\n")), true, 512, JSON_THROW_ON_ERROR);
            }
            $times = array_column($results, 'ms');
            sort($times);
            $events = [];
            foreach ($results as $result) {
                $events[] = [$result['started'], 1];
                $events[] = [$result['finished'], -1];
            }
            usort($events, fn (array $first, array $second): int => $first[0] <=> $second[0] ?: $first[1] <=> $second[1]);
            $active = $peak = 0;
            foreach ($events as [, $change]) {
                $active += $change;
                $peak = max($peak, $active);
            }
            $this->assertGreaterThan(1, $peak, 'Requests did not actually overlap.');
            $report[$stage] = ['requests' => count($results), 'peak_concurrent_requests' => $peak, 'p50_ms' => round($times[(int) floor(count($times) * .5)], 1), 'p95_ms' => round($times[(int) ceil(count($times) * .95) - 1], 1), 'max_ms' => round(max($times), 1), 'statuses' => array_count_values(array_column($results, 'status'))];
            fwrite(STDERR, PHP_EOL.'LOAD_STAGE '.$stage.' '.json_encode($report[$stage], JSON_THROW_ON_ERROR).PHP_EOL);

            return $results;
        } finally {
            foreach ($processes as $process) {
                if ($process->isRunning()) {
                    $process->stop();
                }
            }
            if (is_file($barrier)) {
                unlink($barrier);
            }
        }
    }
}
