<section class="card card-success card-outline" aria-labelledby="hard-copy-settings-title">
    <div class="card-header bg-white">
        <h3 id="hard-copy-settings-title" class="card-title"><i class="fas fa-print" aria-hidden="true"></i> Cấu hình phiếu in ký tươi</h3>
    </div>
    @can('setting.hard_copy_signer.update')
        <form method="POST" action="{{ route('system-settings.hard-copy-signer.update') }}" class="cncl-form" data-loading-lock="1">
            @csrf
            <div class="card-body">
                <div class="form-group mb-0">
                    <label for="hard_copy_signer_name">Tên hiển thị tại vùng ký Trưởng phòng thử nghiệm <span class="text-danger">*</span></label>
                    <input type="text" name="hard_copy_signer_name" id="hard_copy_signer_name"
                           class="form-control @error('hard_copy_signer_name') is-invalid @enderror"
                           maxlength="100" required aria-describedby="hard-copy-signer-scope"
                           value="{{ old('hard_copy_signer_name', $hardCopySettings['signer_name']) }}">
                    @error('hard_copy_signer_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1" aria-hidden="true"></i> Lưu tên người ký</button>
            </div>
        </form>
    @else
        <div class="card-body">
            <div class="font-weight-bold mb-1">Tên hiển thị tại vùng ký Trưởng phòng thử nghiệm</div>
            <div>{{ $hardCopySettings['signer_name'] }}</div>
        </div>
    @endcan
    <div id="hard-copy-signer-scope" class="px-3 pb-3 small text-muted">
        Áp dụng cho mẫu In đơn và In bộ được tạo sau khi lưu. Không thay đổi người ký SmartCA hoặc PDF đã ký số.
    </div>
</section>
