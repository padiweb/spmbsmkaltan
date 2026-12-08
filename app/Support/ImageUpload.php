<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Simpan foto dari admin ke public/uploads/<folder>. Gambar dibaca ulang & ditulis ulang
 * dengan GD (membuang EXIF/payload tersembunyi, mengecilkan ukuran), nama file acak.
 */
class ImageUpload
{
    public const RULE = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public static function store(UploadedFile $file, string $folder, int $maxSide = 1600): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $img) {
            throw ValidationException::withMessages(['image' => 'Berkas gambar tidak dapat dibaca. Gunakan JPG, PNG, atau WEBP.']);
        }

        // putar sesuai EXIF (foto dari HP)
        if (function_exists('exif_read_data') && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg'], true)) {
            $exif = @exif_read_data($file->getRealPath());
            $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($rot && ($r = imagerotate($img, $rot, 0))) {
                $img = $r;
            }
        }

        [$w, $h] = [imagesx($img), imagesy($img)];
        if (max($w, $h) > $maxSide) {
            $scale = $maxSide / max($w, $h);
            $img = imagescale($img, (int) round($w * $scale), (int) round($h * $scale)) ?: $img;
        }

        // latar putih untuk PNG transparan, simpan sebagai JPEG
        $canvas = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));

        $dir = public_path('uploads/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(10)).'.jpg';
        imagejpeg($canvas, $dir.'/'.$name, 84);

        return 'uploads/'.$folder.'/'.$name;
    }

    /** Hapus berkas hanya bila berada di public/uploads (gambar bawaan di public/img tidak disentuh). */
    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..')) {
            @unlink(public_path($path));
        }
    }
}
