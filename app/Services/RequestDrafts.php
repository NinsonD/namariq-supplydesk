<?php

namespace App\Services;

use App\Enums\RequestStatus as Status;
use App\Models\Branch;
use App\Models\Material;
use App\Models\MaterialRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestDrafts
{
    public function __construct(private readonly RequestHistory $history) {}

    public function create(User $actor, array $data): MaterialRequest
    {
        return DB::transaction(function () use ($actor, $data): MaterialRequest {
            Branch::query()->lockForUpdate()->findOrFail($actor->branch_id);
            $existing = MaterialRequest::query()->where('branch_id', $actor->branch_id)
                ->where('submission_key', $data['submission_key'])->first();
            if ($existing !== null) {
                return $existing;
            }

            $draft = MaterialRequest::create([
                'branch_id' => $actor->branch_id,
                'created_by' => $actor->id,
                'submission_key' => $data['submission_key'],
                'requested_by' => $data['requested_by'],
                'priority' => $data['priority'],
                'remarks' => $data['remarks'] ?? null,
                'status' => Status::DRAFT->value,
            ]);
            $draft->items()->createMany($this->resolveItems($data['items']));
            $this->history->record($draft, $actor, Status::DRAFT->value, 'draft_created');

            if ($data['submit'] ?? false) {
                $this->submitLocked($draft, $actor);
            }

            return $draft;
        }, 5);
    }

    public function update(MaterialRequest $request, User $actor, array $data): void
    {
        DB::transaction(function () use ($request, $actor, $data): void {
            $draft = MaterialRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->requireDraft($draft);
            $items = $this->resolveItems($data['items']);
            $draft->update(Arr::only($data + ['remarks' => null], ['requested_by', 'priority', 'remarks']));
            $draft->items()->delete();
            $draft->items()->createMany($items);
            $this->history->record($draft, $actor, Status::DRAFT->value, 'draft_updated');

            if ($data['submit'] ?? false) {
                $this->submitLocked($draft, $actor);
            }
        }, 5);
    }

    public function submit(MaterialRequest $request, User $actor): void
    {
        DB::transaction(function () use ($request, $actor): void {
            $draft = MaterialRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->requireDraft($draft);
            $items = $this->resolveItems($draft->items->map(fn ($item) => [
                'material_id' => $item->material_id,
                'material_name' => $item->material_name,
                'unit' => $item->unit,
                'quantity' => $item->requested_quantity,
            ])->all());
            foreach ($draft->items->values() as $index => $item) {
                $item->update($items[$index]);
            }
            $this->submitLocked($draft, $actor);
        }, 5);
    }

    private function submitLocked(MaterialRequest $draft, User $actor): void
    {
        if (! $draft->items()->exists()) {
            throw ValidationException::withMessages(['items' => 'Add at least one material before submitting.']);
        }

        $draft->reference = $this->history->nextReference('MR');
        $draft->submitted_at = now();
        $draft->branch_snapshot = $draft->branch->only([
            'code', 'name', 'legal_entity', 'email', 'contact_person', 'contact_number', 'delivery_address',
        ]);
        $this->history->record($draft, $actor, Status::PENDING->value, 'submitted', $draft->remarks);
        $urgent = $draft->priority === 'URGENT';
        $this->history->notify($draft, $urgent ? 'Urgent request submitted' : 'New request submitted', 'A branch request is awaiting HR approval.', true);
    }

    private function requireDraft(MaterialRequest $request): void
    {
        if ($request->status !== Status::DRAFT->value) {
            throw ValidationException::withMessages(['status' => 'Only drafts can be edited or submitted.']);
        }
    }

    private function resolveItems(array $items): array
    {
        $ids = collect($items)->pluck('material_id')->filter()->unique()->values();
        $materials = Material::query()->requestable()->whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

        foreach ($items as $index => $input) {
            $quantity = (int) $input['quantity'];
            $material = isset($input['material_id']) ? $materials->get($input['material_id']) : null;
            if (isset($input['material_id']) && $material === null) {
                throw ValidationException::withMessages(["items.$index.material_id" => 'This material is no longer requestable.']);
            }
            if ($material?->max_quantity !== null && $quantity > $material->max_quantity) {
                throw ValidationException::withMessages(["items.$index.quantity" => "The maximum for {$material->name} is {$material->max_quantity}."]);
            }
            if ($material === null && (blank($input['material_name'] ?? null) || blank($input['unit'] ?? null))) {
                throw ValidationException::withMessages(["items.$index.material_name" => 'Enter a name and unit for each custom material.']);
            }
            $items[$index] = [
                'material_id' => $material?->id,
                'category_id' => $material?->category_id,
                'material_name' => $material?->name ?? $input['material_name'],
                'unit' => $material?->unit ?? $input['unit'],
                'requested_quantity' => $quantity,
            ];
        }

        return $items;
    }
}
