# Library Check-in - Quản lý Thư viện

Plugin WordPress quản lý và thống kê sinh viên ra vào thư viện.

## Mô tả

Plugin giúp ghi nhận và thống kê thông tin sinh viên check-in/check-out tại thư viện. Hỗ trợ quản lý thông tin sinh viên, theo dõi thời gian ra vào, và thống kê chi tiết.

## Tính năng

- ✅ Ghi nhận thời gian check-in/check-out của sinh viên
- ✅ Quản lý danh sách sinh viên ra vào thư viện
- ✅ Thống kê chi tiết theo ngày, tuần, tháng
- ✅ Giao diện admin trực quan
- ✅ Shortcode hỗ trợ hiển thị form và thống kê

## Cài đặt

1. Tải plugin về và giải nén vào thư mục `wp-content/plugins/`
2. Kích hoạt plugin trong trang Plugins của WordPress
3. Plugin sẽ tự động tạo các bảng và cấu hình cần thiết

## Shortcodes

Plugin cung cấp 3 shortcode chính:

### 1. Form Check-in
```
[sv_checkin_form]
```
Hiển thị form để sinh viên check-in/check-out

### 2. Danh sách Check-in
```
[sv_checkin_list]
```
Hiển thị danh sách sinh viên đã check-in

### 3. Thống kê
```
[sv_checkin_stats]
```
Hiển thị thống kê chi tiết về hoạt động của thư viện

## Cấu trúc thư mục

```
library-checkin/
├── library-checkin.php          # File chính của plugin
├── assets/
│   ├── css/
│   │   ├── admin-style.css      # CSS cho admin
│   │   └── public-style.css     # CSS cho frontend
│   └── js/
│       └── admin-script.js      # JavaScript cho admin
└── includes/
    ├── admin-functions.php      # Các hàm quản lý admin
    └── shortcodes.php           # Định nghĩa các shortcode
```

## Yêu cầu hệ thống

- WordPress 5.0 trở lên
- PHP 7.0 trở lên
- MySQL 5.6 trở lên

## Sử dụng

### Trang Admin

Sau khi kích hoạt plugin, vào **Library Check-in** trong menu admin để:
- Xem danh sách sinh viên check-in
- Quản lý thông tin
- Xem thống kê chi tiết

### Hiển thị trên Frontend

Thêm shortcode vào bất kỳ trang hoặc bài viết nào:
- Tạo trang mới (ví dụ: "Check-in Thư viện")
- Thêm shortcode `[sv_checkin_form]` vào nội dung
- Xuất bản trang

## Giấy phép

GPL-2.0+

## Tác giả

- **Plugin Name:** Quản lý Thư viện - Library Check-in
- **Version:** 1.2.0
- **Author:** Gemini
- **Author URI:** https://gemini.google.com/

## Hỗ trợ

Nếu bạn gặp vấn đề hoặc có câu hỏi, vui lòng tạo issue trên GitHub repository.

## Changelog

### Version 1.2.0
- Phiên bản hiện tại
- Hỗ trợ đầy đủ các tính năng check-in/check-out
- Tích hợp shortcode và admin interface
