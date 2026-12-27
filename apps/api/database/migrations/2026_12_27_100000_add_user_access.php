<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('invited_at')->nullable();     // until they accept
            $table->timestamp('deactivated_at')->nullable(); // can't log in
            $table->timestamp('last_active_at')->nullable();
        });

        DB::table('users')->update([
            'last_active_at' => DB::raw("(select max(last_used_at) from personal_access_tokens where tokenable_id = users.id and tokenable_type = 'App\\Models\\User')"),
        ]);

        // The same as password_reset_tokens, but these links last longer
        Schema::create('user_invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('project_invitations', function (Blueprint $table) {
            $table->string('role', 20)->default('member');
        });

        Schema::create('access_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_changes');
        Schema::table('project_invitations', fn (Blueprint $table) => $table->dropColumn('role'));
        Schema::dropIfExists('user_invitation_tokens');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['invited_at', 'deactivated_at', 'last_active_at']));
    }
};
