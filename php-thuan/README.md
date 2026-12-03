# NewLife Center — Phiên bản PHP Thuần + SQL Server

Phiên bản này chạy hoàn toàn bằng **PHP thuần** (không Laravel, không Composer, không Node.js/Vite) và kết nối trực tiếp tới **Microsoft SQL Server** (`.\SQLEXPRESS`, database `edutech`).

## Yêu cầu
- PHP 8.2+ (sử dụng extension `odbc` có sẵn trong PHP kết hợp `ODBC Driver 17/18 for SQL Server`, hoặc `pdo_sqlsrv` nếu đã cài).
- Microsoft SQL Server (mặc định `.\SQLEXPRESS`, Windows Authentication).

## Cấu hình kết nối SQL Server
Chỉnh trong [config/config.php](config/config.php) hoặc thêm vào `.env` ở thư mục gốc:
```ini
PHP_THUAN_DB_DRIVER=sqlsrv
SQLSRV_HOST=.\SQLEXPRESS
SQLSRV_DATABASE=edutech
SQLSRV_USERNAME=
SQLSRV_PASSWORD=
SQLSRV_ODBC_DRIVER=ODBC Driver 17 for SQL Server
```
*(Để trống `SQLSRV_USERNAME` nếu dùng Windows Authentication; điền `sa` và mật khẩu nếu dùng SQL Server Authentication).*

## Khởi tạo Database & Dữ liệu mẫu trên SQL Server
```powershell
sqlcmd -S ".\SQLEXPRESS" -E -f 65001 -i sql\schema_sqlserver.sql
php -d extension=odbc sql\seed_sqlserver.php
```

## Cách chạy web
Chạy file [run-sqlserver.bat](run-sqlserver.bat) hoặc mở terminal tại `d:\Code\Project_TTTN\php-thuan`:
```powershell
php -d extension=odbc -S 127.0.0.1:8000 -t public
```
*(Nếu bạn đã mở `extension=pdo_odbc` và `extension=odbc` trong `php.ini`, chỉ cần chạy `php -S 127.0.0.1:8000 -t public`).*

Mở trình duyệt truy cập: `http://127.0.0.1:8000`
- Tài khoản mẫu: `admin@newlife.local`, `staff@newlife.local`, `teacher@newlife.local`, `student@newlife.local`
- Mật khẩu: `Newlife@2026`
