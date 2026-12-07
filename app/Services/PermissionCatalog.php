<?php

namespace App\Services;

class PermissionCatalog
{
    public function groups($permissions): array
    {
        $labels = $this->permissionLabels();

        return $permissions
            ->groupBy(fn ($permission) => explode('.', $permission->name)[0])
            ->mapWithKeys(function ($items, string $group) use ($labels) {
                return [
                    $this->groupLabel($group) => $items->map(function ($permission) use ($labels) {
                        return [
                            'name' => $permission->name,
                            'label' => $labels[$permission->name] ?? $permission->name,
                        ];
                    })->values(),
                ];
            })
            ->toArray();
    }

    private function groupLabel(string $group): string
    {
        return [
            'dashboard' => 'Dashboard',
            'distribution_center' => 'Trung tâm phân phối',
            'product_group' => 'Nhóm sản phẩm',
            'product_unit' => 'Đơn vị tính',
            'product' => 'Sản phẩm',
            'quality_standard' => 'Tiêu chuẩn chất lượng',
            'urgent_reason' => 'Lý do yêu cầu gấp',
            'customer' => 'Khách hàng - Công trình',
            'sales_unit' => 'Đơn vị bán hàng',
            'request' => 'Yêu cầu cấp phiếu',
            'dvkh' => 'DVKH',
            'ptn' => 'PTN',
            'certificate' => 'Phiếu CNCL',
            'report' => 'Báo cáo',
            'sla' => 'SLA',
            'setting' => 'Cấu hình hệ thống',
            'user' => 'Người dùng',
            'device' => 'Thiết bị đăng nhập',
            'role_permission' => 'Phân quyền',
            'log' => 'Nhật ký',
        ][$group] ?? $group;
    }

    private function permissionLabels(): array
    {
        return [
            'dashboard.view' => 'Xem dashboard',

            'distribution_center.view' => 'Xem trung tâm phân phối',
            'distribution_center.create' => 'Thêm trung tâm phân phối',
            'distribution_center.update' => 'Sửa trung tâm phân phối',
            'distribution_center.delete' => 'Xóa trung tâm phân phối',

            'product_group.view' => 'Xem nhóm sản phẩm',
            'product_group.create' => 'Thêm nhóm sản phẩm',
            'product_group.update' => 'Sửa nhóm sản phẩm',
            'product_group.delete' => 'Xóa nhóm sản phẩm',
            'product_group.import' => 'Import nhóm sản phẩm',
            'product_group.export' => 'Export nhóm sản phẩm',

            'product_unit.view' => 'Xem đơn vị tính',
            'product_unit.create' => 'Thêm đơn vị tính',
            'product_unit.update' => 'Sửa đơn vị tính',
            'product_unit.delete' => 'Ngừng sử dụng đơn vị tính',

            'product.view' => 'Xem sản phẩm',
            'product.create' => 'Thêm sản phẩm',
            'product.update' => 'Sửa sản phẩm',
            'product.delete' => 'Xóa sản phẩm',
            'product.import' => 'Import sản phẩm',
            'product.export' => 'Export sản phẩm',

            'quality_standard.view' => 'Xem tiêu chuẩn chất lượng',
            'quality_standard.create' => 'Thêm tiêu chuẩn chất lượng',
            'quality_standard.update' => 'Sửa tiêu chuẩn chất lượng',
            'quality_standard.delete' => 'Xóa tiêu chuẩn chất lượng',
            'quality_standard.import' => 'Import tiêu chuẩn chất lượng',
            'quality_standard.export' => 'Export tiêu chuẩn chất lượng',

            'urgent_reason.view' => 'Xem danh mục lý do gấp',
            'urgent_reason.create' => 'Thêm lý do gấp',
            'urgent_reason.update' => 'Sửa lý do gấp',
            'urgent_reason.delete' => 'Ngừng sử dụng lý do gấp',

            'customer.view' => 'Xem khách hàng - công trình',
            'customer.create' => 'Thêm khách hàng - công trình',
            'customer.update' => 'Sửa khách hàng - công trình',
            'customer.delete' => 'Xóa khách hàng - công trình',
            'customer.import' => 'Import khách hàng - công trình',
            'customer.export' => 'Export khách hàng - công trình',

            'sales_unit.view' => 'Xem đơn vị bán hàng',
            'sales_unit.create' => 'Thêm đơn vị bán hàng',
            'sales_unit.update' => 'Sửa đơn vị bán hàng',
            'sales_unit.delete' => 'Ngừng sử dụng đơn vị bán hàng',
            'sales_unit.import' => 'Import đơn vị bán hàng',
            'sales_unit.export' => 'Export đơn vị bán hàng',

            'request.view' => 'Xem yêu cầu cấp phiếu',
            'request.create' => 'Tạo yêu cầu cấp phiếu',
            'request.update' => 'Sửa yêu cầu cấp phiếu',
            'request.delete' => 'Xóa yêu cầu cấp phiếu',

            'dvkh.process' => 'DVKH xử lý yêu cầu',
            'ptn.process' => 'PTN lập phiếu CNCL',

            'certificate.view' => 'Xem phiếu CNCL',
            'certificate.create' => 'Tạo phiếu CNCL',
            'certificate.sign' => 'Ký/phát hành phiếu',
            'certificate.reject' => 'Từ chối ký/trả lại phiếu',
            'certificate.print' => 'In ký tươi',
            'certificate.email' => 'Gửi email phiếu',

            'report.view' => 'Xem báo cáo',
            'report.export' => 'Xuất báo cáo',

            'sla.view' => 'Xem SLA',
            'sla.create' => 'Thêm SLA',
            'sla.update' => 'Sửa SLA',
            'sla.delete' => 'Xóa SLA',
            'sla.import' => 'Import SLA',
            'sla.export' => 'Export SLA',

            'setting.view' => 'Xem cấu hình hệ thống',
            'setting.update' => 'Sửa cấu hình hệ thống',
            'setting.hard_copy_signer.update' => 'Thay đổi tên người ký trên phiếu in ký tươi',

            'user.view' => 'Xem người dùng',
            'user.create' => 'Thêm người dùng',
            'user.update' => 'Sửa người dùng',
            'user.delete' => 'Xóa người dùng',
            'user.reset_password' => 'Reset mật khẩu người dùng',
            'user.toggle_active' => 'Khóa/mở khóa người dùng',

            'device.manage' => 'Quản lý thiết bị đăng nhập',
            'role_permission.manage' => 'Quản lý phân quyền',
            'log.view' => 'Xem nhật ký',
        ];
    }

    public function roleLabels(): array
    {
        return [
            'Admin' => 'Quản trị viên',
            'LanhDao' => 'Lãnh đạo',
            'TrungTam' => 'Trung tâm phân phối',
            'DonViBanHang' => 'Đơn vị bán hàng',
            'DVKH' => 'Dịch vụ khách hàng',
            'PTN' => 'Phòng thử nghiệm',
            'TruongPTN' => 'Trưởng phòng thử nghiệm',
            'Viewer' => 'Chỉ xem',
        ];
    }
}
