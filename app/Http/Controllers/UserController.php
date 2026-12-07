<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityLogger;
use App\Models\DistributionCenter;
use App\Models\SalesUnit;
use App\Models\User;
use App\Services\SessionSecurityService;
use App\Services\WorkReportAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with([
            'roles',
            'distributionCenter',
            'salesUnit',
        ]);

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('users.name', 'like', '%'.$request->keyword.'%')
                    ->orWhere('users.username', 'like', '%'.$request->keyword.'%')
                    ->orWhere('users.email', 'like', '%'.$request->keyword.'%');
            });
        }

        if ($request->filled('role')) {
            $query->role($request->role);
        }

        if ($request->filled('distribution_center_id')) {
            $query->where('users.distribution_center_id', $request->distribution_center_id);
        }

        if ($request->status !== null && $request->status !== '') {
            $query->where('users.is_active', $request->status);
        }

        [$sort, $direction] = $this->sortInput($request, [
            'name',
            'username',
            'email',
            'is_active',
            'created_at',
            'center',
        ]);

        if ($sort === 'center') {
            $query->leftJoin('distribution_centers as sort_centers', 'sort_centers.id', '=', 'users.distribution_center_id')
                ->select('users.*')
                ->orderBy('sort_centers.name', $direction)
                ->orderBy('users.name');
        } else {
            $query->orderBy('users.'.$sort, $direction)
                ->orderBy('users.id', 'desc');
        }

        $users = $query->paginate(15)->withQueryString();

        $roles = Role::orderBy('name')->get();
        $centers = DistributionCenter::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'centers'));
    }

    public function options(Request $request)
    {
        $term = trim((string) $request->input('q', ''));

        $users = User::with('distributionCenter')
            ->when(auth()->user()->hasRole('TrungTam'), function ($query) {
                $query->where('distribution_center_id', auth()->user()->distribution_center_id);
            })
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', '%'.$term.'%')
                        ->orWhere('username', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%');
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json([
            'results' => $users
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'text' => $this->userOptionText($user),
                ])
                ->values(),
        ]);
    }

    public function create()
    {
        return view('users.create', $this->formData());
    }

    public function salesUnitOptions(Request $request)
    {
        abort_unless($request->user()->hasRole('Admin'), 403);
        $data = $request->validate(['distribution_center_id' => ['required', 'integer', 'exists:distribution_centers,id'],
            'q' => ['nullable', 'string', 'max:255'], 'page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        $term = trim($data['q'] ?? '');
        $units = SalesUnit::where('distribution_center_id', $data['distribution_center_id'])->where('is_active', true)
            ->whereHas('distributionCenter', fn ($q) => $q->where('is_active', true))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('code', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%')))
            ->orderBy('name')->orderBy('id')->paginate(20, ['id', 'code', 'name', 'distribution_center_id']);

        return response()->json(['results' => $units->map(fn ($unit) => ['id' => $unit->id, 'text' => $unit->code.' - '.$unit->name]),
            'pagination' => ['more' => $units->hasMorePages()]]);
    }

    public function checkUsername(Request $request)
    {
        $data = $request->validate(['username' => ['required', 'string', 'max:100'], 'exclude_id' => ['nullable', 'integer', 'exists:users,id']]);
        if (! empty($data['exclude_id'])) {
            abort_unless($request->user()->can('user.update'), 403);
        }
        $taken = User::where('username', trim($data['username']))
            ->when(! empty($data['exclude_id']), fn ($q) => $q->where('id', '!=', $data['exclude_id']))->exists();

        return response()->json(['available' => ! $taken, 'message' => $taken ? 'Tên đăng nhập đã được sử dụng.' : 'Tên đăng nhập có thể sử dụng.'])
            ->header('Cache-Control', 'no-store, private');
    }

    private function formData(?User $user = null): array
    {
        $roles = Role::with('permissions')->where('guard_name', 'web')->orderBy('name')->get();
        $centers = DistributionCenter::where(fn ($q) => $q->where('is_active', true)
            ->when($user?->distribution_center_id, fn ($q) => $q->orWhere('id', $user->distribution_center_id)))->orderBy('name')->get();
        $selectedId = old('sales_unit_id', $user?->sales_unit_id);
        $salesUnits = SalesUnit::withTrashed()->with('distributionCenter')->whereKey($selectedId ?: -1)->get();

        return compact('roles', 'centers', 'salesUnits', 'user');
    }

    public function store(Request $request)
    {
        $data = $this->validatedUserData($request, null, true);

        $user = DB::transaction(function () use ($request, $data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'smartca_user_id' => $data['smartca_user_id'] ?? null,
                'distribution_center_id' => $data['distribution_center_id'] ?? null,
                'password' => Hash::make($data['password']),
                'is_active' => $request->boolean('is_active'),
            ]);

            $user->syncRoles([$data['role']]);
            $user->forceFill(['sales_unit_id' => $data['sales_unit_id'] ?? null])->save();
            $this->saveWorkReportSettings($user, $data);

            ActivityLogger::log(
                'Người dùng',
                'create',
                'Tạo người dùng: '.$user->username,
                null,
                $this->userAuditData($user),
                $user
            );

            return $user;
        });

        return redirect()
            ->route(($data['save_action'] ?? '') === 'create_another' ? 'users.create' : 'users.index')
            ->with('success', 'Đã tạo tài khoản '.$user->username.'.');
    }

    public function show(User $user)
    {
        return redirect()->route('users.edit', $user);
    }

    public function edit(User $user)
    {
        abort_if($user->isSalesUnit() && ! auth()->user()->hasRole('Admin'), 403);

        return view('users.edit', $this->formData($user));
    }

    public function update(Request $request, User $user)
    {
        $oldData = $this->userAuditData($user);
        $wasActive = (bool) $user->is_active;
        $data = $this->validatedUserData($request, $user);
        $assignmentChanged = (int) $user->sales_unit_id !== (int) ($data['sales_unit_id'] ?? null)
            || (int) $user->distribution_center_id !== (int) ($data['distribution_center_id'] ?? null)
            || ! $user->hasRole($data['role']);

        DB::transaction(function () use ($request, $data, $user, $oldData) {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'smartca_user_id' => $data['smartca_user_id'] ?? null,
                'distribution_center_id' => $data['distribution_center_id'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if (! $user->hasRole($data['role'])) {
                $user->syncRoles([$data['role']]);
            }
            $user->forceFill(['sales_unit_id' => $data['sales_unit_id'] ?? null])->save();
            $this->saveWorkReportSettings($user, $data);

            ActivityLogger::log(
                'Người dùng',
                'update',
                'Cập nhật người dùng: '.$user->username,
                $oldData,
                $this->userAuditData($user->fresh(['roles', 'distributionCenter'])),
                $user
            );
        });

        if (($wasActive && ! $user->is_active) || $assignmentChanged) {
            app(SessionSecurityService::class)->revokeUserSessions($user);
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'Cập nhật người dùng thành công.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Không thể xóa tài khoản đang đăng nhập.');
        }

        $oldData = $this->userAuditData($user);

        $user->delete();

        ActivityLogger::log(
            'Người dùng',
            'delete',
            'Xóa người dùng: '.$oldData['username'],
            $oldData
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'Xóa người dùng thành công.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', Password::min(8), 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
        ]);

        app(SessionSecurityService::class)->revokeUserSessions(
            $user,
            auth()->id() === $user->id ? $request->session()->getId() : null
        );

        ActivityLogger::log(
            'Người dùng',
            'reset_password',
            'Đặt lại mật khẩu người dùng: '.$user->username,
            null,
            ['username' => $user->username],
            $user
        );

        return redirect()
            ->route('users.edit', $user)
            ->with('success', 'Đặt lại mật khẩu thành công.');
    }

    public function toggleActive(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->with('error', 'Không thể khóa chính tài khoản đang đăng nhập.');
        }

        $oldData = $this->userAuditData($user);

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        if (! $user->is_active) {
            app(SessionSecurityService::class)->revokeUserSessions($user);
        }

        ActivityLogger::log(
            'Người dùng',
            $user->is_active ? 'activate' : 'deactivate',
            ($user->is_active ? 'Mở khóa tài khoản: ' : 'Khóa tài khoản: ').$user->username,
            $oldData,
            $this->userAuditData($user->fresh(['roles', 'distributionCenter'])),
            $user
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'Cập nhật trạng thái tài khoản thành công.');
    }

    private function validatedUserData(Request $request, ?User $user = null, bool $creating = false): array
    {
        abort_if($user?->isSalesUnit() && ! $request->user()->hasRole('Admin'), 403);
        $centerProvided = $request->filled('distribution_center_id');
        if ($user) {
            $request->mergeIfMissing(['email' => $user->email, 'smartca_user_id' => $user->smartca_user_id,
                'distribution_center_id' => $user->distribution_center_id, 'sales_unit_id' => $user->sales_unit_id]);
        }
        $external = in_array($request->input('role'), ['TrungTam', 'DonViBanHang'], true);
        $requireEmail = $external && ($creating || ! $user?->isExternalAccount());
        $request->merge(['name' => is_string($request->name) ? trim($request->name) : $request->name,
            'username' => is_string($request->username) ? trim($request->username) : $request->username,
            'email' => is_string($request->email) ? (trim($request->email) ?: null) : $request->email]);
        $workFields = ['work_department', 'work_report_scope', 'work_report_departments'];
        if ($request->hasAny($workFields)) {
            abort_unless($request->user()->hasRole('Admin'), 403);
            if (! Schema::hasColumns('users', $workFields)) {
                throw ValidationException::withMessages(['work_report_scope' => 'Cần chạy migration bổ sung phạm vi báo cáo công việc trước khi lưu cấu hình.']);
            }
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => [$requireEmail ? 'required' : 'nullable', 'email', 'max:255'],
            'smartca_user_id' => 'nullable|string|max:100',
            'distribution_center_id' => 'nullable|exists:distribution_centers,id',
            'sales_unit_id' => ['nullable', 'integer', 'exists:sales_units,id'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'save_action' => ['nullable', Rule::in(['save', 'create_another'])],
            'password' => $creating ? ['required', Password::min(8), 'confirmed'] : ['nullable'],
            'work_department' => ['nullable', Rule::in(array_keys(WorkReportAccess::DEPARTMENTS))],
            'work_report_scope' => ['nullable', Rule::in(['self', 'team', 'all'])],
            'work_report_departments' => ['nullable', 'array'],
            'work_report_departments.*' => ['required', 'distinct', Rule::in(array_keys(WorkReportAccess::DEPARTMENTS))],
        ], [
            'email.required' => 'Tài khoản Trung tâm / Đơn vị bán hàng mới phải có email.',
            'username.unique' => 'Tên đăng nhập đã được sử dụng.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ], ['name' => 'họ tên', 'username' => 'tên đăng nhập', 'email' => 'email', 'role' => 'vai trò',
            'password' => 'mật khẩu', 'distribution_center_id' => 'Trung tâm', 'sales_unit_id' => 'đơn vị bán hàng']);

        $effectiveScope = array_key_exists('work_report_scope', $data) ? $data['work_report_scope'] : $user?->work_report_scope;
        $effectiveDepartments = array_key_exists('work_report_departments', $data) ? $data['work_report_departments'] : $user?->work_report_departments;
        if ($request->hasAny($workFields) && $effectiveScope === 'team' && empty($effectiveDepartments)) {
            throw ValidationException::withMessages(['work_report_departments' => 'Chọn ít nhất một phòng được quản lý báo cáo.']);
        }
        if ($request->hasAny(['work_report_scope', 'work_report_departments'])) {
            $data['work_report_departments'] = $effectiveScope === 'team' ? $effectiveDepartments : null;
        }

        if ($data['role'] === 'TrungTam' && empty($data['distribution_center_id'])) {
            validator([], [])->after(function ($validator) {
                $validator->errors()->add('distribution_center_id', 'Tài khoản Trung tâm phải được gán trung tâm phân phối.');
            })->validate();
        }

        if ($data['role'] === 'TrungTam') {
            $unchanged = $user?->hasRole('TrungTam') && (int) $user->distribution_center_id === (int) $data['distribution_center_id'];
            if (! $unchanged && ! DistributionCenter::whereKey($data['distribution_center_id'])->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['distribution_center_id' => 'Chọn Trung tâm đang hoạt động.']);
            }
        }

        if ($data['role'] === 'DonViBanHang') {
            abort_unless($request->user()->hasRole('Admin'), 403);
            $unit = SalesUnit::withTrashed()->with('distributionCenter')->find($data['sales_unit_id'] ?? 0);
            $unchanged = $user?->hasRole('DonViBanHang') && $unit && (int) $user->sales_unit_id === $unit->id
                && (int) $user->distribution_center_id === (int) $unit->distribution_center_id;
            if (! $unit || (! $unchanged && ($unit->trashed() || ! $unit->is_active || ! $unit->distributionCenter?->is_active))) {
                throw ValidationException::withMessages(['sales_unit_id' => 'Chọn đơn vị bán hàng đang hoạt động thuộc Trung tâm đang hoạt động.']);
            }
            if ($centerProvided && (int) $data['distribution_center_id'] !== (int) $unit->distribution_center_id) {
                throw ValidationException::withMessages(['sales_unit_id' => 'Đơn vị bán hàng không thuộc Trung tâm đã chọn.']);
            }
            $data['distribution_center_id'] = $unit->distribution_center_id;
        } else {
            $data['sales_unit_id'] = null;
        }

        if (! in_array($data['role'], ['TrungTam', 'DonViBanHang'], true)) {
            $data['distribution_center_id'] = null;
        }

        return $data;
    }

    private function saveWorkReportSettings(User $user, array $data): void
    {
        $settings = array_intersect_key($data, array_flip(['work_department', 'work_report_scope', 'work_report_departments']));
        if ($settings) {
            $user->forceFill($settings)->save();
        }
    }

    private function userOptionText(User $user): string
    {
        return collect([
            $user->name,
            $user->username,
            $user->distributionCenter?->code,
        ])
            ->filter()
            ->implode(' - ');
    }

    private function userAuditData(User $user): array
    {
        $user->loadMissing(['roles', 'distributionCenter']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'smartca_user_id' => $user->smartca_user_id,
            'role' => $user->roles->pluck('name')->implode(', '),
            'distribution_center' => $user->distributionCenter?->code,
            'sales_unit_id' => $user->sales_unit_id,
            'is_active' => $user->is_active,
            'work_department' => $user->work_department,
            'work_report_scope' => $user->work_report_scope,
            'work_report_departments' => $user->work_report_departments,
        ];
    }
}
