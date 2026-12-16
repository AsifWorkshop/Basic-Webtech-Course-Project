<?php

class UploadFilter
{
    private string $uploadDir;
    private int $maxBytes = 2097152; // 2 MB
    private array $allowedMimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(?string $uploadDir = null)
    {
        $this->uploadDir = $uploadDir ?? dirname(__DIR__) . '/uploads';
    }

    private function sendJson(int $statusCode, array $payload): string
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($payload);
    }

    public function uploadProfilePicture(array $files, string $fieldName = 'profile_pic'): string
    {
        if (!isset($files[$fieldName]) || !is_array($files[$fieldName])) {
            return $this->sendJson(400, [
                'success' => false,
                'message' => 'No file uploaded.',
            ]);
        }

        $file = $files[$fieldName];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->sendJson(400, [
                'success' => false,
                'message' => 'File upload failed.',
            ]);
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return $this->sendJson(400, [
                'success' => false,
                'message' => 'Invalid uploaded file.',
            ]);
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $this->maxBytes) {
            return $this->sendJson(413, [
                'success' => false,
                'message' => 'File must be between 1 byte and 2 MB.',
            ]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $tmpName) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!is_string($mimeType) || !isset($this->allowedMimeToExt[$mimeType])) {
            return $this->sendJson(415, [
                'success' => false,
                'message' => 'Only JPG, PNG, and WEBP images are allowed.',
            ]);
        }

        if (!is_dir($this->uploadDir) && !mkdir($this->uploadDir, 0755, true) && !is_dir($this->uploadDir)) {
            return $this->sendJson(500, [
                'success' => false,
                'message' => 'Upload directory is not available.',
            ]);
        }

        $ext = $this->allowedMimeToExt[$mimeType];
        $safeName = 'profile_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destination = rtrim($this->uploadDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;

        if (!move_uploaded_file($tmpName, $destination)) {
            return $this->sendJson(500, [
                'success' => false,
                'message' => 'Failed to save uploaded file.',
            ]);
        }

        return $this->sendJson(200, [
            'success' => true,
            'path'    => 'uploads/' . $safeName,
        ]);
    }
}