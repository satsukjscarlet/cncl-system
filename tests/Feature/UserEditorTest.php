<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLoginDeviceIsApproved;
use App\Models\SalesUnit;
use App\Models\User;
use Database\Seeders\DistributionCenterSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureLoginDeviceIsApproved::class);
        $this->seed([PermissionSeeder::class, DistributionCenterSeeder::class, UserSeeder::class]);
        $this->actingAs(User::where('username', 'admin')->firstOrFail());
    }

    private function payload(): array
    {
        return ['name' => 'Test editor', 'username' => 'editor_new', 'role' => 'DVKH', 'is_active' => 1,
            'password' => 'Secure1234', 'password_confirmation' => 'Secure1234'];
    }

    public function test_external_email_is_required_but_internal_accounts_can_save_and_create_another(): void
    {
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        $this->post(route('users.store'), array_merge($this->payload(), ['role' => 'TrungTam', 'distribution_center_id' => $center->distribution_center_id]))
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['username' => 'editor_new']);
        $this->post(route('users.store'), array_merge($this->payload(), ['save_action' => 'create_another']))->assertRedirect(route('users.create'));
        $this->assertDatabaseHas('users', ['username' => 'editor_new', 'email' => null]);
    }

    public function test_edit_preserves_legacy_email_hidden_settings_and_additional_roles(): void
    {
        $target = User::where('username', 'trungtam_np')->firstOrFail();
        $target->forceFill(['email' => null, 'smartca_user_id' => 'existing-ca', 'work_report_scope' => 'self'])->save();
        $target->assignRole('Viewer');
        $this->put(route('users.update', $target), ['name' => $target->name, 'username' => $target->username,
            'role' => 'TrungTam', 'is_active' => 1])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
        $target->refresh();
        $this->assertNull($target->email);
        $this->assertSame('existing-ca', $target->smartca_user_id);
        $this->assertSame('self', $target->work_report_scope);
        $this->assertTrue($target->hasRole('Viewer'));
    }

    public function test_unit_options_are_scoped_and_mismatched_assignment_is_rejected(): void
    {
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        $other = User::where('username', 'trungtam_hp')->firstOrFail();
        $unit = SalesUnit::create(['code' => 'EDITOR-A', 'name' => 'Editor unit', 'distribution_center_id' => $center->distribution_center_id, 'is_active' => true]);
        SalesUnit::create(['code' => 'EDITOR-B', 'name' => 'Inactive unit', 'distribution_center_id' => $center->distribution_center_id, 'is_active' => false]);
        $this->getJson(route('users.sales-unit-options', ['distribution_center_id' => $center->distribution_center_id]))
            ->assertOk()->assertJsonCount(1, 'results')->assertJsonPath('results.0.id', $unit->id);
        $this->getJson(route('users.sales-unit-options', ['distribution_center_id' => $other->distribution_center_id]))->assertOk()->assertJsonCount(0, 'results');
        $this->post(route('users.store'), array_merge($this->payload(), ['role' => 'DonViBanHang', 'email' => 'new@example.com',
            'distribution_center_id' => $other->distribution_center_id, 'sales_unit_id' => $unit->id]))->assertSessionHasErrors('sales_unit_id');
        $this->assertDatabaseMissing('users', ['username' => 'editor_new']);
        $this->actingAs($center)->getJson(route('users.sales-unit-options', ['distribution_center_id' => $center->distribution_center_id]))->assertForbidden();
    }

    public function test_username_check_and_create_edit_views_render(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->getJson(route('users.check-username', ['username' => 'admin']))->assertOk()->assertJsonPath('available', false);
        $this->getJson(route('users.check-username', ['username' => 'admin', 'exclude_id' => $admin->id]))->assertOk()->assertJsonPath('available', true);
        foreach (['user-editor-create' => route('users.create'), 'user-editor-edit' => route('users.edit', $admin)] as $name => $url) {
            $response = $this->get($url)->assertOk()->assertSee('user-editor.js', false);
            if ($directory = getenv('CNCL_SUPPLEMENT_UI_SNAPSHOT_DIR')) {
                if (! is_dir($directory)) {
                    mkdir($directory, 0777, true);
                }
                file_put_contents($directory.'/'.$name.'.html', $response->getContent());
            }
        }
    }

    public function test_unchanged_inactive_unit_can_be_preserved_but_cannot_be_assigned_to_a_new_account(): void
    {
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        $unit = SalesUnit::create(['code' => 'LEGACY', 'name' => 'Legacy unit', 'distribution_center_id' => $center->distribution_center_id, 'is_active' => false]);
        $target = User::factory()->create(['distribution_center_id' => $center->distribution_center_id]);
        $target->forceFill(['sales_unit_id' => $unit->id])->save();
        $target->assignRole('DonViBanHang');
        $this->put(route('users.update', $target), ['name' => $target->name, 'username' => $target->username,
            'role' => 'DonViBanHang', 'is_active' => 1])->assertSessionHasNoErrors()->assertRedirect(route('users.index'));
        $this->assertSame($unit->id, $target->fresh()->sales_unit_id);
        $this->post(route('users.store'), array_merge($this->payload(), ['role' => 'DonViBanHang', 'sales_unit_id' => $unit->id,
            'email' => 'new@example.com']))->assertSessionHasErrors('sales_unit_id');
    }

    public function test_unit_search_paginates_without_loading_the_entire_catalog_into_form(): void
    {
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        foreach (range(1, 22) as $number) {
            SalesUnit::create(['code' => 'PAGE-'.$number, 'name' => sprintf('Unit %02d', $number),
                'distribution_center_id' => $center->distribution_center_id, 'is_active' => true]);
        }
        $params = ['distribution_center_id' => $center->distribution_center_id];
        $this->getJson(route('users.sales-unit-options', $params))->assertOk()->assertJsonCount(20, 'results')->assertJsonPath('pagination.more', true);
        $this->getJson(route('users.sales-unit-options', $params + ['page' => 2]))->assertOk()->assertJsonCount(2, 'results')->assertJsonPath('pagination.more', false);
        $this->getJson(route('users.sales-unit-options', $params + ['q' => 'PAGE-22']))->assertOk()->assertJsonCount(1, 'results');
        $this->get(route('users.create'))->assertOk()->assertDontSee('PAGE-22');
    }

    public function test_switching_internal_account_to_external_requires_email_and_role_change_clears_unit(): void
    {
        $target = User::where('username', 'dvkh')->firstOrFail();
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        $target->update(['email' => null]);
        $payload = ['name' => $target->name, 'username' => $target->username, 'role' => 'TrungTam',
            'distribution_center_id' => $center->distribution_center_id, 'is_active' => 1];
        $this->put(route('users.update', $target), $payload)->assertSessionHasErrors('email');
        $this->assertTrue($target->fresh()->hasRole('DVKH'));
        $this->put(route('users.update', $target), $payload + ['email' => 'valid@example.com'])->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->hasRole('TrungTam'));
        $this->put(route('users.update', $target), array_merge($payload, ['role' => 'DVKH']))->assertSessionHasNoErrors();
        $this->assertNull($target->fresh()->distribution_center_id);
        $this->assertNull($target->sales_unit_id);
    }
}
