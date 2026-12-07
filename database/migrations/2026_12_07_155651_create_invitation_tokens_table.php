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
        Schema::create('invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        $previousTable = config('auth.passwords.users.table');
        if (is_string($previousTable) && $previousTable !== 'invitation_tokens' && Schema::hasTable($previousTable)) {
            DB::table('invitation_tokens')->insertUsing(
                ['email', 'token', 'created_at'],
                DB::table($previousTable)->select('email', 'token', 'created_at')
                    ->where('created_at', '>=', now()->subDays(7))
                    ->whereIn('email', DB::table('users')->whereNull('last_login_at')->select('email')),
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_tokens');
    }
};
