<?php

namespace Tests\Feature;

use App\Models\AccessChange;
use App\Models\Customer;
use App\Models\CustomerFile;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = [
        'client_name' => 'Juan Cruz', 'company_name' => 'Cruz Trading', 'product' => 'POS', 'line_of_business' => 'Retail',
        'address' => "12 Main St\nCebu", 'tin' => '123-456-789-000', 'contact_person' => 'Ana Cruz', 'contact_number' => '0917 000 0000',
        'contact_email' => 'ana@example.com', 'acquired_on' => '2026-11-02', 'bcs_expires_on' => '2027-11-02',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(TaskAttachment::DISK);
    }

    private function as(?string $access, bool $admin = false): User
    {
        $user = User::factory()->create();
        $user->forceFill(['customer_access' => $access, 'is_admin' => $admin])->save();
        Sanctum::actingAs($user);

        return $user;
    }

    private function upload(Customer $customer, string $name = 'Contract.png')
    {
        return $this->postJson("/api/customers/{$customer->id}/files", ['file' => UploadedFile::fake()->image($name)]);
    }

    public function test_an_editor_adds_a_customer_with_every_detail(): void
    {
        $user = $this->as('edit');

        $id = $this->postJson('/api/customers', self::DETAILS)->assertCreated()->assertJson(self::DETAILS)->json('id');
        $this->getJson("/api/customers/{$id}")->assertOk()->assertJson([...self::DETAILS, 'created_by' => $user->name, 'files' => []]);
    }

    public function test_only_the_client_name_is_required(): void
    {
        $this->as('edit');

        $this->postJson('/api/customers', ['company_name' => 'X'])->assertUnprocessable()->assertJsonValidationErrors('client_name');
        $id = $this->postJson('/api/customers', ['client_name' => ' Ben ', 'tin' => ''])->assertCreated()
            ->assertJsonPath('client_name', 'Ben')->assertJsonPath('tin', null)->json('id');

        $this->patchJson("/api/customers/{$id}", ['contact_email' => 'nope', 'acquired_on' => '2026-13-01'])
            ->assertJsonValidationErrors(['contact_email', 'acquired_on']);
        $this->patchJson("/api/customers/{$id}", ['client_name' => ''])->assertJsonValidationErrors('client_name');
        $this->patchJson("/api/customers/{$id}", ['tin' => '1'])->assertOk()->assertJsonPath('tin', '1')->assertJsonPath('client_name', 'Ben');
    }

    public function test_the_list_is_in_name_order_with_file_counts(): void
    {
        $this->as('edit');
        Customer::factory()->create(['client_name' => 'Zoe']);
        $al = Customer::factory()->create(['client_name' => 'al']);
        $this->upload($al)->assertCreated();

        $this->getJson('/api/customers')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.client_name', 'al')->assertJsonPath('0.files_count', 1)->assertJsonPath('1.client_name', 'Zoe');
    }

    public function test_people_without_access_get_nothing(): void
    {
        $customer = Customer::factory()->create();
        $this->getJson('/api/customers')->assertUnauthorized();

        $this->as(null);
        $this->getJson('/api/auth/me')->assertJsonPath('customers', 'none');
        $this->getJson('/api/customers')->assertForbidden();
        $this->getJson("/api/customers/{$customer->id}")->assertForbidden();
        $this->postJson('/api/customers', self::DETAILS)->assertForbidden();
        $this->upload($customer)->assertForbidden();
    }

    public function test_viewers_can_look_but_not_change(): void
    {
        $customer = Customer::factory()->create();
        $this->as('edit');
        $file = $this->upload($customer)->json('id');

        $this->as('view');
        $this->getJson('/api/customers')->assertOk();
        $this->getJson("/api/customers/{$customer->id}")->assertOk()->assertJsonPath('files.0.can.delete', false);
        $this->postJson('/api/customers', self::DETAILS)->assertForbidden();
        $this->patchJson("/api/customers/{$customer->id}", ['tin' => '1'])->assertForbidden();
        $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();
        $this->deleteJson("/api/customer-files/{$file}")->assertForbidden();
        $this->upload($customer)->assertForbidden();
    }

    public function test_files_open_through_signed_links_only(): void
    {
        $this->as('edit');
        $customer = Customer::factory()->create();
        $file = $this->upload($customer)->assertCreated()->assertJsonPath('name', 'Contract.png')->assertJsonPath('can.delete', true);

        $this->get($file->json('url'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->getJson('/api/customer-files/'.$file->json('id'))->assertForbidden();
        $this->postJson("/api/customers/{$customer->id}/files", ['file' => UploadedFile::fake()->create('run.exe', 5)])->assertUnprocessable();

        $path = CustomerFile::sole()->path;
        $this->deleteJson('/api/customer-files/'.$file->json('id'))->assertNoContent();
        Storage::disk(TaskAttachment::DISK)->assertMissing($path);
    }

    public function test_only_admins_delete_a_customer_and_its_files_go_too(): void
    {
        $this->as('edit');
        $customer = Customer::factory()->create();
        $this->upload($customer);
        $path = CustomerFile::sole()->path;
        $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();

        $this->as(null, admin: true);
        $this->deleteJson("/api/customers/{$customer->id}")->assertNoContent();
        $this->assertSame(0, CustomerFile::count());
        Storage::disk(TaskAttachment::DISK)->assertMissing($path);
    }

    public function test_admins_choose_who_gets_in(): void
    {
        $bo = User::factory()->create();
        $this->as('edit');
        $this->patchJson("/api/users/{$bo->id}", ['customers' => 'edit'])->assertForbidden();

        $admin = $this->as(null, admin: true);
        $this->patchJson("/api/users/{$bo->id}", ['customers' => 'view'])->assertOk()->assertJsonPath('customers', 'view');
        $this->patchJson("/api/users/{$bo->id}", ['customers' => 'view'])->assertOk();
        $this->patchJson("/api/users/{$bo->id}", ['customers' => 'none'])->assertOk()->assertJsonPath('customers', 'none');
        $this->patchJson("/api/users/{$bo->id}", ['customers' => 'all'])->assertUnprocessable();
        $this->patchJson("/api/users/{$admin->id}", ['customers' => 'none'])->assertUnprocessable();

        $this->assertSame([['access' => 'view'], ['access' => 'none']], AccessChange::where('type', 'customers_changed')->orderBy('id')->pluck('properties')->all());
    }
}
