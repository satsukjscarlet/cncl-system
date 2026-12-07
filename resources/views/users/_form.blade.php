@csrf

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Chưa lưu được tài khoản.</strong>
        <ul class="mb-0">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif

<div class="user-editor-context" data-existing-external="{{ isset($user) && $user->isExternalAccount() ? '1' : '0' }}" data-existing-signer="{{ isset($user) && $user->can('certificate.sign') ? '1' : '0' }}" data-username-url="{{ route('users.check-username') }}" data-user-id="{{ $user->id ?? '' }}" data-unit-url="{{ route('users.sales-unit-options') }}"></div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="account_name">Họ tên <span class="text-danger">*</span></label>
            <input type="text" id="account_name" name="name" maxlength="255" autocomplete="name"
                class="form-control @error('name') is-invalid @enderror"
                value="{{ old('name', $user->name ?? '') }}" required>
            @error('name')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="account_username">Tên đăng nhập <span class="text-danger">*</span></label>
            <input type="text" id="account_username" name="username" maxlength="100" autocomplete="off" spellcheck="false"
                class="form-control @error('username') is-invalid @enderror"
                value="{{ old('username', $user->username ?? '') }}" required>
            <small class="user-username-feedback d-block" aria-live="polite"></small>
            @error('username')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="account_email">Email <span class="text-danger user-email-required" hidden>*</span></label>
            <input type="email" id="account_email" name="email" maxlength="255" autocomplete="email"
                class="form-control @error('email') is-invalid @enderror"
                value="{{ old('email', $user->email ?? '') }}">
            @error('email')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="text-muted">Tài khoản Trung tâm / Đơn vị bán hàng cần email để gửi yêu cầu sang DVKH.</small>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label for="account_role">Vai trò <span class="text-danger">*</span></label>
            <select id="account_role" name="role" class="form-control @error('role') is-invalid @enderror select2" required>
                <option value="">-- Chọn vai trò --</option>
                @foreach($roles as $role)
                    @continue($role->name === 'DonViBanHang' && !auth()->user()->hasRole('Admin'))
                    <option value="{{ $role->name }}"
                        data-can-sign="{{ $role->permissions->contains('name', 'certificate.sign') || in_array($role->name, ['Admin', 'TruongPTN'], true) ? '1' : '0' }}"
                        {{ old('role', isset($user) ? $user->roles->first()?->name : '') == $role->name ? 'selected' : '' }}>
                        {{ app(\App\Services\PermissionCatalog::class)->roleLabels()[$role->name] ?? $role->name }}
                    </option>
                @endforeach
            </select>
            @error('role')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>Định danh tài khoản VNPT SmartCA</label>
            <input type="text" name="smartca_user_id"
                class="form-control @error('smartca_user_id') is-invalid @enderror"
                value="{{ old('smartca_user_id', $user->smartca_user_id ?? '') }}"
                placeholder="CCCD/MST/Số điện thoại theo tài khoản VNPT SmartCA">
            @error('smartca_user_id')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
            <small class="text-muted">
                Dùng khi ký số VNPT SmartCA. Không nhập username nội bộ nếu SmartCA không cấp định danh đó.
            </small>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="account_center">Trung tâm phân phối</label>
            <select id="account_center" name="distribution_center_id" class="form-control @error('distribution_center_id') is-invalid @enderror select2">
                <option value="">-- Không gán trung tâm --</option>
                @foreach($centers as $center)
                    <option value="{{ $center->id }}"
                        {{ old('distribution_center_id', $user->distribution_center_id ?? '') == $center->id ? 'selected' : '' }}>
                        {{ $center->code }} - {{ $center->name }}
                    </option>
                @endforeach
            </select>
            @error('distribution_center_id')
                <span class="invalid-feedback d-block">{{ $message }}</span>
            @enderror
            <small class="text-muted">
                Bắt buộc chọn cho tài khoản Trung tâm. Tài khoản Đơn vị bán hàng lấy Trung tâm theo đơn vị đã chọn.
            </small>
        </div>
    </div>

    <div class="col-md-6">
        <label>Trạng thái</label>
        <div class="custom-control custom-switch mt-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1"
                class="custom-control-input" id="is_active"
                {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
            <label class="custom-control-label" for="is_active">
                Tài khoản đang hoạt động
            </label>
        </div>
    </div>
</div>

@role('Admin')
    <div class="form-group">
        <label for="user_sales_unit_id">Đơn vị bán hàng (vai trò Đơn vị bán hàng)</label>
        <select id="user_sales_unit_id" name="sales_unit_id" class="form-control js-user-unit">
            <option value="">-- Chọn đơn vị bán hàng --</option>
            @foreach(($salesUnits ?? collect()) as $unit)
                <option value="{{ $unit->id }}" @selected((string) old('sales_unit_id', $user->sales_unit_id ?? '') === (string) $unit->id)>{{ $unit->distributionCenter?->code }} - {{ $unit->code }} - {{ $unit->name }}</option>
            @endforeach
        </select>
        @error('sales_unit_id')<span class="text-danger small">{{ $message }}</span>@enderror
    </div>
    <details class="user-work-settings" @if($errors->hasAny(['work_department', 'work_report_scope', 'work_report_departments'])) open @endif>
    <summary class="font-weight-bold">Phạm vi báo cáo công việc</summary>
    <div class="row">
        <div class="col-md-6 form-group">
            <label for="work_department">Phòng ban trực thuộc</label>
            <select id="work_department" name="work_department" class="form-control select2">
                <option value="">Theo vai trò DVKH / PTN hiện có</option>
                @foreach(\App\Services\WorkReportAccess::DEPARTMENTS as $value => $label)
                    <option value="{{ $value }}" @selected(old('work_department', $user->work_department ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('work_department')<span class="text-danger small">{{ $message }}</span>@enderror
        </div>
        <div class="col-md-6 form-group">
            <label for="work_report_scope">Quyền xem công việc</label>
            <select id="work_report_scope" name="work_report_scope" class="form-control select2">
                @foreach(['' => 'Mặc định theo vai trò', 'self' => 'Chỉ bản thân trong phòng trực thuộc', 'team' => 'Các phòng được chỉ định', 'all' => 'Toàn hệ thống (nội bộ)'] as $value => $label)
                    <option value="{{ $value }}" @selected((old('work_report_scope', $user->work_report_scope ?? '') ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('work_report_scope')<span class="text-danger small">{{ $message }}</span>@enderror
        </div>
    </div>
    <fieldset class="form-group user-report-departments">
        <legend class="h6 font-weight-bold">Phòng được quản lý báo cáo</legend>
        <input type="hidden" name="work_report_departments" value="">
        @foreach(\App\Services\WorkReportAccess::DEPARTMENTS as $value => $label)
            <div class="form-check form-check-inline">
                <input type="checkbox" class="form-check-input" id="work-manage-{{ $value }}" name="work_report_departments[]" value="{{ $value }}" @checked(in_array($value, (array) old('work_report_departments', $user->work_report_departments ?? []), true))>
                <label class="form-check-label" for="work-manage-{{ $value }}">{{ $label }}</label>
            </div>
        @endforeach
        @error('work_report_departments')<div class="text-danger small">{{ $message }}</div>@enderror
    </fieldset>
    <p class="text-muted small">Chỉ Admin được sửa cấu hình này. Danh sách phòng quản lý chỉ áp dụng khi chọn “Các phòng được chỉ định”. Trung tâm vẫn bị chặn; Admin luôn xem toàn hệ thống. Vai trò khác chưa có phòng phải được gán phòng trước khi xem cá nhân.</p>
    </details>
@endrole

@if(!isset($user))
    <hr>

    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label>Mật khẩu <span class="text-danger">*</span></label>
            <input type="password" name="password"
                    class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" minlength="8" required>
                @error('password')
                    <span class="invalid-feedback">{{ $message }}</span>
                @enderror
                <small class="text-muted">Tối thiểu 8 ký tự.</small>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Nhập lại mật khẩu <span class="text-danger">*</span></label>
                <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required>
            </div>
        </div>
    </div>
@endif

<hr>

<div class="d-flex justify-content-end">
    <a href="{{ route('users.index') }}" class="btn btn-default mr-2">
        <i class="fas fa-arrow-left"></i> Quay lại
    </a>

    @if(!isset($user))
        <button class="btn btn-outline-primary mr-2" name="save_action" value="create_another"><i class="fas fa-user-plus mr-1"></i> Lưu và tạo tiếp</button>
    @endif
    <button class="btn btn-primary" name="save_action" value="save">
        <i class="fas fa-save"></i> Lưu dữ liệu
    </button>
</div>
