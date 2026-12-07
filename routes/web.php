<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cache;

use App\Models\Election;
use App\Enums\ElectionStatus;
use App\Livewire\ElectionPortal;

use App\Http\Middleware\EnsureVoterCanVote;
use App\Livewire\VoterLogin;
use App\Livewire\VotingBooth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Models\AuditLog;

use App\Livewire\CommitteeDashboard;

// Cetak Token kartu pemilih
Route::get('/cetak-token/{election}', function (Election $election) {
    abort_unless(auth()->user()?->isAdmin(), 403);

    $cards = Cache::get('token-cards:'.$election->id.':'.auth()->id());
    abort_if(blank($cards), 404, 'Daftar token sudah kedaluwarsa. Gunakan "Reset token" untuk membuat token baru.');

    AuditLog::record('token.cards_viewed', $election, 'Membuka halaman kartu token ('.count($cards).' kartu)');

    return view('admin.token-cards', compact('election', 'cards'));
})->name('token-cards');

Route::post('/cetak-token/{election}/hapus', function (Election $election) {
    abort_unless(auth()->user()?->isAdmin(), 403);

    Cache::forget('token-cards:'.$election->id.':'.auth()->id());

    return redirect('/admin');
})->name('token-cards.purge');

Route::get('/', function () {
    $elections = Election::where('status', '!=', ElectionStatus::Draft->value)
        ->latest('starts_at')->get();

    // Satu pemilihan saja: langsung ke portalnya
    if ($elections->count() === 1) {
        return redirect()->route('portal', $elections->first());
    }

    return view('home', compact('elections'));
})->name('home');

// Pemilihan portal
Route::get('/pemilihan/{election:slug}', ElectionPortal::class)->name('portal');

// Pemilih login & voting
Route::get('/pemilihan/{election:slug}/masuk', VoterLogin::class)->name('voter.login');

Route::get('/pemilihan/{election:slug}/bilik', VotingBooth::class)
    ->middleware(['auth:voter', EnsureVoterCanVote::class])
    ->name('booth');

Route::post('/pemilihan/{election:slug}/keluar', function (Request $request, Election $election) {
    Auth::guard('voter')->logout();
    $request->session()->regenerate();

    return redirect()->route('portal', $election);
})->name('voter.logout');

Route::get('/panitia', CommitteeDashboard::class)->middleware('auth')->name('committee');