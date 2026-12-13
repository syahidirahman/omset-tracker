<?php

namespace App\Http\Controllers;

use App\Http\Requests\BulkDestroyOmsetRequest;
use App\Http\Requests\ExportOmsetRequest;
use App\Http\Requests\StoreOmsetRequest;
use App\Http\Requests\UpdateOmsetTargetRequest;
use App\Models\OmsetEntry;
use App\Models\OmsetTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OmsetController extends Controller
{
    /**
     * Allowed chart filter ranges.
     *
     * @var list<string>
     */
    public const ALLOWED_RANGES = ['7', '30', '90', 'all'];

    /**
     * Resolve and sanitize the requested chart range.
     */
    public static function resolveRange(?string $range): string
    {
        return in_array($range, self::ALLOWED_RANGES, true) ? $range : '30';
    }

    /**
     * Display the omset tracker dashboard.
     */
    public function index(Request $request): View
    {
        $range = self::resolveRange($request->query('range'));
        $query = OmsetEntry::query();

        if ($range !== 'all') {
            $days = (int) $range;
            $endDate = now()->toDateString();
            $startDate = now()->subDays($days - 1)->toDateString();
            $query->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate);
        }

        $entries = $query->orderBy('date')->get();
        $summary = $this->summarizeEntries($entries);
        $comparison = $this->buildComparison($range, $summary);
        $target = OmsetTarget::query()->first();
        $targetProgress = $this->buildTargetProgress($target);
        $users = User::query()->orderBy('name')->get(['id', 'name', 'email', 'created_at']);

        return view('omset.index', compact('entries', 'range', 'users', 'summary', 'comparison', 'target', 'targetProgress'));
    }

    /**
     * Store or update an omset entry for a specific date.
     */
    public function store(StoreOmsetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $entryDate = Carbon::parse($validated['date'])->toDateString();

        $existingEntry = OmsetEntry::query()->whereDate('date', $entryDate)->first();

        if ($existingEntry !== null) {
            $existingEntry->update(['omset' => $validated['omset']]);
            $message = 'Data omset pada tanggal tersebut berhasil diperbarui.';
        } else {
            OmsetEntry::create([
                'date' => $entryDate,
                'omset' => $validated['omset'],
            ]);
            $message = 'Data omset baru berhasil disimpan.';
        }

        $range = self::resolveRange($validated['range'] ?? null);

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', $message);
    }

    /**
     * Delete a recorded omset entry.
     */
    public function destroy(Request $request, OmsetEntry $entry): RedirectResponse
    {
        $entry->delete();

        $range = self::resolveRange($request->input('range'));

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', 'Data omset berhasil dihapus.');
    }

    /**
     * Bulk delete selected omset entries or all entries within the active range.
     */
    public function bulkDestroy(BulkDestroyOmsetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $range = self::resolveRange($validated['range'] ?? null);

        if ($validated['mode'] === 'selected') {
            $deleted = OmsetEntry::query()->whereIn('id', $validated['ids'])->delete();
        } else {
            $query = OmsetEntry::query();

            if ($range !== 'all') {
                $days = (int) $range;
                $endDate = now()->toDateString();
                $startDate = now()->subDays($days - 1)->toDateString();
                $query->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate);
            }

            $deleted = $query->delete();
        }

        if ($deleted === 0) {
            return redirect()
                ->route('omset.index', ['range' => $range])
                ->with('error', 'Tidak ada catatan omset yang dihapus.');
        }

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', "{$deleted} catatan omset berhasil dibersihkan.");
    }

    /**
     * Update daily and monthly revenue targets.
     */
    public function updateTargets(UpdateOmsetTargetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $payload = [
            'daily_target' => $validated['daily_target'] ?? null,
            'monthly_target' => $validated['monthly_target'] ?? null,
        ];

        $target = OmsetTarget::query()->first();

        if ($target !== null) {
            $target->update($payload);
        } else {
            OmsetTarget::create($payload);
        }

        $range = self::resolveRange($validated['range'] ?? null);

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', 'Target omset berhasil disimpan.');
    }

    /**
     * Return omset entries and summary metrics for PDF export by preset range or custom dates.
     */
    public function export(ExportOmsetRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = OmsetEntry::query();
        $exportRange = $validated['range'] ?? null;

        if ($exportRange !== null) {
            if ($exportRange === 'all') {
                $entries = $query->orderBy('date')->get();
                $startDate = $entries->first()?->date?->format('Y-m-d');
                $endDate = $entries->last()?->date?->format('Y-m-d');
            } else {
                $days = (int) $exportRange;
                $endDate = now()->toDateString();
                $startDate = now()->subDays($days - 1)->toDateString();
                $entries = $query
                    ->whereDate('date', '>=', $startDate)
                    ->whereDate('date', '<=', $endDate)
                    ->orderBy('date')
                    ->get();
            }
        } else {
            $startDate = Carbon::parse($validated['start_date'])->toDateString();
            $endDate = Carbon::parse($validated['end_date'])->toDateString();
            $entries = $query
                ->whereDate('date', '>=', $startDate)
                ->whereDate('date', '<=', $endDate)
                ->orderBy('date')
                ->get();
        }

        return response()->json([
            'range' => $exportRange,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'summary' => $this->summarizeEntries($entries),
            'entries' => $entries->map(fn (OmsetEntry $entry): array => [
                'date' => $entry->date->format('Y-m-d'),
                'omset' => (float) $entry->omset,
            ])->values(),
        ]);
    }

    /**
     * Compute aggregate revenue statistics for a collection of entries.
     *
     * @param  Collection<int, OmsetEntry>  $entries
     * @return array{total: float, average: float, count: int, peak_date: ?string, peak_omset: ?float}
     */
    private function summarizeEntries(Collection $entries): array
    {
        $count = $entries->count();
        $total = (float) $entries->sum('omset');
        $peakEntry = $entries->sortByDesc('omset')->first();

        return [
            'total' => round($total, 2),
            'average' => $count > 0 ? round($total / $count, 2) : 0.0,
            'count' => $count,
            'peak_date' => $peakEntry?->date?->format('Y-m-d'),
            'peak_omset' => $peakEntry !== null ? (float) $peakEntry->omset : null,
        ];
    }

    /**
     * Build period-over-period comparison metrics for bounded chart ranges.
     *
     * @param  array{total: float, average: float, count: int, peak_date: ?string, peak_omset: ?float}  $currentSummary
     * @return ?array{
     *     days: int,
     *     start_date: string,
     *     end_date: string,
     *     total: array{percent: ?float, direction: string, previous: float},
     *     average: array{percent: ?float, direction: string, previous: float}
     * }
     */
    private function buildComparison(string $range, array $currentSummary): ?array
    {
        if ($range === 'all') {
            return null;
        }

        $days = (int) $range;
        $prevEnd = now()->subDays($days)->toDateString();
        $prevStart = now()->subDays(($days * 2) - 1)->toDateString();

        $previousEntries = OmsetEntry::query()
            ->whereDate('date', '>=', $prevStart)
            ->whereDate('date', '<=', $prevEnd)
            ->get();

        $previousSummary = $this->summarizeEntries($previousEntries);

        return [
            'days' => $days,
            'start_date' => $prevStart,
            'end_date' => $prevEnd,
            'total' => $this->calculatePercentChange($currentSummary['total'], $previousSummary['total']),
            'average' => $this->calculatePercentChange($currentSummary['average'], $previousSummary['average']),
        ];
    }

    /**
     * Calculate percentage change between current and previous metric values.
     *
     * @return array{percent: ?float, direction: string, previous: float}
     */
    private function calculatePercentChange(float $current, float $previous): array
    {
        if ($previous <= 0.0) {
            return [
                'percent' => null,
                'direction' => $current > 0.0 ? 'new' : 'none',
                'previous' => 0.0,
            ];
        }

        $percent = round((($current - $previous) / $previous) * 100, 1);

        return [
            'percent' => $percent,
            'direction' => $percent > 0 ? 'up' : ($percent < 0 ? 'down' : 'flat'),
            'previous' => round($previous, 2),
        ];
    }

    /**
     * Compute progress metrics for daily and monthly revenue targets.
     *
     * @return array{
     *     daily: array{actual: float, target: ?float, percent: float, bar_percent: float, remaining: float, surplus: float, achieved: bool},
     *     monthly: array{actual: float, target: ?float, percent: float, bar_percent: float, remaining: float, surplus: float, achieved: bool}
     * }
     */
    private function buildTargetProgress(?OmsetTarget $target): array
    {
        $dailyActual = (float) (OmsetEntry::query()
            ->whereDate('date', now()->toDateString())
            ->value('omset') ?? 0.0);

        $monthlyActual = (float) OmsetEntry::query()
            ->whereDate('date', '>=', now()->startOfMonth()->toDateString())
            ->whereDate('date', '<=', now()->endOfMonth()->toDateString())
            ->sum('omset');

        $dailyTarget = $target?->daily_target !== null ? (float) $target->daily_target : null;
        $monthlyTarget = $target?->monthly_target !== null ? (float) $target->monthly_target : null;

        return [
            'daily' => $this->formatGoalProgress($dailyActual, $dailyTarget),
            'monthly' => $this->formatGoalProgress($monthlyActual, $monthlyTarget),
        ];
    }

    /**
     * Format progress metrics for a single target period.
     *
     * @return array{actual: float, target: ?float, percent: float, bar_percent: float, remaining: float, surplus: float, achieved: bool}
     */
    private function formatGoalProgress(float $actual, ?float $targetAmount): array
    {
        if ($targetAmount === null || $targetAmount <= 0.0) {
            return [
                'actual' => round($actual, 2),
                'target' => null,
                'percent' => 0.0,
                'bar_percent' => 0.0,
                'remaining' => 0.0,
                'surplus' => 0.0,
                'achieved' => false,
            ];
        }

        $percent = round(($actual / $targetAmount) * 100, 1);

        return [
            'actual' => round($actual, 2),
            'target' => round($targetAmount, 2),
            'percent' => $percent,
            'bar_percent' => min(100.0, $percent),
            'remaining' => max(0.0, round($targetAmount - $actual, 2)),
            'surplus' => max(0.0, round($actual - $targetAmount, 2)),
            'achieved' => $actual >= $targetAmount,
        ];
    }
}
