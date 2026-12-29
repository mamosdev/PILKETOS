<?php

namespace App\Livewire;

use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\Participation;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CommitteeDashboard extends Component
{
    use WithPagination;

    private const BAR_PALETTE = [
        ['badge' => 'bg-blue-100 text-blue-950',   'bar' => 'bg-blue-600'],
        ['badge' => 'bg-emerald-100 text-emerald-950', 'bar' => 'bg-emerald-600'],
        ['badge' => 'bg-amber-100 text-amber-950',  'bar' => 'bg-amber-500'],
        ['badge' => 'bg-rose-100 text-rose-950',    'bar' => 'bg-rose-600'],
        ['badge' => 'bg-violet-100 text-violet-950','bar' => 'bg-violet-600'],
    ];

    private const COHORT_PALETTE = [
        ['bar' => 'bg-blue-800', 'text' => 'text-blue-900'],
        ['bar' => 'bg-indigo-600', 'text' => 'text-indigo-800'],
        ['bar' => 'bg-amber-500', 'text' => 'text-amber-800'],
    ];

    #[Url(as: 'pemilihan')]
    public ?int $electionId = null;

    public string $search = '';

    public string $status = 'all';

    // boot() jalan di setiap request, termasuk polling, jadi peran dicek terus
    public function boot(): void
    {
        abort_unless(auth('web')->user()?->isCommittee(), 403);
    }

    public function mount(): void
    {
        $this->electionId ??= Election::query()->latest('starts_at')->value('id');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingElectionId(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function elections()
    {
        return Election::query()->latest('starts_at')->get(['id', 'title']);
    }

    #[Computed]
    public function election(): ?Election
    {
        return $this->electionId
            ? Election::with('candidates')->find($this->electionId)
            : null;
    }

    #[Computed]
    public function summary(): array
    {
        $e = $this->election;

        $rows = $e->participations()
            ->join('voters', 'voters.id', '=', 'participations.voter_id')
            ->selectRaw('voters.cohort as cohort, count(*) as total, sum(participations.has_voted) as voted')
            ->groupBy('voters.cohort')
            ->get();

        $total = (int) $rows->sum('total');
        $voted = (int) $rows->sum('voted');
        $order = ['X', 'XI', 'XII'];

        $cohorts = $rows->filter(fn ($r) => filled($r->cohort))
            ->sortBy(fn ($r) => ($i = array_search($r->cohort, $order, true)) === false ? 99 : $i)
            ->values()
            ->map(fn ($r, $i) => [
                'label' => $r->cohort,
                'total' => (int) $r->total,
                'voted' => (int) $r->voted,
                'pct' => $r->total ? round($r->voted / $r->total * 100, 1) : 0,
            ] + (self::COHORT_PALETTE[$i] ?? ['bar' => 'bg-slate-600', 'text' => 'text-slate-800']));

        return [
            'total' => $total,
            'voted' => $voted,
            'pending' => $total - $voted,
            'votedPct' => $total ? round($voted / $total * 100, 1) : 0,
            'pendingPct' => $total ? round(($total - $voted) / $total * 100, 1) : 0,
            'ballots' => $e->ballots()->count(),
            'cohorts' => $cohorts->all(),
            'lowest' => $cohorts->count() > 1 ? $cohorts->sortBy('pct')->first() : null,
        ];
    }

    #[Computed]
    public function results(): ?array
    {
        $e = $this->election;

        if (! $e->resultsVisible()) {
            return null;
        }

        $counts = $e->ballots()
            ->whereNotNull('candidate_id')
            ->selectRaw('candidate_id, count(*) as total')
            ->groupBy('candidate_id')
            ->pluck('total', 'candidate_id');

        $total = (int) $counts->sum();

        $rows = $e->candidates->values()->map(function ($c) use ($counts, $total) {
            $votes = (int) ($counts[$c->id] ?? 0);
            $idx = max(0, ((int) $c->number) - 1);

            return [
                'number' => $c->number,
                'name' => $c->display_name,
                'votes' => $votes,
                'pct' => $total ? round($votes / $total * 100, 1) : 0,
            ] + self::BAR_PALETTE[$idx % count(self::BAR_PALETTE)];
        })->all();

        return [
            'total' => $total,
            'rows' => $rows,
            'blank' => $e->allow_blank_vote ? $e->ballots()->whereNull('candidate_id')->count() : null,
        ];
    }

    public function closeElection(): void
    {
        abort_unless(auth('web')->user()?->isAdmin(), 403);

        $e = $this->election;

        if ($e && $e->phase() === 'open') {
            $e->update(['status' => ElectionStatus::Closed]);
        }
    }

    private function logQuery(Election $election): Builder
    {
        $term = trim($this->search);

        return Participation::query()
            ->with('voter')
            ->join('voters', 'voters.id', '=', 'participations.voter_id')
            ->select('participations.*')
            ->where('participations.election_id', $election->id)
            ->when($this->status === 'sudah', fn ($q) => $q->where('participations.has_voted', true))
            ->when($this->status === 'belum', fn ($q) => $q->where('participations.has_voted', false))
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                $like = '%'.$term.'%';

                $w->where('voters.identifier', 'like', $like)
                    ->orWhere('voters.name', 'like', $like)
                    ->orWhere('voters.group_name', 'like', $like);
            }))
            ->orderByRaw('participations.voted_at is null')
            ->orderByDesc('participations.voted_at')
            ->orderBy('voters.name');
    }

    public function render()
    {
        $election = $this->election;

        return view('livewire.committee-dashboard', [
            'election' => $election,
            'log' => $election ? $this->logQuery($election)->simplePaginate(15) : null,
        ])->layout('components.layouts.app', [
            'title' => 'Dashboard Panitia',
            'subtitle' => $election?->organization,
            'countdownTarget' => $election && $election->phase() === 'open'
                ? $election->ends_at?->toIso8601String()
                : null,
        ]);
    }
}
