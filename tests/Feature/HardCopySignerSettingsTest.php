<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLoginDeviceIsApproved;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DistributionCenterSeeder;
use Database\Seeders\HardCopySignerPermissionSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HardCopySignerSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const PERMISSION = 'setting.hard_copy_signer.update';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(EnsureLoginDeviceIsApproved::class);
        $this->seed([PermissionSeeder::class, DistributionCenterSeeder::class, UserSeeder::class]);
        SystemSetting::setValue('hard_copy_signer_name', 'Vũ Thị Diệu Thúy');
        SystemSetting::setValue('certificate_mail_cc_extra', 'private@example.com');
        SystemSetting::setValue('login_device_max_per_user', 3);
    }

    private function actor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(self::PERMISSION);

        return $user;
    }

    private function generalPayload(): array
    {
        return ['login_device_max_per_user' => 3, 'smartca_signature_render_mode' => 0,
            'smartca_signature_font_size' => 11, 'smartca_signature_font_color' => '#b00020',
            'smartca_signature_text' => 'Ký điện tử', 'smartca_signature_page_mode' => 'last',
            'smartca_signature_rectangle' => '315,150,565,220'];
    }

    public function test_dedicated_permission_opens_only_the_signer_section_and_menu(): void
    {
        $response = $this->actingAs($this->actor())->get(route('system-settings.index'))->assertOk()
            ->assertSee('Lưu tên người ký')->assertSee('Cấu hình hệ thống')
            ->assertSee('href="'.route('system-settings.index').'"', false)
            ->assertDontSee('name="certificate_mail_cc_extra"', false)
            ->assertDontSee('private@example.com')->assertDontSee('name="smartca_signature_text"', false)
            ->assertDontSee('name="login_device_max_per_user"', false)
            ->assertDontSee('TEST-SLA');
        $this->snapshot('settings-signer-only', $response->getContent());
    }

    public function test_dedicated_save_changes_only_the_name_and_records_audit(): void
    {
        $actor = $this->actor();
        $this->actingAs($actor)->post(route('system-settings.hard-copy-signer.update'), [
            'hard_copy_signer_name' => '  Nguyễn Thị Lan  ', 'login_device_max_per_user' => 20,
            'certificate_mail_cc_extra' => 'changed@example.com', 'smartca_signature_text' => 'Changed',
        ])->assertSessionHasNoErrors()->assertRedirect(route('system-settings.index'));
        $this->assertSame('Nguyễn Thị Lan', SystemSetting::getValue('hard_copy_signer_name'));
        foreach ([\App\Services\HardCopyCertificatePdfService::class, \App\Services\HardCopyBatchCertificatePdfService::class] as $service) {
            $method = new \ReflectionMethod($service, 'hardCopySignerName');
            $this->assertSame('Nguyễn Thị Lan', $method->invoke(app($service)));
        }
        $this->assertSame('private@example.com', SystemSetting::getValue('certificate_mail_cc_extra'));
        $this->assertSame('3', SystemSetting::getValue('login_device_max_per_user'));
        $this->assertNull(SystemSetting::getValue('smartca_signature_text'));
        $log = Activity::where('description', 'Thay đổi tên người ký trên phiếu in ký tươi')->firstOrFail();
        $this->assertSame($actor->id, $log->causer_id);
        $this->assertSame('Vũ Thị Diệu Thúy', $log->properties['old']['hard_copy_signer_name']);
        $this->assertSame('Nguyễn Thị Lan', $log->properties['new']['hard_copy_signer_name']);
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Nguyễn Thị Lan'])->assertSessionHasNoErrors();
        $this->assertSame(1, Activity::where('description', 'Thay đổi tên người ký trên phiếu in ký tươi')->count());
    }

    public function test_dedicated_permission_cannot_update_general_settings_or_test_data(): void
    {
        $this->actingAs($this->actor())->post(route('system-settings.update'), $this->generalPayload())->assertForbidden();
        $this->post(route('system-settings.test-data.seed'))->assertForbidden();
        $this->post(route('system-settings.test-data.clear'))->assertForbidden();
        $this->assertSame('3', SystemSetting::getValue('login_device_max_per_user'));
    }

    public function test_general_update_permission_does_not_grant_signer_permission(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(['setting.view', 'setting.update']);
        $this->actingAs($user)->get(route('system-settings.index'))->assertOk()->assertDontSee('Lưu tên người ký');
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Not allowed'])->assertForbidden();
        $this->post(route('system-settings.update'), $this->generalPayload() + ['hard_copy_signer_name' => 'Not allowed'])
            ->assertSessionHasErrors('hard_copy_signer_name');
        $this->post(route('system-settings.update'), $this->generalPayload())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Vũ Thị Diệu Thúy', SystemSetting::getValue('hard_copy_signer_name'));
    }

    public function test_role_permission_and_individual_denial_are_honored(): void
    {
        $role = Role::where('name', 'PTN')->firstOrFail();
        $role->givePermissionTo(self::PERMISSION);
        $user = User::where('username', 'ptn')->firstOrFail();
        $this->actingAs($user)->get(route('system-settings.index'))->assertOk();
        $user->forceFill(['permission_denials' => [self::PERMISSION]])->save();
        $this->actingAs($user->fresh())->get(route('system-settings.index'))->assertForbidden();
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Denied'])->assertForbidden();
    }

    public function test_unauthorized_and_external_accounts_cannot_use_the_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('system-settings.index'))->assertForbidden();
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Denied'])->assertForbidden();
        $center = User::where('username', 'trungtam_np')->firstOrFail();
        $center->givePermissionTo(self::PERMISSION);
        $this->actingAs($center)->get(route('system-settings.index'))->assertForbidden();
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Denied'])->assertForbidden();
    }

    public function test_invalid_names_are_rejected_without_changes(): void
    {
        $this->actingAs($this->actor());
        foreach (['', '   ', str_repeat('A', 101), ['array'], "Hai\ndòng", "Tê\x00n"] as $value) {
            $this->postJson(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => $value])
                ->assertUnprocessable()->assertJsonValidationErrors('hard_copy_signer_name');
        }
        $this->assertSame('Vũ Thị Diệu Thúy', SystemSetting::getValue('hard_copy_signer_name'));
        $this->assertSame(0, Activity::where('description', 'Thay đổi tên người ký trên phiếu in ký tươi')->count());
    }

    public function test_admin_default_and_read_only_settings_views_render(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $this->assertTrue($admin->can(self::PERMISSION));
        $response = $this->actingAs($admin)->get(route('system-settings.index'))->assertOk()
            ->assertSee('Lưu tên người ký')->assertSee('name="smartca_signature_text"', false);
        $this->snapshot('settings-signer-admin', $response->getContent());
        $user = User::factory()->create();
        $user->givePermissionTo('setting.view');
        $response = $this->actingAs($user)->get(route('system-settings.index'))->assertOk()->assertDontSee('Lưu tên người ký')->assertSee('<fieldset disabled', false);
        $this->snapshot('settings-signer-readonly', $response->getContent());
        $this->post(route('system-settings.hard-copy-signer.update'), ['hard_copy_signer_name' => 'Denied'])->assertForbidden();
    }

    public function test_narrow_seeder_is_additive_and_idempotent(): void
    {
        $adminRole = Role::where('name', 'Admin')->firstOrFail();
        $adminRole->revokePermissionTo(self::PERMISSION);
        $before = Role::with('permissions')->get()->mapWithKeys(fn ($role) => [$role->name => $role->permissions->pluck('name')->sort()->values()->all()])->all();
        $user = $this->actor();
        $user->forceFill(['permission_denials' => [self::PERMISSION]])->save();
        $this->seed(HardCopySignerPermissionSeeder::class);
        $this->seed(HardCopySignerPermissionSeeder::class);
        foreach (Role::with('permissions')->get() as $role) {
            $expected = collect($before[$role->name])->when($role->name === 'Admin', fn ($items) => $items->push(self::PERMISSION))->sort()->values()->all();
            $this->assertSame($expected, $role->permissions->pluck('name')->sort()->values()->all());
        }
        $this->assertSame([self::PERMISSION], $user->fresh()->permission_denials);
        $this->assertSame('Vũ Thị Diệu Thúy', SystemSetting::getValue('hard_copy_signer_name'));
    }

    private function snapshot(string $name, string $html): void
    {
        if ($directory = getenv('CNCL_SUPPLEMENT_UI_SNAPSHOT_DIR')) {
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory.'/'.$name.'.html', $html);
        }
    }
}
