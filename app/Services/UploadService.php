<?php
namespace App\Services;

use App\Core\Config;

/**
 * Xử lý tệp đính kèm chat: whitelist phần mở rộng, kiểm tra MIME thực tế bằng finfo,
 * giới hạn dung lượng, đổi tên ngẫu nhiên và lưu NGOÀI thư mục public (storage/uploads/chat).
 */
class UploadService
{
    private const MIMES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ];
    private const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public static function dir(): string
    {
        $dir = BASE_PATH . '/storage/uploads/chat';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** Chuẩn hóa $_FILES['files'] (một hoặc nhiều tệp) thành danh sách. */
    public static function collect(?array $field): array
    {
        if (!$field || !isset($field['name'])) {
            return [];
        }
        $list = [];
        if (is_array($field['name'])) {
            foreach ($field['name'] as $i => $name) {
                if ($field['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                $list[] = ['name' => $name, 'tmp_name' => $field['tmp_name'][$i], 'error' => $field['error'][$i], 'size' => $field['size'][$i]];
            }
        } elseif ($field['error'] !== UPLOAD_ERR_NO_FILE) {
            $list[] = $field;
        }
        return $list;
    }

    /**
     * Kiểm tra danh sách tệp.
     * @return array [error|null, prepared[]] mỗi phần tử: tmp, original_name, stored_name, mime_type, file_size, is_image
     */
    public static function validate(array $files): array
    {
        $cfg = Config::get('app.chat');
        if (count($files) > (int) $cfg['max_files']) {
            return [__('chat.err_too_many_files', ['n' => $cfg['max_files']]), []];
        }
        $max = (int) $cfg['max_file_mb'] * 1024 * 1024;
        $out = [];
        foreach ($files as $f) {
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $tooBig = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
                return [$tooBig ? __('chat.err_file_size', ['mb' => $cfg['max_file_mb']]) : __('chat.err_upload'), []];
            }
            if ($f['size'] > $max || $f['size'] <= 0) {
                return [__('chat.err_file_size', ['mb' => $cfg['max_file_mb']]), []];
            }
            if (!is_uploaded_file($f['tmp_name'])) {
                return [__('chat.err_upload'), []];
            }
            $original = self::cleanName((string) $f['name']);
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            if (!in_array($ext, $cfg['allowed_ext'], true) || !isset(self::MIMES[$ext])) {
                return [__('chat.err_file_type'), []];
            }
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file($f['tmp_name']);
            if (!in_array($mime, self::MIMES[$ext], true)) {
                return [__('chat.err_file_type'), []];
            }
            $isImage = in_array($ext, self::IMAGE_EXT, true);
            if ($isImage && @getimagesize($f['tmp_name']) === false) {
                return [__('chat.err_file_type'), []];
            }
            $out[] = [
                'tmp'           => $f['tmp_name'],
                'original_name' => $original,
                'stored_name'   => bin2hex(random_bytes(16)) . '.' . $ext,
                'mime_type'     => $mime,
                'file_size'     => (int) $f['size'],
                'is_image'      => $isImage,
            ];
        }
        return [null, $out];
    }

    public static function store(array $prepared): bool
    {
        $dest = self::dir() . '/' . $prepared['stored_name'];
        return move_uploaded_file($prepared['tmp'], $dest);
    }

    public static function remove(string $storedName): void
    {
        if (preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,4}$/', $storedName)) {
            @unlink(self::dir() . '/' . $storedName);
        }
    }

    public static function path(string $storedName): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,4}$/', $storedName)) {
            return null;
        }
        $p = self::dir() . '/' . $storedName;
        return is_file($p) ? $p : null;
    }

    private static function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"\/\\\\<>:*?|]+/u', '', $name) ?? '';
        $name = trim($name);
        if (mb_strlen($name) > 150) {
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 140) . ($ext ? '.' . $ext : '');
        }
        return $name === '' ? 'file' : $name;
    }
}
