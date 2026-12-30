<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus as Status;
use App\Http\Requests\SupplyRequestInput;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use App\Models\MaterialRequest;
use App\Services\RequestDrafts;
use App\Services\SpreadsheetExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SupplyRequestController extends Controller
{
    public function index(Request $http)
    {
        $staff = $http->user()->isStaff();
        Gate::authorize($staff ? 'manage' : 'create', MaterialRequest::class);
        $statuses = array_column(Status::cases(), 'value');
        if ($staff) {
            $statuses = array_values(array_diff($statuses, [Status::DRAFT->value]));
        }
        $filters = $http->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in($statuses)],
            'priority' => ['nullable', Rule::in(Status::PRIORITIES)],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(['latest', 'oldest', 'updated', 'reference'])],
        ]);
        $section = $http->route()->defaults['section'] ?? null;
        $query = MaterialRequest::query()->with('branch:id,code,name')->withCount('items');
        if ($staff) {
            $query->where('status', '!=', Status::DRAFT->value)
                ->when($filters['branch_id'] ?? null, fn ($query, $id) => $query->where('branch_id', $id));
        } else {
            $query->where('branch_id', $http->user()->branch_id);
        }
        $query->when($filters['search'] ?? null, function ($query, $search) use ($staff): void {
            $query->where(function ($query) use ($search, $staff): void {
                $query->whereLike('reference', '%'.$search.'%');
                if ($staff) {
                    $query->orWhereLike('requested_by', '%'.$search.'%')
                        ->orWhereHas('branch', fn ($branch) => $branch->whereLike('name', '%'.$search.'%'));
                }
            });
        });
        $scoped = match ($section) {
            'approvals' => ['PENDING'],
            'preparing' => ['APPROVED', 'PARTIALLY_APPROVED', 'PREPARING'],
            'dispatches' => ['PREPARING', 'PARTIALLY_DISPATCHED', 'DISPATCHED', 'DELIVERY_ISSUE'],
            'delivery-issues' => ['DELIVERY_ISSUE'],
            'completed' => ['COMPLETED'],
            default => [],
        };
        if ($scoped !== []) {
            $query->whereIn('status', $scoped);
        }
        $query->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['priority'] ?? null, fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereRaw('COALESCE(submitted_at, created_at) >= ?', [$date.' 00:00:00']))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereRaw('COALESCE(submitted_at, created_at) <= ?', [$date.' 23:59:59']));
        match ($filters['sort'] ?? 'latest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'reference' => $query->orderBy('reference')->orderBy('id'),
            'updated' => $query->latest('updated_at')->latest('id'),
            default => $query->latest()->latest('id'),
        };

        if ($staff && $http->query('format') === 'xlsx') {
            $rows = $query->limit(10001)->get()->map(fn (MaterialRequest $request) => [
                $request->reference,
                $request->branch_snapshot['name'] ?? $request->branch->name,
                $request->requested_by,
                $request->submitted_at?->format('d-m-Y h:i A'),
                $request->items_count,
                $request->priority,
                $request->status,
                $request->updated_at?->format('d-m-Y h:i A'),
            ]);
            if ($rows->count() > 10000) {
                throw ValidationException::withMessages(['format' => 'Narrow the request filters before exporting.']);
            }

            return app(SpreadsheetExport::class)->download('supplydesk-requests', 'Material requests', [
                'Reference', 'Branch', 'Requested by', 'Submitted', 'Material types', 'Priority', 'Status', 'Last updated',
            ], $rows);
        }

        return Inertia::render('Requests/Index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'filters' => $filters,
            'statuses' => $scoped !== [] ? $scoped : $statuses,
            'priorities' => Status::PRIORITIES,
            'branches' => $staff ? Branch::query()->orderBy('name')->get(['id', 'code', 'name']) : [],
            'base' => $staff ? '/admin/requests' : '/requests',
            'section' => $section,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', MaterialRequest::class);

        return $this->editor();
    }

    public function edit(MaterialRequest $supplyRequest)
    {
        Gate::authorize('update', $supplyRequest);
        abort_unless($supplyRequest->status === Status::DRAFT->value, 404);

        return $this->editor($supplyRequest);
    }

    public function store(SupplyRequestInput $http, RequestDrafts $drafts)
    {
        Gate::authorize('create', MaterialRequest::class);
        $request = $drafts->create($http->user(), $http->validated());

        return to_route('requests.show', $request)->with('success', $request->reference ? 'Request submitted.' : 'Draft saved.');
    }

    public function update(SupplyRequestInput $http, MaterialRequest $supplyRequest, RequestDrafts $drafts)
    {
        Gate::authorize('update', $supplyRequest);
        $drafts->update($supplyRequest, $http->user(), $http->validated());

        return to_route('requests.show', $supplyRequest)->with('success', $http->boolean('submit') ? 'Request submitted.' : 'Draft saved.');
    }

    public function submit(Request $http, MaterialRequest $supplyRequest, RequestDrafts $drafts)
    {
        Gate::authorize('update', $supplyRequest);
        $drafts->submit($supplyRequest, $http->user());

        return back()->with('success', 'Request submitted.');
    }

    public function show(Request $http, MaterialRequest $supplyRequest)
    {
        Gate::authorize('view', $supplyRequest);
        $items = $supplyRequest->items()
            ->withSum('dispatchItems as dispatched_quantity', 'quantity')
            ->withSum('receiptItems as received_quantity', 'received_quantity')->get();
        foreach ($items as $item) {
            $item->dispatched_quantity = (int) $item->dispatched_quantity;
            $item->received_quantity = (int) $item->received_quantity;
        }
        $supplyRequest->setRelation('items', $items);
        $supplyRequest->load(['branch', 'logs.user:id,name', 'dispatches.dispatcher:id,name', 'dispatches.items', 'dispatches.receipt.items', 'issues.receiptItem.dispatchItem']);
        $staff = $http->user()->isStaff();
        $status = Status::from($supplyRequest->status);
        $hasBalance = $items->contains(fn ($item) => $item->approved_quantity > $item->dispatched_quantity + $item->closed_quantity);

        return Inertia::render('Requests/Show', [
            'request' => $supplyRequest,
            'base' => $staff ? '/admin/requests' : '/requests',
            'actions' => [
                'edit' => ! $staff && $status === Status::DRAFT,
                'submit' => ! $staff && $status === Status::DRAFT,
                'cancel' => ! $staff && $status === Status::PENDING,
                'approve' => $staff && $status === Status::PENDING,
                'reject' => $staff && $status === Status::PENDING,
                'prepare' => $staff && in_array($status, [Status::APPROVED, Status::PARTIALLY_APPROVED], true),
                'dispatch' => $staff && $hasBalance && in_array($status, [Status::PREPARING, Status::PARTIALLY_DISPATCHED, Status::DELIVERY_ISSUE], true),
                'closeBalance' => $staff && $hasBalance,
            ],
        ]);
    }

    public function pdf(MaterialRequest $supplyRequest, ?int $dispatchId = null)
    {
        Gate::authorize('view', $supplyRequest);
        abort_if($supplyRequest->reference === null, 404);
        $dispatch = $dispatchId === null ? null : $supplyRequest->dispatches()
            ->with('items.requestItem')->findOrFail($dispatchId);

        return Pdf::loadView('pdf.supply-request', [
            'request' => $supplyRequest->load('items', 'branch'),
            'dispatch' => $dispatch,
            'branch' => $supplyRequest->branch_snapshot ?? $supplyRequest->branch->toArray(),
        ])->download(($dispatch?->reference ?? $supplyRequest->reference).'.pdf');
    }

    private function editor(?MaterialRequest $draft = null)
    {
        return Inertia::render('Requests/Create', $this->catalogueData() + [
            'draft' => $draft?->load('items'),
            'priorities' => Status::PRIORITIES,
        ]);
    }

    private function catalogueData(): array
    {
        $materials = Material::query()->requestable()->orderBy('display_order')->orderBy('name')
            ->get(['id', 'code', 'name', 'category_id', 'description', 'unit', 'image_path', 'max_quantity']);

        return [
            'materials' => $materials,
            'categories' => Category::query()->where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'name']),
        ];
    }
}
