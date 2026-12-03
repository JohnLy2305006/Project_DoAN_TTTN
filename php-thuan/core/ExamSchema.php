<?php

declare(strict_types=1);

class ExamSchema
{
    private static bool $ensured = false;

    public static function ensure(): void
    {
        if (self::$ensured) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && ! empty($_SESSION['_schema_verified']['exam_v3'])) {
            self::$ensured = true;
            return;
        }
        self::$ensured = true;

        if (Database::mode() === 'pdo_mysql') {
            self::ensureMysql();
            return;
        }

        Database::execute("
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
            )
        ");

        Database::execute("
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
            )
        ");

        Database::execute("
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
            )
        ");

        Database::execute("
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
            )
        ");

        Database::execute("
            IF COL_LENGTH(N'dbo.de_kiem_tra', N'tao_cho_user_id') IS NULL
            ALTER TABLE dbo.de_kiem_tra ADD tao_cho_user_id BIGINT NULL
        ");

        $indexes = [
            ['dbo.chuong_trinh_hoc', 'IX_cth_khoa_hoc', '(khoa_hoc_id) WHERE deleted_at IS NULL'],
            ['dbo.bai_hoc', 'IX_bh_chuong', '(chuong_trinh_hoc_id) WHERE deleted_at IS NULL'],
            ['dbo.tai_lieu', 'IX_tl_bai_hoc', '(bai_hoc_id)'],
            ['dbo.lop_hoc', 'IX_lh_khoa_hoc', '(khoa_hoc_id) WHERE deleted_at IS NULL'],
            ['dbo.lop_hoc_vien', 'IX_lhv_lop_trang_thai', '(lop_hoc_id, trang_thai)'],
            ['dbo.lich_hoc', 'IX_lich_ngay_gv_phong', '(ngay_hoc, giang_vien_id, phong_hoc_id)'],
            ['dbo.cau_hoi_kiem_tra', 'IX_chkt_de', '(de_kiem_tra_id, thu_tu)'],
            ['dbo.bai_lam_kiem_tra', 'IX_blkt_de_hv', '(de_kiem_tra_id, hoc_vien_id)'],
            ['dbo.thong_bao_nguoi_nhan', 'IX_tbnn_user_doc', '(user_id, da_doc, created_at DESC)'],
            ['dbo.nhat_ky_he_thong', 'IX_nk_created_at', '(created_at DESC, id DESC)'],
        ];
        foreach ($indexes as [$table, $name, $cols]) {
            Database::execute(
                "IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'{$name}' AND object_id = OBJECT_ID(N'{$table}'))
                 CREATE INDEX {$name} ON {$table} {$cols}"
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_schema_verified']['exam_v3'] = true;
        }
    }

    private static function ensureMysql(): void
    {
        Database::execute("
            CREATE TABLE IF NOT EXISTS kho_file_de (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ten_file VARCHAR(255) NOT NULL,
                duong_dan_file VARCHAR(500) NOT NULL,
                loai_file VARCHAR(20) NOT NULL,
                so_cau_hoi INT NOT NULL DEFAULT 0,
                cau_hoi_json LONGTEXT NOT NULL,
                nguoi_tao_id BIGINT NOT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                deleted_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        Database::execute("
            CREATE TABLE IF NOT EXISTS de_kiem_tra (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ma_de VARCHAR(50) NOT NULL UNIQUE,
                tieu_de VARCHAR(255) NOT NULL,
                khoa_hoc_id BIGINT NULL,
                lop_hoc_id BIGINT NULL,
                thoi_gian_lam_phut INT NOT NULL DEFAULT 30,
                diem_toi_da DECIMAL(5,2) NOT NULL DEFAULT 10.00,
                nguon_file_ten VARCHAR(255) NULL,
                nguon_file_duong_dan VARCHAR(500) NULL,
                trang_thai VARCHAR(30) NOT NULL DEFAULT 'nhap',
                nguoi_tao_id BIGINT NOT NULL,
                tao_cho_user_id BIGINT NULL,
                mo_ta TEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                deleted_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        Database::execute("
            CREATE TABLE IF NOT EXISTS cau_hoi_kiem_tra (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                de_kiem_tra_id BIGINT UNSIGNED NOT NULL,
                thu_tu INT NOT NULL DEFAULT 1,
                loai_cau_hoi VARCHAR(30) NOT NULL DEFAULT 'trac_nghiem',
                noi_dung TEXT NOT NULL,
                phuong_an_json TEXT NULL,
                dap_an_dung VARCHAR(50) NULL,
                giai_thich TEXT NULL,
                diem DECIMAL(5,2) NOT NULL DEFAULT 1.00,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        Database::execute("
            CREATE TABLE IF NOT EXISTS bai_lam_kiem_tra (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                de_kiem_tra_id BIGINT UNSIGNED NOT NULL,
                hoc_vien_id BIGINT NOT NULL,
                tong_diem DECIMAL(5,2) NULL,
                so_cau_dung INT NOT NULL DEFAULT 0,
                tong_so_cau INT NOT NULL DEFAULT 0,
                bat_dau_luc DATETIME NOT NULL,
                nop_luc DATETIME NULL,
                trang_thai VARCHAR(30) NOT NULL DEFAULT 'da_nop',
                chi_tiet_tra_loi_json LONGTEXT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

