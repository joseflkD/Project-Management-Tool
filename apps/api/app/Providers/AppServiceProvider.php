<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\Messages\MailMessage;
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

        // Password reset emails link to the web app's page, not the API
        ResetPassword::toMailUsing(fn (object $user, string $token) => $this->passwordResetMail($user, $token));
    }

    private function passwordResetMail(object $user, string $token): MailMessage
    {
        $url = config('app.frontend_url').'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]);
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Reset your Tasklane password')
            ->greeting('Reset your password')
            ->line('Someone asked to reset the password for the Tasklane account '.$user->email.'.')
            ->action('Choose a new password', $url)
            ->line("The link works once, for {$minutes} minutes. Setting a new password logs you out everywhere else.")
            ->line("If you didn't ask for this, you can ignore this email. Your password stays the same.");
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
