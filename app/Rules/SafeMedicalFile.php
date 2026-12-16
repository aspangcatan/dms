<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * The only file check in the system. The list is fixed here on purpose:
 * no setting can add a type. Files are not scanned for malware.
 */
class SafeMedicalFile implements ValidationRule
{
    public const TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    /** Refused anywhere in the name, as in "scan.exe.pdf". */
    private const DANGEROUS = [
        'exe', 'com', 'bat', 'cmd', 'msi', 'msp', 'scr', 'pif', 'cpl', 'dll', 'sys', 'jar', 'lnk', 'reg', 'hta', 'inf',
        'vbs', 'vbe', 'js', 'jse', 'mjs', 'ws', 'wsf', 'wsh', 'ps1', 'psm1', 'sh', 'bash', 'py', 'pl', 'rb', 'cgi',
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'asp', 'aspx', 'jsp', 'jspx',
        'htm', 'html', 'xhtml', 'shtml', 'svg', 'xml', 'htaccess', 'docm', 'xlsm', 'pptm', 'iso', 'img', 'apk', 'app', 'dmg',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('This file could not be uploaded. Please try again.');

            return;
        }

        $parts = array_map(fn (string $part) => strtolower(trim($part)), explode('.', $value->getClientOriginalName()));
        $expected = count($parts) > 1 ? (self::TYPES[end($parts)] ?? null) : null;

        if ($expected === null) {
            $fail('Only PDF, JPG and PNG files can be uploaded.');
        } elseif (array_intersect($parts, self::DANGEROUS) !== []) {
            $fail('This file name contains a file type that is not allowed. Rename the file and try again.');
        } elseif ($value->getMimeType() !== $expected) {
            $fail('The content of this file does not match its name. Save it again as PDF, JPG or PNG.');
        }
    }
}
