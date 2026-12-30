<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

class DashboardController extends Controller
{
    public function branch(Request $request): Response|RedirectResponse
    {
        if ($request->user()->isStaff()) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Dashboard', $this->overview($request, $request->user()->branch_id));
    }

    public function staff(Request $request): Response
    {
        $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', submitted_at)" : "date_format(submitted_at, '%Y-%m')";
        $trends = DB::table('requests')->where('submitted_at', '>=', now()->startOfMonth()->subMonths(11))
            ->selectRaw("$month as month, count(*) as count")->groupByRaw($month)->pluck('count', 'month');
        $months = collect(range(0, 11))->map(function (int $offset) use ($trends) {
            $month = now()->startOfMonth()->subMonths(11 - $offset)->format('Y-m');

            return ['month' => $month, 'count' => (int) ($trends[$month] ?? 0)];
        });
        $duration = DB::getDriverName() === 'sqlite'
            ? '(julianday(approved_at) - julianday(submitted_at)) * 24'
            : 'timestampdiff(second, submitted_at, approved_at) / 3600';
        $average = DB::table('requests')->whereNotNull('approved_at')->whereNotNull('submitted_at')
            ->selectRaw("avg($duration) as hours")->value('hours');

        return Inertia::render('Dashboard', $this->overview($request) + [
            'trends' => $months,
            'branches' => DB::table('requests')->join('branches', 'branches.id', '=', 'requests.branch_id')
                ->whereNotNull('submitted_at')->selectRaw('branches.name, count(*) as count')->groupBy('branches.id', 'branches.name')
                ->orderByDesc('count')->limit(10)->get(),
            'materials' => DB::table('request_items')->join('requests', 'requests.id', '=', 'request_items.request_id')
                ->whereNotNull('submitted_at')->selectRaw('material_name as name, unit, sum(requested_quantity) as quantity')
                ->groupBy('material_name', 'unit')->orderByDesc('quantity')->limit(8)->get(),
            'urgent' => $this->recent(DB::table('requests')->where('priority', 'URGENT')
                ->whereNotIn('status', ['DRAFT', 'COMPLETED', 'REJECTED', 'CANCELLED'])),
            'averageApprovalHours' => $average === null ? null : round((float) $average, 1),
        ]);
    }

    private function overview(Request $request, ?int $branchId = null): array
    {
        $scope = DB::table('requests')->when($branchId !== null,
            fn ($query) => $query->where('requests.branch_id', $branchId),
            fn ($query) => $query->whereNotNull('submitted_at')
        );
        $counts = (clone $scope)->selectRaw('status, count(*) as quantity')->groupBy('status')->pluck('quantity', 'status');

        return [
            'counts' => (object) $counts->all(),
            'recent' => $this->recent($scope),
            'notifications' => $request->user()->notifications()->limit(5)->get(),
        ];
    }

    private function recent(Builder $scope): Collection
    {
        return $scope->join('branches', 'branches.id', '=', 'requests.branch_id')
            ->select('requests.id', 'reference', 'status', 'priority', 'requested_by', 'submitted_at', 'requests.updated_at', 'branches.name as branch_name')
            ->selectSub(DB::table('request_items')->whereColumn('request_id', 'requests.id')->selectRaw('count(*)'), 'items_count')
            ->orderByDesc('requests.updated_at')->orderByDesc('requests.id')->limit(8)->get()->map(function (stdClass $row) {
                $row->submitted_at = $row->submitted_at ? Carbon::parse($row->submitted_at)->toIso8601String() : null;
                $row->updated_at = Carbon::parse($row->updated_at)->toIso8601String();
                $row->branch = ['name' => $row->branch_name];

                return $row;
            });
    }
}
