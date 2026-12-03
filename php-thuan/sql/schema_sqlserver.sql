-- Schema SQL Server (T-SQL) cho hệ thống NewLife Center (Database: edutech)
IF DB_ID(N'edutech') IS NULL
BEGIN
    CREATE DATABASE [edutech];
END
GO

USE [edutech];
GO

-- 1. Tài khoản & Phân quyền (tương thích cấu trúc Spatie Permission)
IF OBJECT_ID(N'dbo.users', N'U') IS NULL
CREATE TABLE dbo.users (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    name NVARCHAR(150) NOT NULL,
    email NVARCHAR(191) NOT NULL UNIQUE,
    phone NVARCHAR(20) NULL,
    avatar NVARCHAR(255) NULL,
    status NVARCHAR(20) NOT NULL CONSTRAINT DF_users_status DEFAULT N'active' CHECK (status IN (N'active', N'locked')),
    last_login_at DATETIME2 NULL,
    email_verified_at DATETIME2 NULL,
    password NVARCHAR(255) NOT NULL,
    remember_token NVARCHAR(100) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL
);
GO

IF OBJECT_ID(N'dbo.permissions', N'U') IS NULL
CREATE TABLE dbo.permissions (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    name NVARCHAR(255) NOT NULL,
    guard_name NVARCHAR(255) NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_permissions_name_guard UNIQUE (name, guard_name)
);
GO

IF OBJECT_ID(N'dbo.roles', N'U') IS NULL
CREATE TABLE dbo.roles (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    name NVARCHAR(255) NOT NULL,
    guard_name NVARCHAR(255) NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_roles_name_guard UNIQUE (name, guard_name)
);
GO

IF OBJECT_ID(N'dbo.model_has_permissions', N'U') IS NULL
CREATE TABLE dbo.model_has_permissions (
    permission_id BIGINT NOT NULL,
    model_type NVARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    CONSTRAINT PK_model_has_permissions PRIMARY KEY (permission_id, model_id, model_type),
    CONSTRAINT FK_mhp_permission FOREIGN KEY (permission_id) REFERENCES dbo.permissions(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.model_has_roles', N'U') IS NULL
CREATE TABLE dbo.model_has_roles (
    role_id BIGINT NOT NULL,
    model_type NVARCHAR(255) NOT NULL,
    model_id BIGINT NOT NULL,
    CONSTRAINT PK_model_has_roles PRIMARY KEY (role_id, model_id, model_type),
    CONSTRAINT FK_mhr_role FOREIGN KEY (role_id) REFERENCES dbo.roles(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.role_has_permissions', N'U') IS NULL
CREATE TABLE dbo.role_has_permissions (
    permission_id BIGINT NOT NULL,
    role_id BIGINT NOT NULL,
    CONSTRAINT PK_role_has_permissions PRIMARY KEY (permission_id, role_id),
    CONSTRAINT FK_rhp_permission FOREIGN KEY (permission_id) REFERENCES dbo.permissions(id) ON DELETE CASCADE,
    CONSTRAINT FK_rhp_role FOREIGN KEY (role_id) REFERENCES dbo.roles(id) ON DELETE CASCADE
);
GO

-- 2. Danh mục khóa học & Chương trình học
IF OBJECT_ID(N'dbo.loai_khoa_hoc', N'U') IS NULL
CREATE TABLE dbo.loai_khoa_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_loai NVARCHAR(50) NOT NULL UNIQUE,
    ten_loai NVARCHAR(150) NOT NULL,
    nhom_chinh NVARCHAR(30) NOT NULL DEFAULT N'tin_hoc_co_ban' CHECK (nhom_chinh IN (N'tin_hoc_co_ban', N'tin_hoc_nang_cao', N'khac')),
    mo_ta NVARCHAR(MAX) NULL,
    thu_tu INT NOT NULL DEFAULT 0,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'hoat_dong' CHECK (trang_thai IN (N'hoat_dong', N'ngung_hoat_dong')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL
);
GO

IF OBJECT_ID(N'dbo.khoa_hoc', N'U') IS NULL
CREATE TABLE dbo.khoa_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_khoa_hoc NVARCHAR(50) NOT NULL UNIQUE,
    ten_khoa_hoc NVARCHAR(200) NOT NULL,
    loai_khoa_hoc_id BIGINT NOT NULL,
    mo_ta NVARCHAR(MAX) NULL,
    hoc_phi DECIMAL(15,2) NOT NULL,
    thoi_luong_gio INT NOT NULL,
    so_buoi_hoc INT NOT NULL,
    trinh_do NVARCHAR(30) NOT NULL DEFAULT N'co_ban' CHECK (trinh_do IN (N'co_ban', N'trung_cap', N'nang_cao')),
    si_so_toi_da_mac_dinh INT NOT NULL DEFAULT 20,
    diem_dat_toi_thieu DECIMAL(4,2) NOT NULL DEFAULT 5.00,
    cho_phep_dang_ky BIT NOT NULL DEFAULT 1,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_mo' CHECK (trang_thai IN (N'nhap', N'dang_mo', N'tam_dung', N'ngung_mo')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_khoa_hoc_loai FOREIGN KEY (loai_khoa_hoc_id) REFERENCES dbo.loai_khoa_hoc(id)
);
GO

IF OBJECT_ID(N'dbo.chuong_trinh_hoc', N'U') IS NULL
CREATE TABLE dbo.chuong_trinh_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    khoa_hoc_id BIGINT NOT NULL,
    ten_chuong NVARCHAR(200) NOT NULL,
    mo_ta NVARCHAR(MAX) NULL,
    thu_tu INT NOT NULL DEFAULT 1,
    trang_thai_xuat_ban NVARCHAR(30) NOT NULL DEFAULT N'da_xuat_ban' CHECK (trang_thai_xuat_ban IN (N'nhap', N'da_xuat_ban')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_chuong_khoa_hoc FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.bai_hoc', N'U') IS NULL
CREATE TABLE dbo.bai_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    chuong_trinh_hoc_id BIGINT NOT NULL,
    tieu_de NVARCHAR(200) NOT NULL,
    noi_dung NVARCHAR(MAX) NULL,
    thu_tu INT NOT NULL DEFAULT 1,
    thoi_luong_du_kien_phut INT NOT NULL DEFAULT 45,
    bat_buoc BIT NOT NULL DEFAULT 1,
    trang_thai_xuat_ban NVARCHAR(30) NOT NULL DEFAULT N'da_xuat_ban' CHECK (trang_thai_xuat_ban IN (N'nhap', N'da_xuat_ban')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_bai_hoc_chuong FOREIGN KEY (chuong_trinh_hoc_id) REFERENCES dbo.chuong_trinh_hoc(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.tai_lieu', N'U') IS NULL
CREATE TABLE dbo.tai_lieu (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    bai_hoc_id BIGINT NULL,
    ten_tai_lieu NVARCHAR(200) NOT NULL,
    loai_nguon NVARCHAR(30) NOT NULL DEFAULT N'tep_tin' CHECK (loai_nguon IN (N'tep_tin', N'lien_ket')),
    duong_dan_file NVARCHAR(500) NULL,
    url_ngoai NVARCHAR(500) NULL,
    loai_file NVARCHAR(50) NULL,
    kich_thuoc_bytes BIGINT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_tai_lieu_bai_hoc FOREIGN KEY (bai_hoc_id) REFERENCES dbo.bai_hoc(id) ON DELETE CASCADE
);
GO

-- 3. Học viên, Giảng viên, Phòng học
IF OBJECT_ID(N'dbo.hoc_vien', N'U') IS NULL
CREATE TABLE dbo.hoc_vien (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NULL,
    ma_hoc_vien NVARCHAR(50) NOT NULL UNIQUE,
    ho_ten NVARCHAR(150) NOT NULL,
    ngay_sinh DATE NULL,
    gioi_tinh NVARCHAR(20) NULL CHECK (gioi_tinh IN (N'nam', N'nu', N'khac')),
    so_dien_thoai NVARCHAR(20) NOT NULL,
    email NVARCHAR(191) NOT NULL,
    dia_chi NVARCHAR(300) NULL,
    ngay_tao_ho_so DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'hoat_dong' CHECK (trang_thai IN (N'hoat_dong', N'tam_ngung', N'da_tot_nghiep')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_hoc_vien_user FOREIGN KEY (user_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.giang_vien', N'U') IS NULL
CREATE TABLE dbo.giang_vien (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NULL,
    ma_giang_vien NVARCHAR(50) NOT NULL UNIQUE,
    ho_ten NVARCHAR(150) NOT NULL,
    ngay_sinh DATE NULL,
    gioi_tinh NVARCHAR(20) NULL CHECK (gioi_tinh IN (N'nam', N'nu', N'khac')),
    so_dien_thoai NVARCHAR(20) NOT NULL,
    email NVARCHAR(191) NOT NULL,
    chuyen_mon NVARCHAR(255) NOT NULL,
    trinh_do NVARCHAR(150) NOT NULL,
    ngay_vao_lam DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_cong_tac' CHECK (trang_thai IN (N'dang_cong_tac', N'tam_nghi', N'nghi_viec')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_giang_vien_user FOREIGN KEY (user_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.phong_hoc', N'U') IS NULL
CREATE TABLE dbo.phong_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_phong NVARCHAR(50) NOT NULL UNIQUE,
    ten_phong NVARCHAR(150) NOT NULL,
    vi_tri NVARCHAR(200) NULL,
    suc_chua INT NOT NULL,
    trang_thiet_bi NVARCHAR(MAX) NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'san_sang' CHECK (trang_thai IN (N'san_sang', N'bao_tri', N'ngung_su_dung')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL
);
GO

-- 4. Lớp học, Phân công, Lịch học, Đăng ký, Xếp lớp
IF OBJECT_ID(N'dbo.lop_hoc', N'U') IS NULL
CREATE TABLE dbo.lop_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_lop NVARCHAR(50) NOT NULL UNIQUE,
    ten_lop NVARCHAR(200) NOT NULL,
    khung_gio NVARCHAR(30) NULL,
    khoa_hoc_id BIGINT NOT NULL,
    phong_hoc_id BIGINT NULL,
    si_so_toi_da INT NOT NULL,
    ngay_bat_dau DATE NOT NULL,
    ngay_ket_thuc DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_mo' CHECK (trang_thai IN (N'du_kien', N'dang_mo', N'dang_hoc', N'da_ket_thuc', N'da_huy')),
    mo_ta NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_lop_hoc_khoa_hoc FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id),
    CONSTRAINT FK_lop_hoc_phong FOREIGN KEY (phong_hoc_id) REFERENCES dbo.phong_hoc(id)
);
GO

IF OBJECT_ID(N'dbo.phan_cong_giang_vien', N'U') IS NULL
CREATE TABLE dbo.phan_cong_giang_vien (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    giang_vien_id BIGINT NOT NULL,
    vai_tro_giang_day NVARCHAR(30) NOT NULL DEFAULT N'giang_vien_chinh' CHECK (vai_tro_giang_day IN (N'giang_vien_chinh', N'tro_giang')),
    ngay_phan_cong DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_phu_trach' CHECK (trang_thai IN (N'dang_phu_trach', N'da_ket_thuc')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_phan_cong UNIQUE (lop_hoc_id, giang_vien_id),
    CONSTRAINT FK_pc_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id) ON DELETE CASCADE,
    CONSTRAINT FK_pc_gv FOREIGN KEY (giang_vien_id) REFERENCES dbo.giang_vien(id)
);
GO

IF OBJECT_ID(N'dbo.lich_hoc', N'U') IS NULL
CREATE TABLE dbo.lich_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    giang_vien_id BIGINT NOT NULL,
    phong_hoc_id BIGINT NOT NULL,
    ngay_hoc DATE NOT NULL,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'du_kien' CHECK (trang_thai IN (N'du_kien', N'da_dien_ra', N'doi_lich', N'huy')),
    ghi_chu NVARCHAR(255) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_lich_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id) ON DELETE CASCADE,
    CONSTRAINT FK_lich_gv FOREIGN KEY (giang_vien_id) REFERENCES dbo.giang_vien(id),
    CONSTRAINT FK_lich_phong FOREIGN KEY (phong_hoc_id) REFERENCES dbo.phong_hoc(id)
);
GO

IF OBJECT_ID(N'dbo.dang_ky_khoa_hoc', N'U') IS NULL
CREATE TABLE dbo.dang_ky_khoa_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_dang_ky NVARCHAR(50) NOT NULL UNIQUE,
    hoc_vien_id BIGINT NOT NULL,
    khoa_hoc_id BIGINT NOT NULL,
    lop_hoc_du_kien_id BIGINT NULL,
    nguoi_tao_id BIGINT NOT NULL,
    ngay_dang_ky DATETIME2 NOT NULL,
    trang_thai_dang_ky NVARCHAR(30) NOT NULL DEFAULT N'cho_xu_ly' CHECK (trang_thai_dang_ky IN (N'cho_xu_ly', N'dang_hoat_dong', N'hoan_thanh', N'da_huy')),
    trang_thai_thanh_toan NVARCHAR(30) NOT NULL DEFAULT N'chua_thanh_toan' CHECK (trang_thai_thanh_toan IN (N'chua_thanh_toan', N'da_thanh_toan', N'da_hoan_tien', N'da_huy')),
    trang_thai_xep_lop NVARCHAR(30) NOT NULL DEFAULT N'chua_xep_lop' CHECK (trang_thai_xep_lop IN (N'chua_xep_lop', N'da_xep_lop', N'danh_sach_cho', N'da_huy')),
    ghi_chu NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_dk_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id),
    CONSTRAINT FK_dk_kh FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id),
    CONSTRAINT FK_dk_lop FOREIGN KEY (lop_hoc_du_kien_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_dk_user FOREIGN KEY (nguoi_tao_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.lop_hoc_vien', N'U') IS NULL
CREATE TABLE dbo.lop_hoc_vien (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    hoc_vien_id BIGINT NOT NULL,
    dang_ky_khoa_hoc_id BIGINT NOT NULL UNIQUE,
    ngay_vao_lop DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_hoc' CHECK (trang_thai IN (N'dang_hoc', N'hoan_thanh', N'bao_luu', N'thoi_hoc')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_lop_hv UNIQUE (lop_hoc_id, hoc_vien_id),
    CONSTRAINT FK_lhv_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_lhv_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id),
    CONSTRAINT FK_lhv_dk FOREIGN KEY (dang_ky_khoa_hoc_id) REFERENCES dbo.dang_ky_khoa_hoc(id)
);
GO

IF OBJECT_ID(N'dbo.danh_sach_cho', N'U') IS NULL
CREATE TABLE dbo.danh_sach_cho (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    dang_ky_khoa_hoc_id BIGINT NOT NULL UNIQUE,
    hoc_vien_id BIGINT NOT NULL,
    khoa_hoc_id BIGINT NOT NULL,
    lop_hoc_mong_muon_id BIGINT NULL,
    thu_tu_cho INT NOT NULL,
    thoi_diem_dang_ky DATETIME2 NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_cho' CHECK (trang_thai IN (N'dang_cho', N'da_xep_lop', N'da_huy')),
    ghi_chu NVARCHAR(255) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_dsc_dk FOREIGN KEY (dang_ky_khoa_hoc_id) REFERENCES dbo.dang_ky_khoa_hoc(id),
    CONSTRAINT FK_dsc_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id),
    CONSTRAINT FK_dsc_kh FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id),
    CONSTRAINT FK_dsc_lop FOREIGN KEY (lop_hoc_mong_muon_id) REFERENCES dbo.lop_hoc(id)
);
GO

-- 5. Buổi học, Điểm danh, Bài tập, Điểm
IF OBJECT_ID(N'dbo.buoi_hoc', N'U') IS NULL
CREATE TABLE dbo.buoi_hoc (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    lich_hoc_id BIGINT NULL,
    giang_vien_id BIGINT NOT NULL,
    phong_hoc_id BIGINT NULL,
    ngay_hoc DATE NOT NULL,
    gio_bat_dau TIME NOT NULL,
    gio_ket_thuc TIME NOT NULL,
    chu_de NVARCHAR(255) NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'chua_mo' CHECK (trang_thai IN (N'chua_mo', N'dang_mo', N'da_ket_thuc', N'da_huy')),
    mo_luc DATETIME2 NULL,
    dong_luc DATETIME2 NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_bh_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_bh_lich FOREIGN KEY (lich_hoc_id) REFERENCES dbo.lich_hoc(id),
    CONSTRAINT FK_bh_gv FOREIGN KEY (giang_vien_id) REFERENCES dbo.giang_vien(id),
    CONSTRAINT FK_bh_phong FOREIGN KEY (phong_hoc_id) REFERENCES dbo.phong_hoc(id)
);
GO

IF OBJECT_ID(N'dbo.diem_danh', N'U') IS NULL
CREATE TABLE dbo.diem_danh (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    buoi_hoc_id BIGINT NOT NULL,
    hoc_vien_id BIGINT NOT NULL,
    phien_diem_danh_id BIGINT NULL,
    trang_thai NVARCHAR(30) NOT NULL CHECK (trang_thai IN (N'co_mat', N'vang_mat', N'di_muon', N'co_phep')),
    phuong_thuc NVARCHAR(30) NOT NULL CHECK (phuong_thuc IN (N'qr', N'thu_cong')),
    thoi_gian_diem_danh DATETIME2 NOT NULL,
    nguoi_ghi_nhan_id BIGINT NULL,
    ghi_chu NVARCHAR(255) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_dd_bh_hv UNIQUE (buoi_hoc_id, hoc_vien_id),
    CONSTRAINT FK_dd_bh FOREIGN KEY (buoi_hoc_id) REFERENCES dbo.buoi_hoc(id),
    CONSTRAINT FK_dd_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id)
);
GO

IF OBJECT_ID(N'dbo.bai_tap', N'U') IS NULL
CREATE TABLE dbo.bai_tap (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    giang_vien_id BIGINT NOT NULL,
    tieu_de NVARCHAR(200) NOT NULL,
    mo_ta NVARCHAR(MAX) NULL,
    han_nop DATETIME2 NOT NULL,
    diem_toi_da DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    cho_phep_nop_lai BIT NOT NULL DEFAULT 1,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'da_giao' CHECK (trang_thai IN (N'nhap', N'da_giao', N'da_dong')),
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_bt_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_bt_gv FOREIGN KEY (giang_vien_id) REFERENCES dbo.giang_vien(id)
);
GO

IF OBJECT_ID(N'dbo.bai_nop', N'U') IS NULL
CREATE TABLE dbo.bai_nop (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    bai_tap_id BIGINT NOT NULL,
    hoc_vien_id BIGINT NOT NULL,
    lan_nop INT NOT NULL DEFAULT 1,
    noi_dung NVARCHAR(MAX) NULL,
    thoi_gian_nop DATETIME2 NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'da_nop' CHECK (trang_thai IN (N'da_nop', N'nop_muon', N'da_cham')),
    diem DECIMAL(5,2) NULL,
    nhan_xet NVARCHAR(MAX) NULL,
    nguoi_cham_id BIGINT NULL,
    cham_luc DATETIME2 NULL,
    is_latest BIT NOT NULL DEFAULT 1,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_bn_lan UNIQUE (bai_tap_id, hoc_vien_id, lan_nop),
    CONSTRAINT FK_bn_bt FOREIGN KEY (bai_tap_id) REFERENCES dbo.bai_tap(id),
    CONSTRAINT FK_bn_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id)
);
GO

IF OBJECT_ID(N'dbo.thanh_phan_diem', N'U') IS NULL
CREATE TABLE dbo.thanh_phan_diem (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    khoa_hoc_id BIGINT NOT NULL,
    ma_thanh_phan NVARCHAR(50) NOT NULL,
    ten_thanh_phan NVARCHAR(150) NOT NULL,
    ty_trong DECIMAL(5,2) NOT NULL,
    bat_buoc BIT NOT NULL DEFAULT 1,
    ap_dung BIT NOT NULL DEFAULT 1,
    thu_tu INT NOT NULL DEFAULT 1,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_tpd_kh_ma UNIQUE (khoa_hoc_id, ma_thanh_phan),
    CONSTRAINT FK_tpd_kh FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.ket_qua_hoc_tap', N'U') IS NULL
CREATE TABLE dbo.ket_qua_hoc_tap (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    lop_hoc_id BIGINT NOT NULL,
    hoc_vien_id BIGINT NOT NULL,
    diem_tong_ket DECIMAL(4,2) NULL,
    xep_loai NVARCHAR(50) NULL,
    dat_yeu_cau BIT NOT NULL DEFAULT 0,
    da_khoa BIT NOT NULL DEFAULT 0,
    tinh_toan_luc DATETIME2 NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_kqht_lop_hv UNIQUE (lop_hoc_id, hoc_vien_id),
    CONSTRAINT FK_kq_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_kq_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id)
);
GO

-- 6. Tài chính, Thông báo, Cấu hình, Nhật ký
IF OBJECT_ID(N'dbo.hoa_don', N'U') IS NULL
CREATE TABLE dbo.hoa_don (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_hoa_don NVARCHAR(50) NOT NULL UNIQUE,
    hoc_vien_id BIGINT NOT NULL,
    dang_ky_khoa_hoc_id BIGINT NOT NULL UNIQUE,
    hoc_phi DECIMAL(15,2) NOT NULL,
    giam_gia DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    tong_tien DECIMAL(15,2) NOT NULL,
    ngay_lap DATETIME2 NOT NULL,
    han_thanh_toan DATE NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'chua_thanh_toan' CHECK (trang_thai IN (N'chua_thanh_toan', N'dang_xu_ly', N'da_thanh_toan', N'da_huy', N'da_hoan_tien')),
    nguoi_lap_id BIGINT NOT NULL,
    ghi_chu NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_hd_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id),
    CONSTRAINT FK_hd_dk FOREIGN KEY (dang_ky_khoa_hoc_id) REFERENCES dbo.dang_ky_khoa_hoc(id),
    CONSTRAINT FK_hd_user FOREIGN KEY (nguoi_lap_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.thanh_toan', N'U') IS NULL
CREATE TABLE dbo.thanh_toan (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_giao_dich NVARCHAR(80) NOT NULL UNIQUE,
    hoa_don_id BIGINT NOT NULL,
    phuong_thuc NVARCHAR(30) NOT NULL CHECK (phuong_thuc IN (N'tien_mat', N'chuyen_khoan', N'cong_thanh_toan')),
    nha_cung_cap NVARCHAR(50) NULL,
    ma_tham_chieu_ngoai NVARCHAR(120) NULL,
    so_tien DECIMAL(15,2) NOT NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'dang_xu_ly' CHECK (trang_thai IN (N'dang_xu_ly', N'thanh_cong', N'that_bai', N'da_huy', N'da_hoan_tien')),
    is_sandbox_mock BIT NOT NULL DEFAULT 0,
    du_lieu_webhook NVARCHAR(MAX) NULL,
    nguoi_xac_nhan_id BIGINT NULL,
    thoi_gian_thanh_toan DATETIME2 NULL,
    ghi_chu NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_tt_hd FOREIGN KEY (hoa_don_id) REFERENCES dbo.hoa_don(id)
);
GO

IF OBJECT_ID(N'dbo.thong_bao', N'U') IS NULL
CREATE TABLE dbo.thong_bao (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    tieu_de NVARCHAR(200) NOT NULL,
    noi_dung NVARCHAR(MAX) NOT NULL,
    loai_thong_bao NVARCHAR(60) NOT NULL,
    duong_dan_lien_ket NVARCHAR(500) NULL,
    nguoi_tao_id BIGINT NULL,
    gui_luc DATETIME2 NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL
);
GO

IF OBJECT_ID(N'dbo.thong_bao_nguoi_nhan', N'U') IS NULL
CREATE TABLE dbo.thong_bao_nguoi_nhan (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    thong_bao_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    da_doc BIT NOT NULL DEFAULT 0,
    doc_luc DATETIME2 NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT UQ_tbnn UNIQUE (thong_bao_id, user_id),
    CONSTRAINT FK_tbnn_tb FOREIGN KEY (thong_bao_id) REFERENCES dbo.thong_bao(id) ON DELETE CASCADE,
    CONSTRAINT FK_tbnn_user FOREIGN KEY (user_id) REFERENCES dbo.users(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.cau_hinh_he_thong', N'U') IS NULL
CREATE TABLE dbo.cau_hinh_he_thong (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    khoa NVARCHAR(100) NOT NULL UNIQUE,
    gia_tri NVARCHAR(MAX) NULL,
    kieu_du_lieu NVARCHAR(30) NOT NULL DEFAULT N'string' CHECK (kieu_du_lieu IN (N'string', N'integer', N'boolean', N'json')),
    nhom NVARCHAR(60) NOT NULL DEFAULT N'chung',
    mo_ta NVARCHAR(255) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL
);
GO

IF OBJECT_ID(N'dbo.nhat_ky_he_thong', N'U') IS NULL
CREATE TABLE dbo.nhat_ky_he_thong (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    user_id BIGINT NULL,
    hanh_dong NVARCHAR(100) NOT NULL,
    doi_tuong NVARCHAR(100) NOT NULL,
    doi_tuong_id BIGINT NULL,
    du_lieu_cu NVARCHAR(MAX) NULL,
    du_lieu_moi NVARCHAR(MAX) NULL,
    ip_address NVARCHAR(45) NULL,
    user_agent NVARCHAR(500) NULL,
    created_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
    CONSTRAINT FK_nk_user FOREIGN KEY (user_id) REFERENCES dbo.users(id)
);
GO

-- 7. Đề kiểm tra & Kho file câu hỏi nguồn
IF OBJECT_ID(N'dbo.kho_file_de', N'U') IS NULL
CREATE TABLE dbo.kho_file_de (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ten_file NVARCHAR(255) NOT NULL,
    duong_dan_file NVARCHAR(500) NOT NULL,
    loai_file NVARCHAR(20) NOT NULL,
    so_cau_hoi INT NOT NULL DEFAULT 0,
    cau_hoi_json NVARCHAR(MAX) NOT NULL,
    nguoi_tao_id BIGINT NOT NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_kfd_user FOREIGN KEY (nguoi_tao_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.de_kiem_tra', N'U') IS NULL
CREATE TABLE dbo.de_kiem_tra (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ma_de NVARCHAR(50) NOT NULL UNIQUE,
    tieu_de NVARCHAR(255) NOT NULL,
    khoa_hoc_id BIGINT NULL,
    lop_hoc_id BIGINT NULL,
    thoi_gian_lam_phut INT NOT NULL DEFAULT 30,
    diem_toi_da DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    nguon_file_ten NVARCHAR(255) NULL,
    nguon_file_duong_dan NVARCHAR(500) NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'nhap' CHECK (trang_thai IN (N'nhap', N'da_xuat_ban', N'da_dong')),
    nguoi_tao_id BIGINT NOT NULL,
    tao_cho_user_id BIGINT NULL,
    mo_ta NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    deleted_at DATETIME2 NULL,
    CONSTRAINT FK_dkt_kh FOREIGN KEY (khoa_hoc_id) REFERENCES dbo.khoa_hoc(id),
    CONSTRAINT FK_dkt_lop FOREIGN KEY (lop_hoc_id) REFERENCES dbo.lop_hoc(id),
    CONSTRAINT FK_dkt_user FOREIGN KEY (nguoi_tao_id) REFERENCES dbo.users(id)
);
GO

IF OBJECT_ID(N'dbo.cau_hoi_kiem_tra', N'U') IS NULL
CREATE TABLE dbo.cau_hoi_kiem_tra (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    de_kiem_tra_id BIGINT NOT NULL,
    thu_tu INT NOT NULL DEFAULT 1,
    loai_cau_hoi NVARCHAR(30) NOT NULL DEFAULT N'trac_nghiem' CHECK (loai_cau_hoi IN (N'trac_nghiem', N'tu_luan')),
    noi_dung NVARCHAR(MAX) NOT NULL,
    phuong_an_json NVARCHAR(MAX) NULL,
    dap_an_dung NVARCHAR(50) NULL,
    giai_thich NVARCHAR(MAX) NULL,
    diem DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_chkt_de FOREIGN KEY (de_kiem_tra_id) REFERENCES dbo.de_kiem_tra(id) ON DELETE CASCADE
);
GO

IF OBJECT_ID(N'dbo.bai_lam_kiem_tra', N'U') IS NULL
CREATE TABLE dbo.bai_lam_kiem_tra (
    id BIGINT IDENTITY(1,1) PRIMARY KEY,
    de_kiem_tra_id BIGINT NOT NULL,
    hoc_vien_id BIGINT NOT NULL,
    tong_diem DECIMAL(5,2) NULL,
    so_cau_dung INT NOT NULL DEFAULT 0,
    tong_so_cau INT NOT NULL DEFAULT 0,
    bat_dau_luc DATETIME2 NOT NULL,
    nop_luc DATETIME2 NULL,
    trang_thai NVARCHAR(30) NOT NULL DEFAULT N'da_nop' CHECK (trang_thai IN (N'dang_lam', N'da_nop', N'da_cham')),
    chi_tiet_tra_loi_json NVARCHAR(MAX) NULL,
    created_at DATETIME2 NULL,
    updated_at DATETIME2 NULL,
    CONSTRAINT FK_blkt_de FOREIGN KEY (de_kiem_tra_id) REFERENCES dbo.de_kiem_tra(id),
    CONSTRAINT FK_blkt_hv FOREIGN KEY (hoc_vien_id) REFERENCES dbo.hoc_vien(id)
);
GO

-- 8. Chỉ mục tối ưu truy vấn
CREATE INDEX IX_cth_khoa_hoc ON dbo.chuong_trinh_hoc (khoa_hoc_id) WHERE deleted_at IS NULL;
CREATE INDEX IX_bh_chuong ON dbo.bai_hoc (chuong_trinh_hoc_id) WHERE deleted_at IS NULL;
CREATE INDEX IX_tl_bai_hoc ON dbo.tai_lieu (bai_hoc_id);
CREATE INDEX IX_lh_khoa_hoc ON dbo.lop_hoc (khoa_hoc_id) WHERE deleted_at IS NULL;
CREATE INDEX IX_lhv_lop_trang_thai ON dbo.lop_hoc_vien (lop_hoc_id, trang_thai);
CREATE INDEX IX_lich_ngay_gv_phong ON dbo.lich_hoc (ngay_hoc, giang_vien_id, phong_hoc_id);
CREATE INDEX IX_chkt_de ON dbo.cau_hoi_kiem_tra (de_kiem_tra_id, thu_tu);
CREATE INDEX IX_blkt_de_hv ON dbo.bai_lam_kiem_tra (de_kiem_tra_id, hoc_vien_id);
CREATE INDEX IX_tbnn_user_doc ON dbo.thong_bao_nguoi_nhan (user_id, da_doc, created_at DESC);
CREATE INDEX IX_nk_created_at ON dbo.nhat_ky_he_thong (created_at DESC, id DESC);
GO

