<?php

namespace Tests\Feature;

use App\Jobs\SendAccountResetLink;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\CatalogueImageSeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_write_branches_or_manage_accounts(): void
    {
        $branch = ['code' => 'test-branch', 'name' => 'Test branch', 'is_active' => true];
        $hr = User::factory()->create(['role' => 'HR_ADMIN']);
        $super = User::factory()->create(['role' => 'SUPER_ADMIN']);

        $this->actingAs($hr)->post('/admin/branches', $branch)->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->actingAs($super)->post('/admin/branches', $branch)->assertSessionHasNoErrors()->assertRedirect();
        $record = Branch::where('code', 'TEST-BRANCH')->sole();
        $this->patch('/admin/branches/'.$record->id, [...$branch, 'is_active' => false])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($record->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'branches.updated', 'entity_id' => $record->id]);
    }

    public function test_materials_are_not_requestable_when_category_is_inactive(): void
    {
        Storage::fake('local');
        $this->seed(DevelopmentSeeder::class);
        $staff = User::factory()->create(['role' => 'HR_ADMIN']);
        $category = Category::where('name', 'Stationery')->sole();
        $material = Material::where('category_id', $category->id)->firstOrFail();
        $this->assertTrue(Material::requestable()->whereKey($material)->exists());

        $this->actingAs($staff)->patch('/admin/categories/'.$category->id, [
            'name' => $category->name, 'display_order' => 0, 'is_active' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertFalse(Material::requestable()->whereKey($material)->exists());
        $this->assertModelExists($material);
    }

    public function test_seeded_materials_have_distinct_images_without_replacing_custom_uploads(): void
    {
        $disk = Storage::fake('local');
        $this->seed(DevelopmentSeeder::class);

        $paths = Material::pluck('image_path');
        $this->assertCount(24, $paths->filter()->unique());
        $disk->assertExists($paths->all());

        $pen = Material::where('code', 'PEN-BLU')->sole();
        $branch = Branch::where('code', 'SHJ')->sole();
        $account = User::factory()->create(['role' => 'BRANCH_USER', 'branch_id' => $branch->id]);
        $this->actingAs($account)->get($pen->image_url)->assertOk()->assertHeader('Content-Type', 'image/webp');

        $pen->update(['image_path' => 'materials/custom.webp']);
        $this->seed(CatalogueImageSeeder::class);
        $this->assertSame('materials/custom.webp', $pen->refresh()->image_path);
    }

    public function test_account_reset_is_administrator_issued_and_single_use(): void
    {
        Queue::fake([SendAccountResetLink::class]);
        $admin = User::factory()->create(['role' => 'SUPER_ADMIN']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Test HR account', 'email' => 'newhr@example.test', 'role' => 'HR_ADMIN', 'active' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $account = User::where('email', 'newhr@example.test')->sole();
        Queue::assertPushed(SendAccountResetLink::class);

        $token = Password::createToken($account);
        (new SendAccountResetLink($account->id, $token))->handle();
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('/reset-password/'.$token, $message->getHtmlBody());
        $this->assertStringContainsString('used only once', $message->getTextBody());
        $credentials = [
            'email' => $account->email, 'token' => $token, 'password' => 'new123',
            'password_confirmation' => 'new123',
        ];
        $this->post('/logout');
        $this->post('/reset-password', array_replace($credentials, [
            'password' => 'new12', 'password_confirmation' => 'new12',
        ]))->assertSessionHasErrors('password');
        $this->post('/reset-password', $credentials)->assertSessionHasNoErrors()->assertRedirect('/login');
        $this->assertTrue(Hash::check($credentials['password'], $account->refresh()->password));
        $this->post('/reset-password', $credentials)->assertSessionHasErrors('email');
    }

    public function test_notification_mark_read_is_scoped_to_owner(): void
    {
        $first = User::factory()->create(['role' => 'HR_ADMIN']);
        $second = User::factory()->create(['role' => 'HR_ADMIN']);
        $notice = $first->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => 'test',
            'data' => ['title' => 'Example'],
        ]);

        $this->actingAs($second)->post('/notifications/'.$notice->id.'/read')->assertNotFound();
        $this->assertNull(DatabaseNotification::findOrFail($notice->id)->read_at);
        $this->actingAs($first)->post('/notifications/'.$notice->id.'/read')->assertRedirect();
        $this->assertNotNull($notice->refresh()->read_at);
    }
}
