<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->boolean('is_occupied')->default(false);
        });

        DB::table('restaurant_tables')
            ->whereIn('id', DB::table('orders')
                ->select('restaurant_table_id')
                ->whereNotNull('restaurant_table_id')
                ->where(function ($query): void {
                    $query->whereIn('preparation_status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
                        ->orWhere(function ($query): void {
                            $query->where('payment_status', '!=', 'paid')
                                ->whereNotIn('preparation_status', ['cancelled', 'rejected']);
                        });
                }))
            ->update(['is_occupied' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->dropColumn('is_occupied');
        });
    }
};
