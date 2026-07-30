<?php

namespace App\Traits;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

trait ValidatesFileUpload
{
    /**
     * Allowed image extensions
     */
    protected array $allowedImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];

    /**
     * Allowed image MIME types
     */
    protected array $allowedImageMimeTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'image/svg+xml',
        'image/x-icon',
        'image/vnd.microsoft.icon',
    ];

    /**
     * Maximum file size in kilobytes (5MB default)
     */
    protected int $maxFileSizeKB = 5120;

    /**
     * Validate an uploaded file is a safe image.
     *
     * @param UploadedFile $file The uploaded file to validate
     * @param array $allowedExtensions Override default allowed extensions
     * @param array $allowedMimeTypes Override default allowed MIME types
     * @return bool
     */
    protected function validateImageUpload(UploadedFile $file, array $allowedExtensions = [], array $allowedMimeTypes = []): bool
    {
        $extensions = !empty($allowedExtensions) ? $allowedExtensions : $this->allowedImageExtensions;
        $mimeTypes = !empty($allowedMimeTypes) ? $allowedMimeTypes : $this->allowedImageMimeTypes;

        // Check file extension (case-insensitive)
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $extensions)) {
            Log::warning('File upload rejected: invalid extension', [
                'extension' => $extension,
                'allowed' => $extensions,
                'original_name' => $file->getClientOriginalName(),
            ]);
            return false;
        }

        // Check MIME type
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, $mimeTypes)) {
            Log::warning('File upload rejected: invalid MIME type', [
                'mime_type' => $mimeType,
                'allowed' => $mimeTypes,
                'original_name' => $file->getClientOriginalName(),
            ]);
            return false;
        }

        // Check file size
        if ($file->getSize() > ($this->maxFileSizeKB * 1024)) {
            Log::warning('File upload rejected: file too large', [
                'size' => $file->getSize(),
                'max_allowed' => $this->maxFileSizeKB * 1024,
                'original_name' => $file->getClientOriginalName(),
            ]);
            return false;
        }

        // Check for double extensions (e.g., file.php.jpg)
        $originalName = $file->getClientOriginalName();
        $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'pht', 'phar', 'sh', 'bash', 'exe', 'bat', 'cmd', 'com', 'js', 'html', 'htm', 'shtml'];
        $nameParts = explode('.', $originalName);
        if (count($nameParts) > 2) {
            // Check all intermediate extensions for dangerous ones
            array_shift($nameParts); // remove the filename part
            array_pop($nameParts);   // remove the last extension (already validated above)
            foreach ($nameParts as $part) {
                if (in_array(strtolower($part), $dangerousExtensions)) {
                    Log::warning('File upload rejected: dangerous double extension detected', [
                        'original_name' => $originalName,
                        'suspicious_extension' => $part,
                    ]);
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Get a safe filename for the uploaded file.
     * Strips dangerous characters and generates a unique name.
     *
     * @param string $prefix A prefix for the filename
     * @param string $extension The file extension
     * @return string
     */
    protected function generateSafeFilename(string $prefix, string $extension): string
    {
        $safeName = preg_replace('/[^a-zA-Z0-9\-_]/', '', $prefix);
        $safeName = substr($safeName, 0, 50); // limit prefix length
        return $safeName . date('-Y-m-d-h-i-s-') . rand(999, 9999) . '.' . strtolower($extension);
    }
}
