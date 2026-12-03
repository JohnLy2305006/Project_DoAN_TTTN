<?php

declare(strict_types=1);

class Database
{
    private static ?PDO $pdo = null;
    private static mixed $odbcConn = null;
    private static string $mode = ''; // 'pdo_sqlsrv' | 'odbc' | 'pdo_mysql'
    private static bool $inOdbcTx = false;
    private static array $config = [];

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function mode(): string
    {
        self::connect();

        return self::$mode;
    }

    private static function connect(): void
    {
        if (self::$mode !== '') {
            return;
        }

        $db = self::$config['db'];
        $driver = strtolower((string) ($db['driver'] ?? 'sqlsrv'));

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $db['host'] ?: '127.0.0.1',
                $db['port'] ?: '3306',
                $db['database']
            );
            self::$pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$mode = 'pdo_mysql';
            return;
        }

        $server = (string) ($db['host'] ?? '.\\SQLEXPRESS');
        if (! empty($db['port'])) {
            $server .= ',' . $db['port'];
        }
        $database = (string) ($db['database'] ?? 'edutech');
        $user = (string) ($db['username'] ?? '');
        $pass = (string) ($db['password'] ?? '');
        $trustCert = ! empty($db['trust_server_certificate']) ? 'Yes' : 'No';

        // Ưu tiên pdo_sqlsrv nếu PHP đã cài DLL sqlsrv
        if (extension_loaded('pdo_sqlsrv')) {
            $dsn = "sqlsrv:Server={$server};Database={$database};TrustServerCertificate=" . ($trustCert === 'Yes' ? 'true' : 'false');
            self::$pdo = new PDO($dsn, $user !== '' ? $user : null, $user !== '' ? $pass : null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$mode = 'pdo_sqlsrv';
            return;
        }

        // Dùng extension=odbc (php_odbc.dll có sẵn trong PHP) với ODBC Driver for SQL Server
        if (! extension_loaded('odbc')) {
            throw new RuntimeException('Chưa bật extension PHP cho SQL Server. Vui lòng chạy PHP với "-d extension=odbc" hoặc bật extension=odbc trong php.ini.');
        }

        // Tăng giới hạn đọc cột NVARCHAR(MAX)/TEXT từ mặc định 4096 bytes lên 16MB để tránh cắt cụt JSON/nội dung dài
        @ini_set('odbc.defaultlrl', '16777216');

        $odbcDriver = (string) ($db['odbc_driver'] ?? 'ODBC Driver 17 for SQL Server');
        $authPart = $user !== ''
            ? "Uid={$user};Pwd={$pass};"
            : 'Trusted_Connection=Yes;';

        $connStr = "Driver={{$odbcDriver}};Server={$server};Database={$database};{$authPart}TrustServerCertificate={$trustCert};MARS_Connection=Yes;";
        $conn = @odbc_connect($connStr, '', '');
        if ($conn === false) {
            throw new RuntimeException('Không thể kết nối SQL Server qua ODBC: ' . odbc_errormsg());
        }

        self::$odbcConn = $conn;
        self::$mode = 'odbc';
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        self::connect();

        if (self::$mode !== 'odbc') {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        }

        $res = self::odbcRun($sql, $params);
        $rows = [];
        while ($row = odbc_fetch_array($res)) {
            $rows[] = $row;
        }
        odbc_free_result($res);

        return $rows;
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        self::connect();

        if (self::$mode !== 'odbc') {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch();

            return $row === false ? null : $row;
        }

        $res = self::odbcRun($sql, $params);
        $row = odbc_fetch_array($res);
        odbc_free_result($res);

        return $row === false ? null : $row;
    }

    public static function fetchValue(string $sql, array $params = [], mixed $default = null): mixed
    {
        self::connect();

        if (self::$mode !== 'odbc') {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            $val = $stmt->fetchColumn();

            return $val === false ? $default : $val;
        }

        $res = self::odbcRun($sql, $params);
        $val = $default;
        if (odbc_fetch_row($res)) {
            $fetched = odbc_result($res, 1);
            if ($fetched !== false) {
                $val = $fetched;
            }
        }
        odbc_free_result($res);

        return $val;
    }

    public static function execute(string $sql, array $params = []): int
    {
        self::connect();

        if (self::$mode !== 'odbc') {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->rowCount();
        }

        $res = self::odbcRun($sql, $params);
        $affected = odbc_num_rows($res);
        odbc_free_result($res);

        return max(0, (int) $affected);
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::connect();

        if (self::$mode === 'pdo_mysql') {
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);

            return (int) self::$pdo->lastInsertId();
        }

        $tsql = self::injectOutputInsertedId($sql);

        if (self::$mode === 'pdo_sqlsrv') {
            $stmt = self::$pdo->prepare($tsql);
            $stmt->execute($params);
            $id = $stmt->fetchColumn();

            return (int) $id;
        }

        $res = self::odbcRun($tsql, $params);
        $id = 0;
        if (odbc_fetch_row($res)) {
            $id = (int) odbc_result($res, 1);
        }
        odbc_free_result($res);

        return $id;
    }

    public static function transaction(callable $callback): mixed
    {
        self::connect();

        if (self::$mode !== 'odbc') {
            $started = ! self::$pdo->inTransaction();
            if ($started) {
                self::$pdo->beginTransaction();
            }

            try {
                $result = $callback(self::$pdo);
                if ($started && self::$pdo->inTransaction()) {
                    self::$pdo->commit();
                }

                return $result;
            } catch (Throwable $e) {
                if ($started && self::$pdo->inTransaction()) {
                    self::$pdo->rollBack();
                }
                throw $e;
            }
        }

        $started = ! self::$inOdbcTx;
        if ($started) {
            if (! odbc_autocommit(self::$odbcConn, false)) {
                throw new RuntimeException('Không thể bắt đầu transaction ODBC: ' . odbc_errormsg(self::$odbcConn));
            }
            self::$inOdbcTx = true;
        }

        try {
            $result = $callback(self::$odbcConn);
            if ($started && self::$inOdbcTx) {
                odbc_commit(self::$odbcConn);
                odbc_autocommit(self::$odbcConn, true);
                self::$inOdbcTx = false;
            }

            return $result;
        } catch (Throwable $e) {
            if ($started && self::$inOdbcTx) {
                odbc_rollback(self::$odbcConn);
                odbc_autocommit(self::$odbcConn, true);
                self::$inOdbcTx = false;
            }
            throw $e;
        }
    }

    private static function injectOutputInsertedId(string $sql): string
    {
        if (stripos($sql, 'OUTPUT INSERTED.') !== false) {
            return $sql;
        }

        return (string) preg_replace('/\bVALUES\b/i', 'OUTPUT INSERTED.id VALUES', $sql, 1);
    }

    /**
     * Thực thi truy vấn trên php_odbc, xử lý an toàn trường hợp chuỗi bắt đầu & kết thúc bằng dấu nháy đơn
     * (vì odbc_execute mặc định xem '... ' là tên tệp).
     */
    private static function odbcRun(string $sql, array $params): mixed
    {
        [$preparedSql, $boundParams] = self::sanitizeOdbcParams($sql, array_values($params));

        if (empty($boundParams)) {
            $res = @odbc_exec(self::$odbcConn, $preparedSql);
            if ($res === false) {
                throw new RuntimeException('SQL Server ODBC Error: ' . odbc_errormsg(self::$odbcConn));
            }

            return $res;
        }

        $stmt = @odbc_prepare(self::$odbcConn, $preparedSql);
        if ($stmt === false) {
            throw new RuntimeException('SQL Server ODBC Prepare Error: ' . odbc_errormsg(self::$odbcConn));
        }

        $ok = @odbc_execute($stmt, $boundParams);
        if (! $ok) {
            $err = odbc_errormsg(self::$odbcConn);
            odbc_free_result($stmt);
            throw new RuntimeException('SQL Server ODBC Execute Error: ' . $err);
        }

        return $stmt;
    }

    private static function sanitizeOdbcParams(string $sql, array $params): array
    {
        $needsRewrite = false;
        foreach ($params as $p) {
            if (is_string($p) && strlen($p) >= 2 && $p[0] === "'" && $p[strlen($p) - 1] === "'") {
                $needsRewrite = true;
                break;
            }
        }

        if (! $needsRewrite) {
            $normalized = array_map(function ($v) {
                if (is_bool($v)) {
                    return $v ? 1 : 0;
                }
                return $v;
            }, $params);

            return [$sql, $normalized];
        }

        $newParams = [];
        $idx = 0;
        $newSql = (string) preg_replace_callback('/\?/', function () use (&$idx, $params, &$newParams) {
            $val = $params[$idx++] ?? null;
            if (is_string($val) && strlen($val) >= 2 && $val[0] === "'" && $val[strlen($val) - 1] === "'") {
                return "N'" . str_replace("'", "''", $val) . "'";
            }
            $newParams[] = is_bool($val) ? ($val ? 1 : 0) : $val;

            return '?';
        }, $sql);

        return [$newSql, $newParams];
    }
}
