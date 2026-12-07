<div wire:poll.10s class="view-section space-y-6">
    @if (! $election)

    <div class="glass-card rounded-3xl p-8 text-center space-y-2">
        <h1 class="font-heading text-2xl font-extrabold text-slate-950">Belum ada pemilihan</h1>
        <p class="text-sm text-slate-700">Buat pemilihan pertama di menu Kelola Data.</p>
    </div>

    @else
    @php
    $s = $this->summary;
    $r = $this->results;
    $phase = $election->phase();
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $p = fn ($v) => number_format($v, 1, ',', '.');

    $sync = match ($phase) {
    'open' => ['LIVE SYNC', 'bg-emerald-100 text-emerald-950 border-emerald-300'],
    'upcoming' => ['BELUM DIBUKA', 'bg-amber-100 text-amber-950 border-amber-300'],
    default => ['DITUTUP', 'bg-slate-200 text-slate-800 border-slate-300'],
    };

    $pendingNote = match ($phase) {
    'open' => '◷ Menunggu hingga '.$election->ends_at?->format('H:i').' WIB',
    'upcoming' => '◷ Dibuka '.$election->starts_at?->translatedFormat('d M, H:i').' WIB',
    default => '◷ Pemilihan telah ditutup',
    };

    $matches = $s['ballots'] === $s['voted'];
    $btn = 'min-h-[44px] px-4 py-2.5 rounded-xl bg-white/90 hover:bg-white border shadow-sm text-sm font-semibold
    transition-all flex items-center justify-center gap-2 self-start sm:self-auto';
    @endphp

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-slate-950">Dashboard Panitia &amp; Real
                    Count</h1>
                <span class="px-2.5 py-0.5 text-xs font-bold border rounded-full {{ $sync[1] }}">{{ $sync[0] }}</span>
            </div>
            <p class="text-sm text-slate-700 mt-1">Pemantauan partisipasi pemilih dan rekapitulasi suara sah secara
                langsung.</p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            @if ($this->elections->count() > 1)
            <div>
                <label for="pilih-pemilihan" class="sr-only">Pilih pemilihan</label>
                <select id="pilih-pemilihan" wire:model.live="electionId"
                    class="w-full sm:w-auto min-h-[44px] px-3.5 py-2 rounded-xl bg-white/90 border border-slate-300 text-sm font-medium text-slate-900">
                    @foreach ($this->elections as $opt)
                    <option value="{{ $opt->id }}">{{ $opt->title }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            @if (auth('web')->user()->isAdmin() && $phase === 'open')
            <button type="button" wire:click="closeElection"
                wire:confirm="Tutup pemilihan sekarang? Pemungutan suara dihentikan dan pemilihan tidak dapat dibuka kembali."
                class="{{ $btn }} text-red-800 border-red-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span>Tutup Pemilihan</span>
            </button>
            @endif
        </div>
    </div>

    {{-- KPI --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <div class="glass-card rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Total DPT</span>
                <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-900 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </span>
            </div>
            <p class="font-heading text-3xl font-extrabold text-slate-950">{{ $n($s['total']) }}</p>
            <p class="text-xs text-slate-600">
                @if (count($s['cohorts']))
                Siswa aktif Kelas {{ collect($s['cohorts'])->pluck('label')->implode(', ') }}
                @else
                Terdaftar di pemilihan ini
                @endif
            </p>
        </div>

        <div class="glass-card rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Suara Masuk</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-900 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="font-heading text-3xl font-extrabold text-slate-950">{{ $n($s['voted']) }}</p>
                <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-emerald-100 text-emerald-950">{{
                    $p($s['votedPct']) }}%</span>
            </div>
            @if ($matches)
            <p class="text-xs text-emerald-900 font-medium">✓ Terverifikasi &amp; Sah</p>
            @else
            <p class="text-xs text-red-800 font-semibold">⚠ Jumlah surat suara ({{ $n($s['ballots']) }}) tidak sama
                dengan log</p>
            @endif
        </div>

        <div class="glass-card rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Belum Memilih</span>
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-900 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="flex items-baseline gap-2">
                <p class="font-heading text-3xl font-extrabold text-slate-950">{{ $n($s['pending']) }}</p>
                <span class="px-2 py-0.5 text-xs font-bold rounded-md bg-amber-100 text-amber-950">{{
                    $p($s['pendingPct']) }}%</span>
            </div>
            <p class="text-xs text-amber-950 font-medium">{{ $pendingNote }}</p>
        </div>

        <div class="glass-card rounded-2xl p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Status Server</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-900 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                    </svg>
                </span>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                <p class="font-heading text-2xl font-extrabold text-slate-950">Online</p>
            </div>
            <p class="text-xs text-slate-600">Sinkron otomatis • {{ now()->format('H:i:s') }} WIB</p>
        </div>
    </div>

    {{-- ANALITIK --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <div class="lg:col-span-7 glass-card rounded-3xl p-6 sm:p-7 flex flex-col justify-between space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="font-heading text-lg sm:text-xl font-bold text-slate-950">Perolehan Suara Real-Time</h2>
                    <p class="text-xs sm:text-sm text-slate-600">Grafik batang horizontal dengan label nilai langsung
                        untuk akurasi pembacaan.</p>
                </div>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-slate-100 text-slate-800 self-start">
                    Total Sah: <strong>{{ $r ? $n($r['total']) : '—' }}</strong>
                </span>
            </div>

            <div class="space-y-5">
                @if ($r)
                @foreach ($r['rows'] as $row)
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="px-2.5 py-1 rounded-lg font-heading font-extrabold text-xs {{ $row['badge'] }}">Paslon
                                {{ $row['number'] }}</span>
                            <span class="font-heading font-bold text-slate-950 text-sm sm:text-base">{{ $row['name']
                                }}</span>
                        </div>
                        <div class="text-right">
                            <span class="font-heading font-extrabold text-slate-950 text-base sm:text-lg">{{
                                $n($row['votes']) }}</span>
                            <span class="text-xs sm:text-sm font-semibold text-slate-600 ml-1">({{ $p($row['pct'])
                                }}%)</span>
                        </div>
                    </div>
                    <div class="w-full h-4 bg-slate-200/90 rounded-full overflow-hidden p-0.5" role="progressbar"
                        aria-valuenow="{{ $row['pct'] }}" aria-valuemin="0" aria-valuemax="100"
                        aria-label="Perolehan suara Paslon {{ $row['number'] }}">
                        <div class="h-full {{ $row['bar'] }} rounded-full transition-all duration-500"
                            style="width: {{ $row['pct'] }}%"></div>
                    </div>
                </div>
                @endforeach

                @if ($r['blank'] !== null)
                <div class="flex items-center justify-between gap-2 text-sm pt-1">
                    <span
                        class="px-2.5 py-1 rounded-lg font-heading font-extrabold text-xs bg-slate-100 text-slate-800">Suara
                        Kosong</span>
                    <span class="text-slate-700"><strong class="font-heading text-slate-950">{{ $n($r['blank'])
                            }}</strong> (tidak dihitung sah)</span>
                </div>
                @endif
                @else
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white/60 p-8 text-center space-y-2">
                    <div
                        class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 mx-auto flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <p class="font-heading font-bold text-slate-950">Hasil dirahasiakan selama pemungutan suara</p>
                    <p class="text-sm text-slate-600 leading-relaxed">Perolehan suara tampil otomatis setelah pemilihan
                        ditutup.</p>
                </div>
                @endif
            </div>

            <div
                class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                <span>Diperbarui otomatis setiap 10 detik</span>
                <span class="font-semibold text-blue-900">Dihitung dari surat suara anonim</span>
            </div>
        </div>

        <div class="lg:col-span-5 glass-card rounded-3xl p-6 sm:p-7 flex flex-col justify-between space-y-6">
            <div>
                <h2 class="font-heading text-lg sm:text-xl font-bold text-slate-950">Partisipasi per Angkatan</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Pantau tingkat kehadiran pemilih tiap jenjang kelas.
                </p>
            </div>

            <div class="space-y-5">
                @forelse ($s['cohorts'] as $c)
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-sm">
                        <span class="font-bold text-slate-900">Kelas {{ $c['label'] }} ({{ $n($c['total']) }}
                            Siswa)</span>
                        <span class="font-heading font-extrabold {{ $c['text'] }}">{{ $n($c['voted']) }} <span
                                class="text-xs font-semibold text-slate-600">({{ $p($c['pct']) }}%)</span></span>
                    </div>
                    <div class="w-full h-3 bg-slate-200/90 rounded-full overflow-hidden">
                        <div class="h-full {{ $c['bar'] }} rounded-full transition-all duration-500"
                            style="width: {{ $c['pct'] }}%"></div>
                    </div>
                </div>
                @empty
                <p class="text-sm text-slate-600">Belum ada data angkatan pada DPT.</p>
                @endforelse
            </div>

            @if ($phase === 'open' && $s['lowest'])
            <div
                class="p-3.5 rounded-2xl bg-amber-50/90 border border-amber-200/90 text-xs text-amber-950 leading-relaxed">
                <strong>Rekomendasi Panitia:</strong> Partisipasi <strong>Kelas {{ $s['lowest']['label'] }}</strong>
                paling rendah ({{ $p($s['lowest']['pct']) }}%). Kirim pengingat ke wali kelas {{ $s['lowest']['label']
                }} sebelum sesi berakhir.
            </div>
            @endif
        </div>
    </div>

    {{-- LOG PEMILIH --}}
    <div class="glass-card rounded-3xl p-6 sm:p-7 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-heading text-lg sm:text-xl font-bold text-slate-950">Log Kehadiran &amp; Status
                        Pemilih</h2>
                    <span class="px-2.5 py-0.5 text-xs font-semibold bg-blue-100 text-blue-950 rounded-full">Asas
                        Rahasia Terjaga</span>
                </div>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">Menampilkan status partisipasi tanpa menampilkan
                    kandidat yang dipilih.</p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative">
                    <label for="search-voter" class="sr-only">Cari NISN atau Nama</label>
                    <input type="text" id="search-voter" wire:model.live.debounce.300ms="search"
                        placeholder="Cari NISN atau Nama..."
                        class="w-full sm:w-56 min-h-[44px] pl-9 pr-4 py-2 rounded-xl bg-white/90 border border-slate-300 text-sm text-slate-900 placeholder:text-slate-500">
                    <svg class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2" fill="none"
                        stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                <div>
                    <label for="filter-status" class="sr-only">Filter Status Memilih</label>
                    <select id="filter-status" wire:model.live="status"
                        class="w-full sm:w-auto min-h-[44px] px-3.5 py-2 rounded-xl bg-white/90 border border-slate-300 text-sm font-medium text-slate-900">
                        <option value="all">Semua Status</option>
                        <option value="sudah">✓ Sudah Memilih</option>
                        <option value="belum">◷ Belum Memilih</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200/90 bg-white/75">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="border-b border-slate-200 bg-slate-100/80 text-xs font-bold uppercase tracking-wider text-slate-700">
                        <th class="py-3.5 px-4">NISN</th>
                        <th class="py-3.5 px-4">Nama Lengkap</th>
                        <th class="py-3.5 px-4">Kelas</th>
                        <th class="py-3.5 px-4">Waktu Aktivitas</th>
                        <th class="py-3.5 px-4">Status Hak Suara</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200/70 text-sm">
                    @forelse ($log as $row)
                    <tr wire:key="log-{{ $row->id }}" class="hover:bg-blue-50/40 transition-colors">
                        <td class="py-3.5 px-4 font-mono text-xs sm:text-sm text-slate-800">{{ $row->voter->identifier
                            }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-950">{{ $row->voter->name }}</td>
                        <td class="py-3.5 px-4 text-slate-700">{{ $row->voter->group_name }}</td>
                        <td class="py-3.5 px-4 text-slate-600 font-mono text-xs">{{ $row->voted_at ?
                            $row->voted_at->format('H:i').' WIB' : '—' }}</td>
                        <td class="py-3.5 px-4">
                            @if ($row->has_voted)
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-950 border border-emerald-300">
                                <span aria-hidden="true">✓</span> Sudah Memilih
                            </span>
                            @else
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-950 border border-amber-300">
                                <span aria-hidden="true">◷</span> Belum Memilih
                            </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-slate-600">Tidak ada data pemilih yang sesuai
                            dengan filter pencarian.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($log->hasPages())
        <div class="flex items-center justify-between gap-3 text-sm">
            <button type="button" wire:click="previousPage" @disabled($log->onFirstPage())
                class="min-h-[40px] px-4 rounded-xl bg-white/90 hover:bg-white border border-slate-300 font-semibold
                text-slate-800 disabled:opacity-50 transition-all">← Sebelumnya</button>
            <span class="text-xs text-slate-600">Halaman {{ $log->currentPage() }}</span>
            <button type="button" wire:click="nextPage" @disabled(! $log->hasMorePages())
                class="min-h-[40px] px-4 rounded-xl bg-white/90 hover:bg-white border border-slate-300 font-semibold
                text-slate-800 disabled:opacity-50 transition-all">Berikutnya →</button>
        </div>
        @endif
    </div>

    @endif
</div>