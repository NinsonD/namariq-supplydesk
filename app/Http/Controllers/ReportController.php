<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use App\Services\SpreadsheetExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ReportController extends Controller
{
    private const REPORTS = [
        'monthly' => 'Monthly request summary',
        'branches' => 'Branch request summary',
        'branch_materials' => 'Branch material requests',
        'requested' => 'Quantities requested',
        'approved' => 'Quantities approved',
        'dispatched' => 'Quantities dispatched',
        'received' => 'Quantities acknowledged',
        'pending' => 'Pending approvals',
        'outstanding' => 'Outstanding dispatches',
        'rejected' => 'Rejected requests',
        'turnaround' => 'Approval turnaround',
        'discrepancies' => 'Delivery discrepancies',
    ];

    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'report' => [Rule::in(array_keys(self::REPORTS))],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'material_id' => ['nullable', 'integer', 'exists:materials,id'],
            'status' => ['nullable', Rule::in(['PENDING', 'APPROVED', 'PARTIALLY_APPROVED', 'PREPARING', 'PARTIALLY_DISPATCHED', 'DISPATCHED', 'DELIVERY_ISSUE', 'COMPLETED', 'REJECTED', 'CANCELLED'])],
            'priority' => ['nullable', 'string', 'max:24'],
            'format' => ['nullable', Rule::in(['pdf', 'xlsx'])],
        ]);
        $report = $filters['report'] ?? 'monthly';
        [$columns, $query] = $this->report($report, $filters);
        $format = $filters['format'] ?? null;
        $limit = $format === 'xlsx' ? 50000 : 2000;
        $integerColumns = match ($report) {
            'monthly', 'branches' => [1],
            'branch_materials' => [3],
            'requested', 'approved', 'dispatched', 'received' => [2],
            'outstanding' => [4],
            'discrepancies' => [4, 5],
            default => [],
        };
        $rows = $query->limit($limit + 1)->get()->map(function ($row) use ($integerColumns, $report) {
            $values = array_values((array) $row);
            foreach ($integerColumns as $index) {
                $values[$index] = (int) $values[$index];
            }
            if ($report === 'turnaround') {
                $values[4] = (float) $values[4];
            }

            return $values;
        });
        $truncated = $rows->count() > $limit;
        if ($format && $truncated) {
            throw ValidationException::withMessages(['format' => 'Narrow the report filters before exporting.']);
        }
        $title = self::REPORTS[$report];

        if ($format === 'pdf') {
            return Pdf::loadView('pdf.report', compact('title', 'columns', 'rows'))->setPaper('a4', 'landscape')->download("supplydesk-$report.pdf");
        }

        if ($format === 'xlsx') {
            return app(SpreadsheetExport::class)->download("supplydesk-$report", $title, $columns, $rows);
        }

        return Inertia::render('Reports', [
            'filters' => $filters + ['report' => $report],
            'reportTypes' => self::REPORTS,
            'columns' => $columns,
            'rows' => $rows->take($limit)->values(),
            'truncated' => $truncated,
            'branches' => Branch::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'materials' => Material::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function report(string $report, array $filters): array
    {
        $base = DB::table('requests as r')->join('branches as b', 'b.id', '=', 'r.branch_id')->whereNotNull('r.submitted_at');
        foreach (['branch_id', 'status', 'priority'] as $field) {
            if (isset($filters[$field])) {
                $base->where('r.'.$field, $filters[$field]);
            }
        }
        if (isset($filters['start_date'])) {
            $base->where('r.submitted_at', '>=', $filters['start_date'].' 00:00:00');
        }
        if (isset($filters['end_date'])) {
            $base->where('r.submitted_at', '<=', $filters['end_date'].' 23:59:59');
        }
        $filterItems = function (Builder $items, string $alias) use ($filters) {
            foreach (['category_id', 'material_id'] as $field) {
                if (isset($filters[$field])) {
                    $items->where("$alias.$field", $filters[$field]);
                }
            }
        };
        if (isset($filters['material_id']) || isset($filters['category_id'])) {
            $base->whereExists(function (Builder $query) use ($filterItems) {
                $query->selectRaw('1')->from('request_items as match_item')->whereColumn('match_item.request_id', 'r.id');
                $filterItems($query, 'match_item');
            });
        }
        $sent = DB::table('dispatch_items')->selectRaw('request_item_id, sum(quantity) as quantity')->groupBy('request_item_id');
        $received = DB::table('receipt_items as ri')->join('dispatch_items as di', 'di.id', '=', 'ri.dispatch_item_id')
            ->selectRaw('di.request_item_id, sum(ri.received_quantity) as quantity')->groupBy('di.request_item_id');
        $items = (clone $base)->join('request_items as i', 'i.request_id', '=', 'r.id');
        $filterItems($items, 'i');
        $month = DB::getDriverName() === 'sqlite' ? "strftime('%Y-%m', r.submitted_at)" : "date_format(r.submitted_at, '%Y-%m')";
        $duration = DB::getDriverName() === 'sqlite'
            ? '(julianday(r.approved_at) - julianday(r.submitted_at)) * 24'
            : 'timestampdiff(second, r.submitted_at, r.approved_at) / 3600';
        $day = static fn (string $column) => DB::getDriverName() === 'sqlite'
            ? "strftime('%d-%m-%Y', $column)"
            : "date_format($column, '%d-%m-%Y')";

        return match ($report) {
            'monthly' => [['Month', 'Requests'], $base->selectRaw("$month as month, count(*) as total")->groupByRaw($month)->orderByDesc('month')],
            'branches' => [['Branch', 'Requests'], $base->selectRaw('b.name, count(*) as total')->groupBy('b.id', 'b.name')->orderBy('b.name')],
            'branch_materials' => [['Branch', 'Material', 'Unit', 'Requested'], $items->selectRaw('b.name, i.material_name, i.unit, sum(i.requested_quantity) as quantity')
                ->groupBy('b.id', 'b.name', 'i.material_name', 'i.unit')->orderBy('b.name')->orderBy('i.material_name')->orderBy('i.unit')],
            'requested', 'approved', 'dispatched', 'received' => $this->quantities($report, $items, $sent, $received),
            'outstanding' => [['Reference', 'Branch', 'Material', 'Unit', 'Still to dispatch'], $items->leftJoinSub($sent, 'sent', 'sent.request_item_id', '=', 'i.id')
                ->whereRaw('i.approved_quantity > coalesce(sent.quantity, 0) + coalesce(i.closed_quantity, 0)')
                ->selectRaw('r.reference, b.name, i.material_name, i.unit, i.approved_quantity - coalesce(sent.quantity, 0) - coalesce(i.closed_quantity, 0) as outstanding')
                ->orderBy('r.reference')->orderBy('i.id')],
            'pending', 'rejected' => [['Reference', 'Branch', 'Requested by', 'Submitted', 'Priority'],
                $base->where('r.status', $report === 'pending' ? 'PENDING' : 'REJECTED')
                    ->selectRaw('r.reference, b.name, r.requested_by, '.$day('r.submitted_at').' as submitted, r.priority')->orderByDesc('r.submitted_at')->orderByDesc('r.id')],
            'turnaround' => [['Reference', 'Branch', 'Submitted', 'Approved', 'Hours'], $base->whereNotNull('r.approved_at')
                ->selectRaw('r.reference, b.name, '.$day('r.submitted_at').' as submitted, '.$day('r.approved_at')." as approved, round($duration, 2) as hours")
                ->orderByDesc('r.approved_at')->orderByDesc('r.id')],
            'discrepancies' => [['Reference', 'Branch', 'Material', 'Unit', 'Damaged', 'Missing', 'Issue status'], $items
                ->join('dispatch_items as di', 'di.request_item_id', '=', 'i.id')->join('receipt_items as ri', 'ri.dispatch_item_id', '=', 'di.id')
                ->join('delivery_issues as issue', 'issue.receipt_item_id', '=', 'ri.id')
                ->select('r.reference', 'b.name', 'i.material_name', 'i.unit', 'ri.damaged_quantity', 'ri.missing_quantity', 'issue.status')
                ->orderByDesc('issue.id')],
        };
    }

    private function quantities(string $report, Builder $query, Builder $sent, Builder $received): array
    {
        $quantity = match ($report) {
            'requested' => 'i.requested_quantity',
            'approved' => 'i.approved_quantity',
            'dispatched' => 'sent.quantity',
            'received' => 'received.quantity',
        };
        if ($report === 'dispatched') {
            $query->leftJoinSub($sent, 'sent', 'sent.request_item_id', '=', 'i.id');
        }
        if ($report === 'received') {
            $query->leftJoinSub($received, 'received', 'received.request_item_id', '=', 'i.id');
        }

        return [
            ['Material', 'Unit', ucfirst($report)],
            $query->selectRaw("i.material_name, i.unit, sum(coalesce($quantity, 0)) as quantity")
                ->groupBy('i.material_name', 'i.unit')->orderBy('i.material_name')->orderBy('i.unit'),
        ];
    }
}
