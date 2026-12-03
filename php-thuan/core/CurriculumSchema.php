<?php

declare(strict_types=1);

class CurriculumSchema
{
    private static bool $ensured = false;

    public static function ensure(): void
    {
        if (self::$ensured) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && ! empty($_SESSION['_schema_verified']['curriculum_v1'])) {
            self::$ensured = true;
            return;
        }
        self::$ensured = true;

        if (Database::mode() === 'pdo_mysql') {
            $nullable = Database::fetchValue(
                "SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tai_lieu' AND COLUMN_NAME = 'bai_hoc_id'",
                [],
                'YES'
            );
            if ($nullable === 'NO') {
                Database::execute('ALTER TABLE tai_lieu MODIFY bai_hoc_id BIGINT NULL');
            }
            return;
        }

        $nullable = Database::fetchValue(
            "SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'dbo' AND TABLE_NAME = 'tai_lieu' AND COLUMN_NAME = 'bai_hoc_id'",
            [],
            'YES'
        );
        if ($nullable === 'NO') {
            Database::execute('ALTER TABLE dbo.tai_lieu ALTER COLUMN bai_hoc_id BIGINT NULL');
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_schema_verified']['curriculum_v1'] = true;
        }
    }
}

