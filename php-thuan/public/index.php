<?php

declare(strict_types=1);

// Hỗ trợ phục vụ file tĩnh (CSS/JS) khi chạy bằng PHP built-in server: php -S 127.0.0.1:8000 -t public
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticFile = __DIR__ . $uriPath;
    if ($uriPath !== '/' && is_file($staticFile)) {
        return false;
    }
}

$baseDir = dirname(__DIR__);
$APP_CONFIG = require $baseDir . '/config/config.php';

if (! empty($APP_CONFIG['app']['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('newlife_php_session');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once $baseDir . '/core/Database.php';
require_once $baseDir . '/core/Helpers.php';
require_once $baseDir . '/core/Auth.php';
require_once $baseDir . '/core/AuditLog.php';
require_once $baseDir . '/core/Validator.php';
require_once $baseDir . '/core/Router.php';
require_once $baseDir . '/core/DocumentExtractor.php';
require_once $baseDir . '/core/CurriculumSchema.php';
require_once $baseDir . '/core/ExamSchema.php';
require_once $baseDir . '/core/ExamFileParser.php';
require_once $baseDir . '/core/NotificationService.php';

Database::init($APP_CONFIG);
consume_flash();

foreach (glob($baseDir . '/controllers/*.php') ?: [] as $controllerFile) {
    require_once $controllerFile;
}

$router = new Router();

// Trang chủ
$router->get('/', function (): void {
    if (Auth::check()) {
        redirect('/dashboard');
    }
    redirect('/dang-nhap');
});

// Xác thực & Hồ sơ cá nhân
$auth = new AuthController();
$router->get('/dang-nhap', [$auth, 'showLoginForm']);
$router->post('/dang-nhap', [$auth, 'login']);
$router->post('/dang-xuat', [$auth, 'logout']);
$router->get('/ho-so-ca-nhan', [$auth, 'showProfile']);
$router->put('/ho-so-ca-nhan', [$auth, 'updateProfile']);
$router->put('/ho-so-ca-nhan/doi-mat-khau', [$auth, 'updatePassword']);

// Dashboard theo vai trò
$dashboard = new DashboardController();
$router->get('/dashboard', [$dashboard, 'index']);
$router->get('/admin/dashboard', [$dashboard, 'admin']);
$router->get('/nhan-vien/dashboard', [$dashboard, 'staff']);
$router->get('/giang-vien/dashboard', [$dashboard, 'teacher']);
$router->get('/hoc-vien/dashboard', [$dashboard, 'student']);

// Admin: Quản lý tài khoản, phân quyền, cấu hình, nhật ký
$adminUser = new AdminUserController();
$router->get('/admin/nguoi-dung', [$adminUser, 'index']);
$router->get('/admin/nguoi-dung/tao-moi', [$adminUser, 'create']);
$router->post('/admin/nguoi-dung', [$adminUser, 'store']);
$router->get('/admin/nguoi-dung/{id}/chinh-sua', [$adminUser, 'edit']);
$router->put('/admin/nguoi-dung/{id}', [$adminUser, 'update']);
$router->patch('/admin/nguoi-dung/{id}/trang-thai', [$adminUser, 'toggleStatus']);

$adminRole = new AdminRoleController();
$router->get('/admin/phan-quyen', [$adminRole, 'index']);
$router->put('/admin/phan-quyen', [$adminRole, 'update']);

$adminSetting = new AdminSettingController();
$router->get('/admin/cau-hinh', [$adminSetting, 'index']);
$router->put('/admin/cau-hinh', [$adminSetting, 'update']);

$adminAudit = new AdminAuditLogController();
$router->get('/admin/nhat-ky-he-thong', [$adminAudit, 'index']);

// Đào tạo: Loại khóa học
$category = new CategoryController();
$router->get('/dao-tao/loai-khoa-hoc', [$category, 'index']);
$router->get('/dao-tao/loai-khoa-hoc/create', [$category, 'create']);
$router->post('/dao-tao/loai-khoa-hoc', [$category, 'store']);
$router->get('/dao-tao/loai-khoa-hoc/{id}/edit', [$category, 'edit']);
$router->put('/dao-tao/loai-khoa-hoc/{id}', [$category, 'update']);
$router->delete('/dao-tao/loai-khoa-hoc/{id}', [$category, 'destroy']);

// Đào tạo: Khóa học & Chương trình học
$course = new CourseController();
$router->get('/dao-tao/khoa-hoc', [$course, 'index']);
$router->get('/dao-tao/khoa-hoc/create', [$course, 'create']);
$router->post('/dao-tao/khoa-hoc', [$course, 'store']);
$router->get('/dao-tao/khoa-hoc/{id}', [$course, 'show']);
$router->get('/dao-tao/khoa-hoc/{id}/edit', [$course, 'edit']);
$router->put('/dao-tao/khoa-hoc/{id}', [$course, 'update']);
$router->delete('/dao-tao/khoa-hoc/{id}', [$course, 'destroy']);

$curriculum = new CurriculumController();
$router->get('/dao-tao/giao-trinh', [$curriculum, 'index']);
$router->get('/dao-tao/giao-trinh/upload', [$curriculum, 'globalUploadForm']);
$router->post('/dao-tao/giao-trinh/upload', [$curriculum, 'globalUploadStore']);
$router->get('/dao-tao/khoa-hoc/{courseId}/day-giao-trinh', [$curriculum, 'uploadForm']);
$router->post('/dao-tao/khoa-hoc/{courseId}/day-giao-trinh', [$curriculum, 'uploadStore']);
$router->post('/dao-tao/khoa-hoc/{courseId}/chuong', [$curriculum, 'storeChapter']);
$router->delete('/dao-tao/chuong/{chapterId}', [$curriculum, 'destroyChapter']);
$router->post('/dao-tao/chuong/{chapterId}/bai-hoc', [$curriculum, 'storeLesson']);
$router->delete('/dao-tao/bai-hoc/{lessonId}', [$curriculum, 'destroyLesson']);
$router->post('/dao-tao/bai-hoc/{lessonId}/tai-lieu', [$curriculum, 'storeMaterial']);
$router->delete('/dao-tao/tai-lieu/{materialId}', [$curriculum, 'destroyMaterial']);
$router->get('/dao-tao/tai-lieu/{materialId}/xem', [$curriculum, 'viewMaterial']);
$router->get('/dao-tao/tai-lieu/{materialId}/stream', [$curriculum, 'streamMaterial']);
$router->post('/dao-tao/tai-lieu/{materialId}/canh-bao-bao-mat', [$curriculum, 'logSecurityAlert']);
$router->get('/dao-tao/tai-lieu/{materialId}/tai-xuong', [$curriculum, 'downloadMaterial']);

// Đào tạo: Học viên
$student = new StudentController();
$router->get('/dao-tao/hoc-vien', [$student, 'index']);
$router->get('/dao-tao/hoc-vien/create', [$student, 'create']);
$router->post('/dao-tao/hoc-vien', [$student, 'store']);
$router->get('/dao-tao/hoc-vien/{id}', [$student, 'show']);
$router->get('/dao-tao/hoc-vien/{id}/edit', [$student, 'edit']);
$router->put('/dao-tao/hoc-vien/{id}', [$student, 'update']);
$router->delete('/dao-tao/hoc-vien/{id}', [$student, 'destroy']);

// Đào tạo: Giảng viên
$teacher = new TeacherController();
$router->get('/dao-tao/giang-vien', [$teacher, 'index']);
$router->get('/dao-tao/giang-vien/create', [$teacher, 'create']);
$router->post('/dao-tao/giang-vien', [$teacher, 'store']);
$router->get('/dao-tao/giang-vien/{id}', [$teacher, 'show']);
$router->get('/dao-tao/giang-vien/{id}/edit', [$teacher, 'edit']);
$router->put('/dao-tao/giang-vien/{id}', [$teacher, 'update']);
$router->delete('/dao-tao/giang-vien/{id}', [$teacher, 'destroy']);

// Đào tạo: Phòng học
$room = new RoomController();
$router->get('/dao-tao/phong-hoc', [$room, 'index']);
$router->get('/dao-tao/phong-hoc/create', [$room, 'create']);
$router->post('/dao-tao/phong-hoc', [$room, 'store']);
$router->get('/dao-tao/phong-hoc/{id}/edit', [$room, 'edit']);
$router->put('/dao-tao/phong-hoc/{id}', [$room, 'update']);
$router->delete('/dao-tao/phong-hoc/{id}', [$room, 'destroy']);

// Đào tạo: Lớp học & Phân công giảng viên
$courseClass = new ClassController();
$router->get('/dao-tao/lop-hoc', [$courseClass, 'index']);
$router->get('/dao-tao/lop-hoc/create', [$courseClass, 'create']);
$router->post('/dao-tao/lop-hoc', [$courseClass, 'store']);
$router->get('/dao-tao/lop-hoc/{id}', [$courseClass, 'show']);
$router->get('/dao-tao/lop-hoc/{id}/edit', [$courseClass, 'edit']);
$router->put('/dao-tao/lop-hoc/{id}', [$courseClass, 'update']);
$router->delete('/dao-tao/lop-hoc/{id}', [$courseClass, 'destroy']);
$router->post('/dao-tao/lop-hoc/{id}/phan-cong', [$courseClass, 'assignTeacher']);
$router->delete('/dao-tao/lop-hoc/{id}/phan-cong/{teacherId}', [$courseClass, 'removeTeacher']);

// Đào tạo: Lịch học
$schedule = new ScheduleController();
$router->get('/dao-tao/lich-hoc', [$schedule, 'index']);
$router->get('/dao-tao/lich-hoc/create', [$schedule, 'create']);
$router->post('/dao-tao/lich-hoc', [$schedule, 'store']);
$router->get('/dao-tao/lich-hoc/{id}/edit', [$schedule, 'edit']);
$router->put('/dao-tao/lich-hoc/{id}', [$schedule, 'update']);
$router->delete('/dao-tao/lich-hoc/{id}', [$schedule, 'destroy']);

// Đào tạo: Đề kiểm tra & Tạo đề từ file
$exam = new ExamController();
$router->get('/dao-tao/de-kiem-tra', [$exam, 'index']);
$router->get('/dao-tao/de-kiem-tra/upload-file', [$exam, 'uploadFileForm']);
$router->post('/dao-tao/de-kiem-tra/upload-file', [$exam, 'uploadFileStore']);
$router->delete('/dao-tao/de-kiem-tra/file/{fileId}', [$exam, 'destroySourceFile']);
$router->get('/dao-tao/de-kiem-tra/tao-tu-file', [$exam, 'createFromFile']);
$router->post('/dao-tao/de-kiem-tra/tao-tu-file', [$exam, 'storeFromFile']);
$router->post('/dao-tao/de-kiem-tra/tu-tao-de-on', [$exam, 'studentGeneratePractice']);
$router->get('/dao-tao/de-kiem-tra/mau/{format}', [$exam, 'downloadTemplate']);
$router->get('/dao-tao/de-kiem-tra/{id}', [$exam, 'show']);
$router->get('/dao-tao/de-kiem-tra/{id}/edit', [$exam, 'edit']);
$router->put('/dao-tao/de-kiem-tra/{id}', [$exam, 'update']);
$router->delete('/dao-tao/de-kiem-tra/{id}', [$exam, 'destroy']);
$router->post('/dao-tao/de-kiem-tra/{id}/cau-hoi', [$exam, 'storeQuestion']);
$router->delete('/dao-tao/de-kiem-tra/{id}/cau-hoi/{questionId}', [$exam, 'destroyQuestion']);
$router->get('/dao-tao/de-kiem-tra/{id}/lam-bai', [$exam, 'take']);
$router->post('/dao-tao/de-kiem-tra/{id}/nop-bai', [$exam, 'submit']);

// Thông báo người dùng
$notification = new NotificationController();
$router->get('/thong-bao/{id}/mo', [$notification, 'open']);
$router->post('/thong-bao/doc-tat-ca', [$notification, 'markAllRead']);

try {
    $router->dispatch();
} catch (PDOException $e) {
    $msg = ! empty($APP_CONFIG['app']['debug'])
        ? 'Lỗi kết nối/truy vấn cơ sở dữ liệu: ' . $e->getMessage()
        : 'Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình.';
    abort_page(500, $msg);
} catch (Throwable $e) {
    $msg = ! empty($APP_CONFIG['app']['debug'])
        ? $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'Đã xảy ra lỗi hệ thống.';
    abort_page(500, $msg);
}

