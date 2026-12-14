<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\AuditLog;
use App\Models\Candidate;
use App\Models\Election;
use App\Models\Participation;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    private function registerAuditTrail(): void
    {
        Election::created(fn (Election $e) => AuditLog::record('election.created', $e, 'Pemilihan dibuat: '.$e->title));

        Election::updated(function (Election $e) {
            $changes = collect($e->getChanges())->except('updated_at');

            if ($changes->isEmpty()) {
                return;
            }

            AuditLog::record('election.updated', $e, 'Pengaturan pemilihan diubah', [
                'perubahan' => $changes
                    ->map(fn ($new, $key) => ['dari' => $e->getRawOriginal($key), 'ke' => $new])
                    ->all(),
            ]);
        });

        Election::deleted(fn (Election $e) => AuditLog::record('election.deleted', null, 'Pemilihan draf dihapus: '.$e->title));

        Candidate::created(fn (Candidate $c) => AuditLog::record('candidate.created', $c->election, 'Kandidat ditambahkan: '.$c->name));

        Candidate::updated(function (Candidate $c) {
            $changes = collect($c->getChanges())->except(['updated_at', 'sort_order']);

            if ($changes->isNotEmpty()) {
                AuditLog::record('candidate.updated', $c->election, 'Kandidat diubah: '.$c->name, [
                    'kolom' => $changes->keys()->all(),
                ]);
            }
        });

        Candidate::deleted(fn (Candidate $c) => AuditLog::record('candidate.deleted', $c->election, 'Kandidat dihapus: '.$c->name));

        Participation::deleted(fn (Participation $p) => AuditLog::record(
            'dpt.removed',
            $p->election,
            'Pemilih dikeluarkan dari DPT: '.$p->voter?->name.' (NISN '.$p->voter?->identifier.')'
        ));

        Event::listen(Login::class, function (Login $event) {
            if ($event->guard === 'web') {
                AuditLog::create([
                    'user_id' => $event->user->getAuthIdentifier(),
                    'action' => 'auth.login',
                    'description' => 'Panitia masuk ke panel',
                    'ip_address' => request()->ip(),
                ]);
            }
        });

        Event::listen(Failed::class, function (Failed $event) {
            if ($event->guard === 'web') {
                AuditLog::create([
                    'action' => 'auth.failed',
                    'description' => 'Percobaan login panitia gagal: '.Str::limit((string) ($event->credentials['email'] ?? '-'), 80),
                    'ip_address' => request()->ip(),
                ]);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
        // URL::forceHttps($this->app->isProduction());
        URL::forceHttps(str_starts_with((string) config('app.url'), 'https://'));

        $this->registerAuditTrail();
    }
}
