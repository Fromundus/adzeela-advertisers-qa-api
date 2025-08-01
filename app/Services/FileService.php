<?php

namespace App\Services;

use App\Models\File as FileModel;
use ErrorException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use getID3;

class FileService
{
    public function save_media($media_id, $img, $module = 'files', $name = null)
    {
        $user_id = Auth::user()->id;
        $allowedFileTypes = [
            'jpg', 'jpeg', 'png', 'mp4', 'mov', 'avi', 'wmv'
        ];

        $mimetype = $this->base64_mimetype($img);
        $image = $img;

        if (!$mimetype) {
            try {
                $d = explode(':', substr($img, 0, strpos($img, ';')));
                if (count($d) > 1) {
                    $d = $d[1];
                } else {
                    $err = $this->createErrorMessage("File type is not allowed. Please upload only a 'jpg', 'jpeg', 'png', 'mp4', 'mov', 'avi', 'wmv' file type.");
                    return $err;
                }
                $mimetype = explode('/', $d)[1];
            } catch (Exception $e) {
                $err = $this->createErrorMessage("File type is not allowed. Please upload only a 'jpg', 'jpeg', 'png', 'mp4', 'mov', 'avi', 'wmv' file type.");
                return $err;
            }

            $replace = substr($img, 0, strpos($img, ',') + 1);
            $image = str_replace($replace, '', $img);
            $image = str_replace(' ', '+', $image);
        }

        if (!in_array($mimetype, $allowedFileTypes)) {
            $err = $this->createErrorMessage("File type is not allowed. Please upload only a 'jpg', 'jpeg', 'png', 'mp4', 'mov', 'avi', 'wmv' file type.");
            return $err;
        }

        $mod_ex = explode("_", $module);
        $mod_pre = "";

        foreach ($mod_ex as $m) {
            $mod_pre .= mb_substr($m, 0, 1);
        }

        $file_name = $name != null ? $name . '.' . $mimetype : $mod_pre . '_' . $user_id . '-' . Str::random(10) . '.' . $mimetype;

        $file_path = $module . '/' . $file_name;
        $public_path = "/public/media/{$media_id}/" . $file_path;
        Storage::put($public_path, base64_decode($image));

        $file_type = explode('/', $mimetype)[0];
        $orientation = null;

        // Check if the file is an image
        if (in_array($mimetype, ['jpg', 'jpeg', 'png'])) {
            $image_data = base64_decode($image);
            $image_info = getimagesizefromstring($image_data);
            if ($image_info) {
                $width = $image_info[0];
                $height = $image_info[1];

                if ($width > $height) {
                    $orientation = 'landscape';
                } elseif ($width < $height) {
                    $orientation = 'portrait';
                } else {
                    $orientation = 'square';
                }
            }
            $file_type = 'image';
        } elseif (in_array($mimetype, ['mp4', 'mov', 'avi', 'wmv'])) {
            // Use getID3 to analyze the video file
            $decoded_file_path = Storage::path($public_path); // Full path to the saved video

            // Initialize getID3 engine
            $getID3 = new getID3();
            $file_info = $getID3->analyze($decoded_file_path);

            if (isset($file_info['video']['resolution_x']) && isset($file_info['video']['resolution_y'])) {
                $width = $file_info['video']['resolution_x'];
                $height = $file_info['video']['resolution_y'];

                if ($width > $height) {
                    $orientation = 'landscape';
                } elseif ($width < $height) {
                    $orientation = 'portrait';
                } else {
                    $orientation = 'square';
                }
            }
            $file_type = 'video';
        }

        $new_file = new FileModel;
        $new_file->media_id = $media_id;
        $new_file->name = $file_name;
        $new_file->type = $file_type;
        $new_file->size = Storage::size($public_path);
        $new_file->path = $public_path;
        $new_file->mime_type = $mimetype;
        $new_file->orientation = $orientation;

        if ($new_file->save()) {
            return $new_file->id;
        }
    }

    private function base64_mimetype(string $encoded, bool $strict = true): ?string
    {
        if ($decoded = base64_decode($encoded, $strict)) {
            $tmpFile = tmpFile();
            $tmpFilename = stream_get_meta_data($tmpFile)['uri'];

            file_put_contents($tmpFilename, $decoded);
            $mime_content_type = mime_content_type($tmpFilename) ? explode('/', mime_content_type($tmpFilename)) : null;
            return $mime_content_type[1] ?: null;
        }

        return null;
    }

    static function createErrorMessage(string $message): array
    {
        throw new ErrorException($message);
    }

    public function fileView($folder, $name)
    {
        $file_path = Storage::path('public/' . $folder . "/" . $name);
        $app_url = config('app.url');
        $img_str_path = str_replace($app_url, public_path(), $file_path);
        if (!File::exists($img_str_path)) {
            abort(404);
        }
        return response()->file($file_path);
    }
}
