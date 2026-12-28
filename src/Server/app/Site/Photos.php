<?php

namespace App\Site;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Photos members upload. Each one is re-drawn before it is kept: turned the right way up, made no larger
 * than the site shows, and without the details a phone writes into it (such as where it was taken).
 * Two files are kept, on the "photos" disk (public/uploads):
 *
 *   /uploads/2026/12/{uuid}.jpg        up to 1600px, for pages and shared links
 *   /uploads/2026/12/{uuid}-card.jpg   up to 640px, for cards and gallery tiles
 *
 * An Item refers to a photo by its address in metadata: logoUrl, imageUrl (the cover) and
 * photos [{url, caption}] (the gallery). An address elsewhere (https://...) works for the first two as well.
 */
class Photos
{
    public const DISK = 'photos';

    public const PREFIX = '/uploads/';

    public const LARGE = 1600;

    public const CARD = 640;

    public const MAX_PIXELS = 40_000_000;

    private const LOCAL = '#^/uploads/(\d{4}/\d{2}/[0-9a-f-]{36})\.(jpg|png)$#';

    /** Validation for one uploaded photo. */
    public static function rules(): array
    {
        return ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:15360', function (string $attribute, mixed $file, callable $fail) {
            $size = $file instanceof UploadedFile && $file->isValid() ? @getimagesize($file->getPathname()) : false;
            if ($size === false) {
                $fail('That file is not a photo we can read. Use a JPG, PNG or WebP.');
            } elseif ($size[0] * $size[1] > self::MAX_PIXELS) {
                $fail('That photo is too large. Use one under 40 megapixels.');
            }
        }];
    }

    /** How many bytes of photos one form can send here: PHP's post_max_size, less room for the text. */
    public static function formLimit(): int
    {
        $limit = ini_parse_quantity((string) ini_get('post_max_size'));

        return $limit <= 0 ? PHP_INT_MAX : max(0, $limit - 512 * 1024);
    }

    /** Keeps a photo and returns its address. */
    public function store(UploadedFile $file): string
    {
        if (! extension_loaded('gd')) {
            throw ValidationException::withMessages(['photos' => 'Photo uploads are not set up on this server yet (PHP needs the GD extension).']);
        }
        $this->raiseMemoryLimit();

        $type = getimagesize($file->getPathname())[2] ?? null;
        $image = @imagecreatefromstring((string) file_get_contents($file->getPathname()));
        if ($image === false) {
            throw ValidationException::withMessages(['photos' => 'That file is not a photo we can read. Use a JPG, PNG or WebP.']);
        }
        if ($type === IMAGETYPE_JPEG) {
            $image = $this->upright($image, $file->getPathname());
        }
        // A PNG stays one, so a logo keeps its transparent background.
        $extension = $type === IMAGETYPE_PNG ? 'png' : 'jpg';
        $name = now()->format('Y/m').'/'.Str::uuid();

        Storage::disk(self::DISK)->put("{$name}.{$extension}", $this->encode($image, self::LARGE, $extension));
        Storage::disk(self::DISK)->put("{$name}-card.{$extension}", $this->encode($image, self::CARD, $extension));

        return self::PREFIX."{$name}.{$extension}";
    }

    /** The small copy of an uploaded photo; any other address as it is. */
    public static function card(?string $url): ?string
    {
        return $url === null ? null : preg_replace(self::LOCAL, self::PREFIX.'$1-card.$2', $url);
    }

    public static function isUploaded(?string $url): bool
    {
        return $url !== null && preg_match(self::LOCAL, $url) === 1;
    }

    /** @return ?array{0:int,1:int} The width and height of an uploaded photo. */
    public static function size(?string $url): ?array
    {
        if (! self::isUploaded($url)) {
            return null;
        }
        $size = @getimagesize(Storage::disk(self::DISK)->path(substr($url, strlen(self::PREFIX))));

        return $size === false ? null : [$size[0], $size[1]];
    }

    /** @return array<int, array{url:string, caption:string}> */
    public static function gallery(array $metadata): array
    {
        $photos = array_filter((array) ($metadata['photos'] ?? []), fn ($p) => is_array($p) && self::isUploaded($p['url'] ?? null));

        return array_values(array_map(fn ($p) => ['url' => $p['url'], 'caption' => (string) ($p['caption'] ?? '')], $photos));
    }

    /** @return string[] Every uploaded photo an Item's metadata refers to. */
    public static function in(array $metadata): array
    {
        $urls = [$metadata['logoUrl'] ?? null, $metadata['imageUrl'] ?? null, ...array_column(self::gallery($metadata), 'url')];

        return array_values(array_filter($urls, fn ($u) => is_string($u) && self::isUploaded($u)));
    }

    /** Deletes the photos an Item had and no longer refers to. */
    public function deleteUnused(array $before, array $after = []): void
    {
        foreach (array_diff(self::in($before), self::in($after)) as $url) {
            Storage::disk(self::DISK)->delete([substr($url, strlen(self::PREFIX)), substr(self::card($url), strlen(self::PREFIX))]);
        }
    }

    private function encode(GdImage $image, int $edge, string $extension): string
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, $edge / max($width, $height));
        [$w, $h] = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];

        $copy = imagecreatetruecolor($w, $h);
        if ($extension === 'png') {
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 255, 255, 255, 127));
        } else {
            imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        }
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        $extension === 'png' ? imagepng($copy, null, 8) : imagejpeg($copy, null, 84);

        return (string) ob_get_clean();
    }

    /** Phones save photos sideways with a note of which way is up. */
    private function upright(GdImage $image, string $path): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, $orientation === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        }
        $turn = match ($orientation) {
            3 => 180,
            6, 7 => 270,
            5, 8 => 90,
            default => 0,
        };

        return $turn === 0 ? $image : imagerotate($image, $turn, 0);
    }

    /** A 40-megapixel photo needs about 320 MB while it is turned and resized. */
    private function raiseMemoryLimit(): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
    }
}
