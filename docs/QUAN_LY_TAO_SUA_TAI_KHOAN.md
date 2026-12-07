# Tạo và sửa tài khoản

Vào **Người dùng → Thêm người dùng** hoặc chọn sửa một tài khoản.

1. Chọn vai trò. Trung tâm phải chọn Trung tâm phân phối; Đơn vị bán hàng phải chọn Trung tâm trước rồi tìm đơn vị trực thuộc. Chỉ Admin được gán tài khoản đơn vị bán hàng.
2. Nhập họ tên, tên đăng nhập, email. Hệ thống kiểm tra tên đăng nhập khi nhập; kết quả lưu trên server là quyết định cuối cùng.
3. Tài khoản Trung tâm / Đơn vị bán hàng mới phải có email. Tài khoản cũ chưa có email vẫn sửa được, nhưng phải bổ sung email trước khi gửi yêu cầu cấp phiếu.
4. Khi tạo mới, nhập mật khẩu và xác nhận trùng nhau, tối thiểu 8 ký tự. Nút mắt chỉ hiện/ẩn mật khẩu đang nhập.
5. Chọn **Lưu dữ liệu** hoặc **Lưu và tạo tiếp**. Nếu có lỗi, kiểm tra thông báo trên biểu mẫu. Mật khẩu phải nhập lại, không được giữ trong form lỗi.

## Cấu hình nội bộ

- Định danh VNPT SmartCA hiện cho vai trò ký số hoặc tài khoản đã có định danh. Không thay đổi nếu không có thông tin xác nhận từ người quản lý ký số.
- Admin mở **Phạm vi báo cáo công việc** để cấu hình phòng ban/phạm vi. Khi chọn các phòng được chỉ định phải chọn ít nhất một phòng.
- Phân quyền riêng vẫn thực hiện bằng nút **Phân quyền riêng** theo quyền hiện có; việc lưu thông tin không xóa quyền riêng.
- Người có quyền đặt lại mật khẩu có khu vực riêng trên màn hình sửa. Đặt lại mật khẩu thu hồi phiên đăng nhập cũ theo cơ chế hiện tại.
- Thay đổi vai trò/Trung tâm/đơn vị bán hàng hoặc khóa tài khoản có thể thu hồi phiên đăng nhập để áp dụng phạm vi mới.

## Cập nhật VPS

Không thêm bảng/cột hoặc dữ liệu danh mục cho thay đổi này. Không chạy `migrate:fresh`, `db:wipe`, seeder dữ liệu test hoặc nhập lại database.

Sau khi cập nhật đầy đủ code, xóa cache ứng dụng theo quy trình triển khai hiện tại, rồi tạo lại route/view cache nếu server đang sử dụng. Các endpoint mới dùng quyền `user.create` / `user.update` đã có, không cần seed thêm quyền. Tải lại trang để nhận CSS/JS mới.

## Quyền riêng đổi tên người ký tươi (07/12/2026)

Quyền **Thay đổi tên người ký trên phiếu in ký tươi** (`setting.hard_copy_signer.update`) thuộc nhóm **Cấu hình hệ thống**, cấp được theo vai trò hoặc riêng tài khoản. Tài khoản Trung tâm/Đơn vị bán hàng vẫn không được truy cập cấu hình hệ thống.

1. Admin vào **Người dùng → Sửa → Phân quyền riêng** của tài khoản nội bộ cần cấp.
2. Chọn **Cho phép** tại quyền trên và lưu. Không cần cấp thêm `setting.view` hoặc `setting.update` nếu chỉ muốn đổi tên.
3. Người được cấp mở **Cấu hình hệ thống**, nhập tên tại **Cấu hình phiếu in ký tươi** và bấm **Lưu tên người ký**.
4. Tài khoản chỉ có quyền này không thấy email, SmartCA, thiết bị hay dữ liệu test. Người có quyền xem cấu hình nhưng không có quyền đổi tên chỉ xem được tên hiện tại.
5. Mỗi lần đổi tên có lịch sử người thao tác, thời gian, tên cũ/mới. Tên mới được dùng khi tạo bản In đơn/In bộ tiếp theo, kể cả in lại phiếu cũ. PDF đã tải/in và PDF ký số không bị chỉnh sửa.

Sau khi pull đầy đủ code lên VPS, bổ sung quyền bằng seeder nhỏ riêng (không cần migration cho tính năng này):

```bash
php artisan db:seed --class=HardCopySignerPermissionSeeder --force
php artisan permission:cache-reset
php artisan optimize:clear
```

Seeder chỉ tạo quyền mới và gán cho vai trò Admin, không đặt lại quyền của phòng ban/tài khoản, không sửa cấu hình hoặc dữ liệu phiếu. Nếu quy trình triển khai đang cache cấu hình/route/view, chạy lại `config:cache`, `route:cache`, `view:cache` sau bước xóa cache. Không chạy seeder dữ liệu test hoặc lệnh xóa/làm mới database.
