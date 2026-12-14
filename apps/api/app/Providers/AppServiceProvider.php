<?php

namespace App\Providers;

use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The Nuxt app expects plain objects, not { data: ... } wrappers.
        JsonResource::withoutWrapping();

        Event::listen(MigrationsEnded::class, fn () => $this->enableRowLevelSecurity());
    }

    /**
     * Supabase serves every table in the `public` schema through its own
     * REST API, readable with the public "anon" key unless Row Level
     * Security is on. Turn it on for every table after each migration run.
     * Laravel connects as the tables' owner, which bypasses RLS, so the
     * app itself is unaffected. Runs on Postgres only (not SQLite tests).
     */
    private function enableRowLevelSecurity(): void
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'pgsql') {
            return;
        }

        $tables = $connection->select(
            "select tablename from pg_tables where schemaname = 'public' and rowsecurity = false"
        );

        foreach ($tables as $table) {
            $connection->statement(sprintf(
                'alter table %s enable row level security',
                $connection->getQueryGrammar()->wrapTable($table->tablename),
            ));
        }
    }
}
