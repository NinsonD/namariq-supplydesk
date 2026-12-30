<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AccountAndReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_login_and_logout_are_audited_and_use_the_staff_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'HR_ADMIN']);
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'password'])->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('audit_logs', 1);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials_and_throttles_repeated_attempts(): void
    {
        $user = User::factory()->create(['role' => 'SUPER_ADMIN']);
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_account_and_inactive_branch_are_blocked(): void
    {
        $user = User::factory()->create(['role' => 'HR_ADMIN', 'active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $branch = Branch::create(['code' => 'QA', 'name' => 'QA Branch', 'is_active' => false]);
        $branchUser = User::factory()->create(['branch_id' => $branch->id]);
        $this->actingAs($branchUser)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_shared_branch_cannot_access_reports_and_hr_cannot_manage_users(): void
    {
        $branch = Branch::create(['code' => 'QA', 'name' => 'QA Branch', 'is_active' => true]);
        $branchUser = User::factory()->create(['branch_id' => $branch->id]);
        $this->actingAs($branchUser)->get('/admin/reports?format=xlsx')->assertForbidden();
        $this->actingAs($branchUser)->get('/admin/reports?format=pdf')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'HR_ADMIN']))->get('/admin/users')->assertForbidden();
    }

    public function test_report_filters_and_branded_export_formats(): void
    {
        $staff = User::factory()->create(['role' => 'HR_ADMIN']);
        $branch = Branch::create(['code' => 'QA', 'name' => 'QA Branch', 'is_active' => true]);
        $other = Branch::create(['code' => 'QAB', 'name' => 'Other Branch', 'is_active' => true]);
        foreach ([[$branch, 7, '2026-12-30'], [$other, 13, '2026-12-30'], [$branch, 23, '2026-11-20']] as [$location, $quantity, $date]) {
            $requestId = DB::table('requests')->insertGetId([
                'reference' => 'MR-2026-'.$quantity, 'branch_id' => $location->id, 'created_by' => $staff->id,
                'submission_key' => Str::uuid()->toString(), 'requested_by' => 'QA Requester', 'priority' => 'NORMAL',
                'status' => 'PENDING', 'submitted_at' => $date.' 10:00:00',
            ]);
            DB::table('request_items')->insert([
                'request_id' => $requestId, 'material_name' => 'QA Paper', 'unit' => 'Ream', 'requested_quantity' => $quantity,
            ]);
        }

        $url = '/admin/reports?report=requested&start_date=2026-12-01&end_date=2026-12-31&branch_id='.$branch->id;
        $this->withoutVite()->actingAs($staff)->get($url)->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Reports', false)->has('rows', 1)->where('rows.0.0', 'QA Paper')->where('rows.0.2', 7));
        $this->get('/admin/reports?report=pending&end_date=2026-12-31')->assertOk();
        $this->get('/admin/approvals?search=MR-2026-7&format=xlsx')->assertOk()->assertDownload('supplydesk-requests.xlsx');
        $this->get($url.'&format=pdf')->assertOk()->assertDownload('supplydesk-requested.pdf')->assertHeader('content-type', 'application/pdf');
        $response = $this->get($url.'&format=xlsx')->assertOk()->assertDownload('supplydesk-requested.xlsx');
        $temp = tempnam(sys_get_temp_dir(), 'supplydesk-xlsx-');
        try {
            file_put_contents($temp, $response->streamedContent());
            $sheet = IOFactory::createReader('Xlsx')->load($temp)->getActiveSheet();
            $this->assertSame('QA Paper', $sheet->getCell('A6')->getValue());
            $this->assertSame(7, $sheet->getCell('C6')->getValue());
            $this->assertCount(1, $sheet->getDrawingCollection());
        } finally {
            unlink($temp);
        }
    }
}
