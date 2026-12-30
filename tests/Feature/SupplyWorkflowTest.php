<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use App\Models\MaterialRequest;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\SupplyRequestNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $branchUser;

    private User $otherBranch;

    private User $hr;

    private Material $material;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        $sharjah = Branch::create(['code' => 'SHJ', 'name' => 'Sharjah', 'is_active' => true]);
        $ajman = Branch::create(['code' => 'AJM', 'name' => 'Ajman', 'is_active' => true]);
        $this->branchUser = User::factory()->create(['role' => 'BRANCH_USER', 'branch_id' => $sharjah->id]);
        $this->otherBranch = User::factory()->create(['role' => 'BRANCH_USER', 'branch_id' => $ajman->id]);
        $this->hr = User::factory()->create(['role' => 'HR_ADMIN', 'branch_id' => null]);
        $category = Category::create(['name' => 'Stationery', 'is_active' => true]);
        $this->material = Material::create([
            'category_id' => $category->id, 'code' => 'PAPER', 'name' => 'Printing paper',
            'unit' => 'Ream', 'is_active' => true, 'max_quantity' => 10,
        ]);
    }

    public function test_branch_can_edit_a_draft_submit_once_and_cancel_its_pending_request(): void
    {
        $payload = $this->requestPayload();
        $this->actingAs($this->branchUser)->post('/requests', $payload)->assertRedirect();
        $request = MaterialRequest::sole();
        $this->assertSame('DRAFT', $request->status);

        $this->actingAs($this->hr)->get("/admin/requests/{$request->id}")->assertForbidden();
        $this->actingAs($this->otherBranch)->get("/requests/{$request->id}")->assertForbidden();
        $this->post("/requests/{$request->id}/submit")->assertForbidden();
        $this->actingAs($this->branchUser)->post("/admin/requests/{$request->id}/prepare")->assertForbidden();

        unset($payload['submission_key']);
        $payload['requested_by'] = 'Declared employee';
        $payload['items'][0]['quantity'] = 7;
        $this->put("/requests/{$request->id}", $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->post("/requests/{$request->id}/submit")->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('PENDING', $request->refresh()->status);
        $this->assertSame('Declared employee', $request->requested_by);
        $this->assertSame('Printing paper', $request->items()->sole()->material_name);
        $this->assertStringStartsWith('MR-'.now('Asia/Dubai')->year.'-', $request->reference);
        $this->assertSame('/admin/requests/'.$request->id, $this->hr->unreadNotifications()->sole()->data['link']);
        Queue::assertPushed(SendQueuedNotifications::class);
        $this->post("/requests/{$request->id}/submit")->assertSessionHasErrors('status');
        $this->post("/requests/{$request->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('CANCELLED', $request->refresh()->status);
    }

    public function test_repeat_create_reuses_the_request_and_references_increment(): void
    {
        $payload = $this->requestPayload(['submit' => true]);
        $this->actingAs($this->branchUser)->post('/requests', $payload)->assertSessionHasNoErrors();
        $this->post('/requests', $payload)->assertSessionHasNoErrors();
        $first = MaterialRequest::sole();
        $this->post('/requests', $this->requestPayload(['submit' => true]))->assertSessionHasNoErrors();
        $second = MaterialRequest::latest('id')->firstOrFail();
        $this->assertStringEndsWith('-00001', $first->reference);
        $this->assertStringEndsWith('-00002', $second->reference);
    }

    public function test_partial_approval_dispatch_and_receipt_require_resolution_before_completion(): void
    {
        $request = $this->submitRequest();
        $item = $request->items()->sole();
        $admin = "/admin/requests/{$request->id}";
        $branch = "/requests/{$request->id}";

        $this->actingAs($this->hr)->post("$admin/approve", ['items' => [['id' => $item->id, 'quantity' => 9]]])
            ->assertSessionHasErrors('items');
        $this->post("$admin/approve", ['items' => [['id' => $item->id, 'quantity' => 6]]])
            ->assertSessionHasErrors('remarks');
        $this->assertNull($item->refresh()->approved_quantity);

        $this->post("$admin/approve", [
            'items' => [['id' => $item->id, 'quantity' => 6, 'remarks' => 'Confirming six reams']],
        ])->assertSessionHasNoErrors();
        $this->assertSame('PARTIALLY_APPROVED', $request->refresh()->status);
        $this->post("$admin/prepare")->assertSessionHasNoErrors();
        $this->post("$admin/dispatch", $this->dispatchPayload($item->id, 4))->assertSessionHasNoErrors();
        $this->assertSame('PARTIALLY_DISPATCHED', $request->refresh()->status);
        $first = $request->dispatches()->sole();

        $this->post("$admin/dispatch", $this->dispatchPayload($item->id, 3))->assertSessionHasErrors('items');
        $this->post("$admin/dispatch", $this->dispatchPayload($item->id, 2))->assertSessionHasNoErrors();
        $this->assertSame('DISPATCHED', $request->refresh()->status);
        $second = $request->dispatches()->latest('id')->firstOrFail();

        $receiptUrl = "$branch/dispatches/{$first->id}/receipt";
        $line = $first->items()->sole();
        $this->actingAs($this->branchUser)->post($receiptUrl, $this->receiptPayload($line->id, 4, 1, 1))->assertSessionHasErrors('items');
        $this->assertDatabaseCount('receipts', 0);
        $this->post($receiptUrl, $this->receiptPayload($line->id, 2, 1, 1))->assertSessionHasNoErrors();
        $this->assertSame('DELIVERY_ISSUE', $request->refresh()->status);
        $this->post($receiptUrl, $this->receiptPayload($line->id, 4))->assertSessionHasErrors('status');
        $this->post("$branch/dispatches/{$second->id}/receipt", $this->receiptPayload($second->items()->sole()->id, 2))
            ->assertSessionHasNoErrors();
        $this->assertSame('DELIVERY_ISSUE', $request->refresh()->status);

        $issue = $request->issues()->sole();
        $this->actingAs($this->hr)->post("$admin/issues/{$issue->id}/resolve", ['resolution' => 'RECOVERED'])
            ->assertSessionHasErrors('remarks');
        $this->post("$admin/issues/{$issue->id}/resolve", [
            'resolution' => 'RECOVERED', 'remarks' => 'The branch confirmed recovery.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('COMPLETED', $request->refresh()->status);
        $this->assertDatabaseHas('receipt_items', ['dispatch_item_id' => $line->id, 'received_quantity' => 2, 'damaged_quantity' => 1, 'missing_quantity' => 1]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.delivery_issue_resolved', 'entity_id' => $request->id]);
        $this->assertDatabaseHas('request_logs', ['request_id' => $request->id, 'previous_status' => 'DELIVERY_ISSUE', 'new_status' => 'COMPLETED']);
        $inertia = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(Request::create('/')),
        ];
        $this->get('/admin/completed', $inertia)
            ->assertOk()->assertJsonPath('props.requests.data.0.id', $request->id);

        $this->actingAs($this->branchUser)->get($branch, $inertia)
            ->assertOk()->assertJsonPath('props.request.items.0.received_quantity', 4);
        $this->actingAs($this->branchUser)->get("$branch/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("$branch/dispatches/{$first->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->otherBranch)->get("$branch/dispatches/{$first->id}/pdf")->assertForbidden();
    }

    public function test_rejection_and_explicit_balance_closure_require_remarks(): void
    {
        $request = $this->submitRequest();
        $admin = "/admin/requests/{$request->id}";
        $this->actingAs($this->hr)->post("$admin/reject")->assertSessionHasErrors('remarks');
        $this->post("$admin/reject", ['remarks' => 'Duplicate requirement.'])->assertSessionHasNoErrors();
        $this->assertSame('REJECTED', $request->refresh()->status);
        $this->post("$admin/prepare")->assertSessionHasErrors('status');

        $request = $this->submitRequest();
        $admin = "/admin/requests/{$request->id}";
        $item = $request->items()->sole();
        $this->actingAs($this->hr)->post("$admin/approve", ['items' => [['id' => $item->id, 'quantity' => 8]]])->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', $request->refresh()->status);
        $this->post("$admin/close-balance")->assertSessionHasErrors('remarks');
        $this->post("$admin/close-balance", ['remarks' => 'Branch confirmed the balance is no longer needed.'])->assertSessionHasNoErrors();
        $this->assertSame('COMPLETED', $request->refresh()->status);
        $this->assertSame(8, $item->refresh()->closed_quantity);
    }

    public function test_invalid_quantities_and_employee_name_do_not_create_requests(): void
    {
        $this->actingAs($this->branchUser)->post('/requests', $this->requestPayload(['requested_by' => ' ']))
            ->assertSessionHasErrors('requested_by');
        foreach ([-1, 0, 11] as $quantity) {
            $this->post('/requests', $this->requestPayload([
                'items' => [['material_id' => $this->material->id, 'quantity' => $quantity]],
            ]))->assertSessionHasErrors('items.0.quantity');
        }
        $this->assertDatabaseCount('requests', 0);
    }

    public function test_notification_rechecks_recipient_eligibility_and_falls_back_from_stale_settings(): void
    {
        Setting::create(['key' => 'notification_recipient_ids', 'value' => [$this->otherBranch->id]]);
        $this->submitRequest();
        $this->assertSame(1, $this->hr->unreadNotifications()->count());
        $notice = Queue::pushed(SendQueuedNotifications::class)->sole()->notification;
        $this->assertTrue($notice->shouldSend($this->hr, 'mail'));
        $newBranch = Branch::create(['code' => 'DXB', 'name' => 'Dubai', 'is_active' => true]);
        $this->hr->update(['role' => 'BRANCH_USER', 'branch_id' => $newBranch->id]);
        $this->assertFalse($notice->shouldSend($this->hr->fresh(), 'mail'));

        $branchNotice = new SupplyRequestNotice([], $this->branchUser->email, $this->branchUser->branch_id);
        $this->assertTrue($branchNotice->shouldSend($this->branchUser, 'mail'));
        $this->branchUser->update(['email' => 'reassigned@example.test']);
        $this->assertFalse($branchNotice->shouldSend($this->branchUser->fresh(), 'mail'));
    }

    private function submitRequest(): MaterialRequest
    {
        $this->actingAs($this->branchUser)->post('/requests', $this->requestPayload(['submit' => true]))->assertSessionHasNoErrors();

        return MaterialRequest::latest('id')->firstOrFail();
    }

    private function requestPayload(array $overrides = []): array
    {
        return $overrides + [
            'submission_key' => (string) Str::uuid(),
            'requested_by' => 'Sample employee',
            'priority' => 'NORMAL',
            'items' => [['material_id' => $this->material->id, 'quantity' => 8]],
        ];
    }

    private function dispatchPayload(int $id, int $quantity): array
    {
        return [
            'dispatch_date' => now()->toDateString(),
            'prepared_by' => 'HR colleague',
            'delivery_method' => 'Company driver',
            'items' => [['id' => $id, 'quantity' => $quantity]],
        ];
    }

    private function receiptPayload(int $id, int $received, int $damaged = 0, int $missing = 0): array
    {
        return [
            'received_by' => 'Sample receiver',
            'receipt_date' => now()->toDateString(),
            'items' => [['id' => $id, 'received_quantity' => $received, 'damaged_quantity' => $damaged, 'missing_quantity' => $missing]],
        ];
    }
}
