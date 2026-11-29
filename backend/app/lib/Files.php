<?php
declare(strict_types=1);

/** Dateien liegen in der Datenbank – damit sind sie Teil jedes Backups. */
final class Files
{
    public const MAX_UPLOAD = 15 * 1024 * 1024;
    private const BLOCKED_EXT = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'htaccess', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg'];

    public static function store(string $ownerType, int $ownerId, string $name, string $mime, string $data, ?int $userId = null, ?int $messageId = null): int
    {
        $st = Db::pdo()->prepare('INSERT INTO files (owner_type, owner_id, message_id, name, mime, size, data, user_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->bindValue(1, $ownerType);
        $st->bindValue(2, $ownerId, PDO::PARAM_INT);
        $st->bindValue(3, $messageId, $messageId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $st->bindValue(4, mb_substr($name, 0, 255));
        $st->bindValue(5, preg_match('#^[\w.+-]+/[\w.+-]+$#', $mime) ? $mime : 'application/octet-stream');
        $st->bindValue(6, strlen($data), PDO::PARAM_INT);
        $st->bindValue(7, $data, PDO::PARAM_LOB);
        $st->bindValue(8, $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $st->bindValue(9, now());
        $st->execute();
        return (int)Db::pdo()->lastInsertId();
    }

    /** Verarbeitet ein Upload-Feld ($_FILES[...]) – gibt Fehlertext oder null zurück */
    public static function fromUpload(array $f, string $ownerType, int $ownerId, int $userId): ?string
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Keine Datei ausgewählt.';
        if ($f['error'] !== UPLOAD_ERR_OK) return 'Upload fehlgeschlagen (Code ' . $f['error'] . ').';
        if ($f['size'] > self::MAX_UPLOAD) return 'Die Datei ist größer als 15 MB.';
        $name = MailMime::sanitizeFilename((string)$f['name']) ?: 'datei';
        $ext = mb_strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, self::BLOCKED_EXT, true)) return 'Dieser Dateityp ist aus Sicherheitsgründen nicht erlaubt.';
        $mime = function_exists('mime_content_type') ? (mime_content_type($f['tmp_name']) ?: 'application/octet-stream') : 'application/octet-stream';
        $data = (string)file_get_contents($f['tmp_name']);
        self::store($ownerType, $ownerId, $name, $mime, $data, $userId);
        Activity::log('file_upload', $ownerType, $ownerId, $name);
        return null;
    }

    /** Liefert eine Datei aus – immer als Download, nie im Browser ausgeführt */
    public static function send(array $f): never
    {
        $inline = in_array($f['mime'], ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'], true);
        header('Content-Type: ' . ($inline ? $f['mime'] : 'application/octet-stream'));
        header('Content-Length: ' . strlen((string)$f['data']));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($f['name']));
        header('Cache-Control: private, no-store');
        echo $f['data'];
        exit;
    }

    public static function human(int $b): string
    {
        return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
    }
}
