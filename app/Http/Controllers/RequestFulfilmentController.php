<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplyRequestInput;
use App\Models\MaterialRequest;
use App\Services\RequestFulfilment;
use Illuminate\Support\Facades\Gate;

class RequestFulfilmentController extends Controller
{
    public function __construct(private readonly RequestFulfilment $workflow) {}

    public function cancel(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        Gate::authorize('update', $supplyRequest);
        $this->workflow->cancel($supplyRequest, $http->user(), $http->validated('remarks'));

        return back()->with('success', 'Request cancelled.');
    }

    public function approve(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->approve($supplyRequest, $http->user(), $http->validated());

        return back()->with('success', 'Approval recorded.');
    }

    public function reject(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->reject($supplyRequest, $http->user(), $http->validated('remarks'));

        return back()->with('success', 'Request rejected.');
    }

    public function prepare(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->prepare($supplyRequest, $http->user(), $http->validated('remarks'));

        return back()->with('success', 'Request marked as preparing.');
    }

    public function dispatch(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->dispatch($supplyRequest, $http->user(), $http->validated());

        return back()->with('success', 'Dispatch recorded.');
    }

    public function receipt(SupplyRequestInput $http, MaterialRequest $supplyRequest, int $dispatchId)
    {
        Gate::authorize('update', $supplyRequest);
        $this->workflow->receipt($supplyRequest, $dispatchId, $http->user(), $http->validated());

        return back()->with('success', 'Delivery acknowledgement recorded.');
    }

    public function resolve(SupplyRequestInput $http, MaterialRequest $supplyRequest, int $issueId)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->resolve($supplyRequest, $issueId, $http->user(), $http->validated());

        return back()->with('success', 'Delivery issue resolved.');
    }

    public function closeBalance(SupplyRequestInput $http, MaterialRequest $supplyRequest)
    {
        $this->authorizeStaff($supplyRequest);
        $this->workflow->closeBalance($supplyRequest, $http->user(), $http->validated('remarks'));

        return back()->with('success', 'Remaining approved balance closed.');
    }

    private function authorizeStaff(MaterialRequest $request): void
    {
        Gate::authorize('manage', MaterialRequest::class);
        Gate::authorize('view', $request);
    }
}
