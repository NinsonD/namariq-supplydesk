<?php

namespace App\Services;

use App\Enums\RequestStatus as Status;
use App\Models\MaterialRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestFulfilment
{
    public function __construct(private readonly RequestHistory $history) {}

    public function cancel(MaterialRequest $request, User $actor, ?string $remarks): void
    {
        DB::transaction(function () use ($request, $actor, $remarks): void {
            $request = $this->lock($request, [Status::PENDING]);
            $this->history->record($request, $actor, Status::CANCELLED->value, 'cancelled', $remarks);
            $this->history->notify($request, 'Request cancelled', 'The branch cancelled its request before approval.', true);
        }, 5);
    }

    public function approve(MaterialRequest $request, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $actor, $data): void {
            $request = $this->lock($request, [Status::PENDING]);
            $decisions = collect($data['items'])->keyBy('id');
            $items = $request->items;
            $this->matchItems($items->modelKeys(), $decisions->keys()->all());
            $partial = false;
            $positive = false;

            foreach ($items as $item) {
                $decision = $decisions[$item->id];
                $quantity = (int) $decision['quantity'];
                if ($quantity > $item->requested_quantity) {
                    $this->invalid('items', "Approved quantity for {$item->material_name} exceeds the requested quantity.");
                }
                if ($quantity < $item->requested_quantity) {
                    if (blank($decision['remarks'] ?? null) && blank($data['remarks'] ?? null)) {
                        $this->invalid('remarks', "Explain the reduction for {$item->material_name}.");
                    }
                    $partial = true;
                }
                $positive = $positive || $quantity > 0;
                $item->update(['approved_quantity' => $quantity, 'approval_remarks' => $decision['remarks'] ?? null]);
            }
            if (! $positive) {
                $this->invalid('items', 'Use Reject request when no materials are approved.');
            }
            $request->approval_remarks = $data['remarks'] ?? null;
            $request->approved_at = now();
            $status = $partial ? Status::PARTIALLY_APPROVED : Status::APPROVED;
            $this->history->record($request, $actor, $status->value, strtolower($status->value), $request->approval_remarks);
            $this->history->notify($request, $partial ? 'Request partially approved' : 'Request approved', 'HR has recorded the approved quantities.', false);
        }, 5);
    }

    public function reject(MaterialRequest $request, User $actor, string $remarks): void
    {
        DB::transaction(function () use ($request, $actor, $remarks): void {
            $request = $this->lock($request, [Status::PENDING]);
            $request->approval_remarks = $remarks;
            $request->items()->update(['approved_quantity' => 0]);
            $this->history->record($request, $actor, Status::REJECTED->value, 'rejected', $remarks);
            $this->history->notify($request, 'Request rejected', 'HR declined the request. Sign in to see the reason.', false);
        }, 5);
    }

    public function prepare(MaterialRequest $request, User $actor, ?string $remarks): void
    {
        DB::transaction(function () use ($request, $actor, $remarks): void {
            $request = $this->lock($request, [Status::APPROVED, Status::PARTIALLY_APPROVED]);
            $this->history->record($request, $actor, Status::PREPARING->value, 'preparing', $remarks);
        }, 5);
    }

    public function dispatch(MaterialRequest $request, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $actor, $data): void {
            $request = $this->lock($request, [Status::PREPARING, Status::PARTIALLY_DISPATCHED, Status::DELIVERY_ISSUE]);
            if ($data['dispatch_date'] < $request->approved_at->timezone('Asia/Dubai')->toDateString()) {
                $this->invalid('dispatch_date', 'Dispatch date cannot precede approval.');
            }
            $items = $request->items()->withSum('dispatchItems as dispatched_quantity', 'quantity')->get()->keyBy('id');
            $dispatchRows = [];
            foreach ($data['items'] as $entry) {
                $item = $items->get($entry['id']);
                $quantity = (int) $entry['quantity'];
                if ($item === null) {
                    $this->invalid('items', 'A dispatch item does not belong to this request.');
                }
                if ($quantity === 0) {
                    continue;
                }
                $remaining = $item->approved_quantity - $item->closed_quantity - $item->dispatched_quantity - $quantity;
                if ($remaining < 0) {
                    $this->invalid('items', "Dispatch quantity for {$item->material_name} exceeds its remaining approved quantity.");
                }
                $dispatchRows[] = [
                    'request_item_id' => $item->id,
                    'quantity' => $quantity,
                    'approved_quantity' => $item->approved_quantity,
                    'previously_dispatched_quantity' => $item->dispatched_quantity ?? 0,
                    'remaining_quantity' => $remaining,
                ];
            }
            if ($dispatchRows === []) {
                $this->invalid('items', 'Enter a positive dispatch quantity for at least one item.');
            }
            $dispatch = $request->dispatches()->create(Arr::except($data, ['items']) + [
                'reference' => $this->history->nextReference('DN'),
                'dispatched_by' => $actor->id,
            ]);
            $dispatch->items()->createMany($dispatchRows);
            $status = $this->deliveryStatus($request);
            $this->history->record($request, $actor, $status->value, 'dispatch_created', $dispatch->reference);
            $partial = $this->outstanding($request)->isNotEmpty();
            $this->history->notify($request, $partial ? 'Partial dispatch created' : 'Materials dispatched', "Delivery note {$dispatch->reference} is available.", false);
        }, 5);
    }

    public function receipt(MaterialRequest $request, int $dispatchId, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $dispatchId, $actor, $data): void {
            $request = $this->lock($request, [Status::PARTIALLY_DISPATCHED, Status::DISPATCHED, Status::DELIVERY_ISSUE]);
            $dispatch = $request->dispatches()->findOrFail($dispatchId);
            if ($dispatch->receipt()->exists()) {
                $this->invalid('status', 'This dispatch has already been acknowledged.');
            }
            if ($data['receipt_date'] < $dispatch->dispatch_date) {
                $this->invalid('receipt_date', 'Receipt date cannot precede the dispatch date.');
            }
            $entries = collect($data['items'])->keyBy('id');
            $this->matchItems($dispatch->items->modelKeys(), $entries->keys()->all());
            $receipt = $dispatch->receipt()->create(Arr::except($data, ['items']) + ['recorded_by' => $actor->id]);
            $issueFound = false;

            foreach ($dispatch->items as $item) {
                $quantities = Arr::only($entries[$item->id], ['received_quantity', 'damaged_quantity', 'missing_quantity']);
                if (array_sum($quantities) !== (int) $item->quantity) {
                    $this->invalid('items', 'Each line must account for every dispatched unit as received intact, damaged, or missing.');
                }
                $receiptItem = $receipt->items()->create($quantities + ['dispatch_item_id' => $item->id]);
                if ($receiptItem->damaged_quantity > 0 || $receiptItem->missing_quantity > 0) {
                    $request->issues()->create(['status' => 'OPEN', 'receipt_item_id' => $receiptItem->id]);
                    $issueFound = true;
                }
            }

            $status = $this->deliveryStatus($request);
            $this->history->record($request, $actor, $status->value, $issueFound ? 'delivery_issue_reported' : 'receipt_confirmed', $receipt->remarks);
            $this->history->notify($request, $issueFound ? 'Delivery issue reported' : 'Receipt confirmed', "The branch acknowledged {$dispatch->reference}.", true);
        }, 5);
    }

    public function resolve(MaterialRequest $request, int $issueId, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $issueId, $actor, $data): void {
            $request = $this->lock($request, [Status::DELIVERY_ISSUE]);
            $issue = $request->issues()->findOrFail($issueId);
            if ($issue->status !== 'OPEN') {
                $this->invalid('status', 'This delivery issue is already resolved.');
            }
            $issue->update([
                'status' => 'RESOLVED',
                'resolution' => $data['resolution'],
                'resolution_remarks' => $data['remarks'],
                'resolved_at' => now(),
                'resolved_by' => $actor->id,
            ]);
            $this->history->record($request, $actor, $this->deliveryStatus($request)->value, 'delivery_issue_resolved', $data['resolution'].': '.$data['remarks']);
            $this->history->notify($request, 'Delivery issue resolved', 'HR recorded a resolution for a delivery discrepancy.', false);
        }, 5);
    }

    public function closeBalance(MaterialRequest $request, User $actor, string $remarks): void
    {
        DB::transaction(function () use ($request, $actor, $remarks): void {
            $request = $this->lock($request, [Status::APPROVED, Status::PARTIALLY_APPROVED, Status::PREPARING, Status::PARTIALLY_DISPATCHED, Status::DELIVERY_ISSUE]);
            $items = $this->outstanding($request);
            if ($items->isEmpty()) {
                $this->invalid('status', 'There is no undispatched balance to close.');
            }
            foreach ($items as $item) {
                $item->update(['closed_quantity' => $item->approved_quantity - $item->dispatched_quantity]);
            }
            $this->history->record($request, $actor, $this->deliveryStatus($request)->value, 'balance_closed', $remarks);
            $this->history->notify($request, 'Remaining balance closed', 'HR closed the remaining approved quantities. Sign in to see the reason.', false);
        }, 5);
    }

    private function lock(MaterialRequest $request, array $statuses): MaterialRequest
    {
        $request = MaterialRequest::query()->lockForUpdate()->findOrFail($request->id);
        $current = Status::from($request->status);
        if (! in_array($current, $statuses, true)) {
            $this->invalid('status', 'This action is unavailable for the current request status. Refresh and try again.');
        }

        return $request;
    }

    private function deliveryStatus(MaterialRequest $request): Status
    {
        if ($request->issues()->where('status', 'OPEN')->exists()) {
            return Status::DELIVERY_ISSUE;
        }
        if ($this->outstanding($request)->isNotEmpty()) {
            return Status::PARTIALLY_DISPATCHED;
        }

        return $request->dispatches()->doesntHave('receipt')->exists() ? Status::DISPATCHED : Status::COMPLETED;
    }

    private function outstanding(MaterialRequest $request)
    {
        return $request->items()->withSum('dispatchItems as dispatched_quantity', 'quantity')->get()
            ->filter(fn ($item) => $item->approved_quantity > $item->closed_quantity + $item->dispatched_quantity);
    }

    private function matchItems(array $expected, array $actual): void
    {
        if (count($expected) !== count($actual) || array_diff($expected, $actual) !== []) {
            $this->invalid('items', 'Provide exactly one entry for every relevant line item.');
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
