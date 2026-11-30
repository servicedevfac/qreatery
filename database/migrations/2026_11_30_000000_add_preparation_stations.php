<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('preparation_station', 20)->default('kitchen')->after('description');
            $table->index(['restaurant_id', 'preparation_station']);
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('preparation_station', 20)->default('kitchen')->after('variant_name');
            $table->index(['order_id', 'preparation_station']);
        });

        Schema::create('order_preparation_stations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('station', 20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'station']);
            $table->index(['station', 'status']);
        });

        DB::table('categories')
            ->where(function ($query): void {
                $query->whereRaw('LOWER(name) LIKE ?', ['%boisson%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%drink%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%cocktail%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%bar%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%jus%']);
            })
            ->update(['preparation_station' => 'bar']);

        DB::table('order_items')->orderBy('id')->chunkById(200, function ($items): void {
            foreach ($items as $item) {
                $station = DB::table('products')
                    ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                    ->where('products.id', $item->product_id)
                    ->value('categories.preparation_station') ?? 'kitchen';

                DB::table('order_items')->where('id', $item->id)->update(['preparation_station' => $station]);
            }
        });

        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders): void {
            foreach ($orders as $order) {
                $stations = DB::table('order_items')->where('order_id', $order->id)->pluck('preparation_station')->unique();
                foreach ($stations as $station) {
                    DB::table('order_preparation_stations')->insertOrIgnore([
                        'order_id' => $order->id,
                        'station' => $station,
                        'status' => $order->preparation_status,
                        'accepted_at' => $order->accepted_at,
                        'started_at' => in_array($order->preparation_status, ['preparing', 'ready', 'served', 'completed'], true) ? $order->updated_at : null,
                        'ready_at' => $order->ready_at,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_preparation_stations');
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropIndex(['order_id', 'preparation_station']);
            $table->dropColumn('preparation_station');
        });
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex(['restaurant_id', 'preparation_station']);
            $table->dropColumn('preparation_station');
        });
    }
};
