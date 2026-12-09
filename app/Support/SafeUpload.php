<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves an uploaded file into public/ safely:
 *  - the type is read from the file's content (not the name the browser sent),
 *  - only the listed types are accepted,
 *  - the extension comes from that detected type and the name is random,
 * so an upload can never be stored as .php or any other runnable file.
 * A refused file goes back to the form as a normal validation error.
 */
class SafeUpload
{
    const IMAGES = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    const VIDEOS = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
        'video/x-m4v' => 'm4v',
        'video/ogg' => 'ogv',
    ];

    const PDF = [
        'application/pdf' => 'pdf',
    ];

    /**
     * @param  UploadedFile  $file
     * @param  string  $dir     folder under public/, e.g. 'uploads/user'
     * @param  string  $prefix  start of the stored file name, e.g. 'lc_image'
     * @param  array   $types   detected MIME type => extension
     * @param  string  $field   form field name, for the error message
     * @return string  the stored file name
     */
    public static function save($file, $dir, $prefix, array $types, $field = 'file')
    {
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            throw ValidationException::withMessages([$field => 'The file could not be uploaded. Please try again.']);
        }

        $mime = $file->getMimeType();
        if (!isset($types[$mime])) {
            $allowed = implode(', ', array_unique(array_map('strtoupper', array_values($types))));
            throw ValidationException::withMessages([$field => "This file type is not allowed. Please upload: {$allowed}."]);
        }

        $name = $prefix . Str::random(24) . '.' . $types[$mime];
        $file->move(public_path(trim($dir, '/')), $name);

        return $name;
    }

    /** Extension for an image, taken from its content; refuses anything that is not an allowed image. */
    public static function imageExtension($file, $field = 'image')
    {
        if (!$file instanceof UploadedFile || !$file->isValid() || !isset(self::IMAGES[$file->getMimeType()])) {
            throw ValidationException::withMessages([$field => 'Please upload a JPG, PNG, GIF or WEBP image.']);
        }
        return self::IMAGES[$file->getMimeType()];
    }

    public static function image($file, $dir, $prefix, $field = 'image')
    {
        return self::save($file, $dir, $prefix, self::IMAGES, $field);
    }
}
