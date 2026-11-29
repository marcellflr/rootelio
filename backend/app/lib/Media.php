<?php
declare(strict_types=1);

/**
 * Mediathek der Website: Bilder liegen im Ordner /media/ der Website (nicht in der Datenbank), damit
 * sie direkt und schnell ausgeliefert werden. Große Fotos werden beim Hochladen verkleinert.
 */
final class Media
{
    public const MAX_UPLOAD = 15 * 1024 * 1024;
    private const MAX_EDGE = 2400;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public static function dir(): ?string
    {
        $site = Updater::websiteRoot();
        if (!$site) return null;
        $d = $site . '/media';
        if (!is_dir($d)) @mkdir($d, 0755, true);
        return is_dir($d) ? $d : null;
    }

    /** @return array{file:string,width:int,height:int} */
    public static function upload(array $f, int $userId): array
    {
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Bitte ein Bild auswählen.');
        if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload fehlgeschlagen (Code ' . $f['error'] . ').');
        if ($f['size'] > self::MAX_UPLOAD) throw new RuntimeException('Das Bild ist größer als 15 MB.');
        $info = @getimagesize($f['tmp_name']);
        $mime = $info['mime'] ?? '';
        if (!$info || !isset(self::TYPES[$mime])) throw new RuntimeException('Bitte ein Bild als JPG, PNG, WebP oder GIF hochladen.');
        $dir = self::dir() ?? throw new RuntimeException('Der Ordner der Website wurde nicht gefunden.');

        $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtr(mb_strtolower(pathinfo((string)$f['name'], PATHINFO_FILENAME)), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'])) ?? '', '-') ?: 'bild';
        $base = substr($base, 0, 50) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        [$w, $h] = [(int)$info[0], (int)$info[1]];

        // Mit GD: verkleinern, EXIF-Drehung anwenden, Metadaten (z. B. GPS) entfernen
        if (extension_loaded('gd') && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $img = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']),
                'image/png' => @imagecreatefrompng($f['tmp_name']),
                'image/webp' => @imagecreatefromwebp($f['tmp_name']),
            };
            if ($img) {
                if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                    $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
                    $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
                    if ($rot) { $img = imagerotate($img, $rot, 0) ?: $img; }
                }
                [$w, $h] = [imagesx($img), imagesy($img)];
                $scale = min(1, self::MAX_EDGE / max($w, $h));
                if ($scale < 1) {
                    $nw = (int)round($w * $scale); $nh = (int)round($h * $scale);
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagealphablending($dst, false); imagesavealpha($dst, true);
                    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    $img = $dst; [$w, $h] = [$nw, $nh];
                }
                $ext = $mime === 'image/png' ? 'png' : 'jpg';
                $file = "$base.$ext";
                $ok = $ext === 'png' ? imagepng($img, "$dir/$file", 8) : imagejpeg($img, "$dir/$file", 84);
                if (!$ok) throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
                return self::record($file, $w, $h, $userId);
            }
        }
        $file = $base . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$file") && !copy($f['tmp_name'], "$dir/$file")) throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
        return self::record($file, $w, $h, $userId);
    }

    private static function record(string $file, int $w, int $h, int $userId): array
    {
        @chmod(self::dir() . "/$file", 0644);
        Db::insert('cms_media', ['file' => $file, 'width' => $w, 'height' => $h, 'size' => (int)@filesize(self::dir() . "/$file"),
            'user_id' => $userId, 'created_at' => now()]);
        Activity::log('file_upload', 'media', null, $file);
        return ['file' => $file, 'width' => $w, 'height' => $h];
    }

    public static function all(): array
    {
        return Db::all('SELECT * FROM cms_media ORDER BY id DESC');
    }

    public static function size(string $src): ?array
    {
        // Mitgelieferte Bilder (z. B. Referenzen) liegen im Website-Ordner
        if (str_starts_with($src, '/assets/')) {
            try {
                $root = Updater::websiteRoot();
                $info = $root && preg_match('#^/assets/[A-Za-z0-9._/-]+$#', $src) ? @getimagesize($root . $src) : false;
            } catch (Throwable) { $info = false; }
            if (!$info) $info = @getimagesize(dirname(APP_ROOT, 2) . '/website' . $src); // Entwicklung/Paketbau
            return $info ? ['w' => (int)$info[0], 'h' => (int)$info[1]] : null;
        }
        $file = basename($src);
        $r = Db::one('SELECT width, height FROM cms_media WHERE file = ?', [$file]);
        return $r ? ['w' => (int)$r['width'], 'h' => (int)$r['height']] : null;
    }

    /** Wird das Bild noch irgendwo verwendet? */
    public static function usedIn(string $file): array
    {
        $needle = '/media/' . $file;
        $pages = [];
        foreach (SiteContent::all() as $page => $data) {
            if (str_contains(json_encode($data, JSON_UNESCAPED_SLASHES) ?: '', $needle)) $pages[] = SiteSchema::pages()[$page]['title'];
        }
        return $pages;
    }

    public static function delete(int $id): void
    {
        $m = Db::one('SELECT * FROM cms_media WHERE id = ?', [$id]);
        if (!$m) return;
        if ($used = self::usedIn($m['file'])) throw new RuntimeException('Das Bild wird noch verwendet auf: ' . implode(', ', $used) . '.');
        $dir = self::dir();
        if ($dir && is_file("$dir/{$m['file']}")) @unlink("$dir/{$m['file']}");
        Db::delete('cms_media', $id);
        Activity::log('file_delete', 'media', null, $m['file']);
    }
}
