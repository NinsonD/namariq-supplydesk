<?php

namespace App\Http\Requests;

use App\Enums\RequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplyRequestInput extends FormRequest
{
    public function rules(): array
    {
        $remarks = ['nullable', 'string', 'max:4000'];
        $requiredRemarks = ['required', 'string', 'max:4000'];
        $items = ['required', 'array', 'min:1', 'max:100'];
        $id = ['required', 'integer', 'min:1', 'distinct'];
        $quantity = ['required', 'integer', 'between:0,1000000'];

        return match ($this->route()->getName()) {
            'requests.store', 'requests.update' => [
                'submission_key' => $this->isMethod('POST') ? ['required', 'uuid'] : ['prohibited'],
                'requested_by' => ['required', 'string', 'max:120'],
                'priority' => ['required', Rule::in(RequestStatus::PRIORITIES)],
                'remarks' => $remarks,
                'submit' => ['sometimes', 'boolean'],
                'items' => $this->boolean('submit') ? $items : ['present', 'array', 'max:100'],
                'items.*' => ['array:material_id,material_name,unit,quantity'],
                'items.*.material_id' => ['nullable', 'integer', 'min:1', 'distinct'],
                'items.*.material_name' => ['nullable', 'string', 'max:160'],
                'items.*.unit' => ['nullable', 'string', 'max:60'],
                'items.*.quantity' => ['required', 'integer', 'between:1,1000000'],
            ],
            'admin.requests.approve' => [
                'remarks' => $remarks,
                'items' => $items,
                'items.*' => ['array:id,quantity,remarks'],
                'items.*.id' => $id,
                'items.*.quantity' => $quantity,
                'items.*.remarks' => $remarks,
            ],
            'admin.requests.dispatch' => [
                'dispatch_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'prepared_by' => ['required', 'string', 'max:120'],
                'delivery_method' => ['required', 'string', 'max:80'],
                'driver_name' => ['nullable', 'string', 'max:120'],
                'vehicle_number' => ['nullable', 'string', 'max:80'],
                'tracking_reference' => ['nullable', 'string', 'max:120'],
                'expected_delivery_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dispatch_date'],
                'remarks' => $remarks,
                'items' => $items,
                'items.*' => ['array:id,quantity'],
                'items.*.id' => $id,
                'items.*.quantity' => $quantity,
            ],
            'requests.receipt' => [
                'received_by' => ['required', 'string', 'max:120'],
                'receipt_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'remarks' => $remarks,
                'items' => $items,
                'items.*' => ['array:id,received_quantity,damaged_quantity,missing_quantity'],
                'items.*.id' => $id,
                'items.*.received_quantity' => $quantity,
                'items.*.damaged_quantity' => $quantity,
                'items.*.missing_quantity' => $quantity,
            ],
            'admin.requests.resolve' => ['remarks' => $requiredRemarks, 'resolution' => ['required', Rule::in(['RECOVERED', 'CLOSED'])]],
            'admin.requests.reject', 'admin.requests.close-balance' => ['remarks' => $requiredRemarks],
            default => ['remarks' => $remarks],
        };
    }
}
