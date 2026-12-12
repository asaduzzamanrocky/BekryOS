<?php

namespace App\Actions\Settings;

use App\Models\Tenant;
use App\Rules\SafeSvg;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreLogo
{
    private const FAVICON_SIZE = 64;

    /** Saves the logo under the bakery's own folder and derives a favicon from it. */
    public function handle(Tenant $tenant, UploadedFile $file): void
    {
        $settings = $tenant->settings;
        $old = [$settings->logo_path, $settings->favicon_path];
        $folder = "tenants/{$tenant->getKey()}";
        $name = Str::random(20);
        $isSvg = SafeSvg::isSvg($file);

        // The extension comes from the file's content, never from its name.
        $extension = $isSvg ? 'svg' : match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $logoPath = "{$folder}/logo-{$name}.{$extension}";
        Storage::disk('public')->put($logoPath, (string) $file->get());

        $favicon = $isSvg ? null : $this->favicon((string) $file->get());
        $faviconPath = $favicon === null ? $logoPath : "{$folder}/favicon-{$name}.png";

        if ($favicon !== null) {
            Storage::disk('public')->put($faviconPath, $favicon);
        }

        $settings->fill(['logo_path' => $logoPath, 'favicon_path' => $faviconPath])->save();
        $this->deleteFiles($old);
    }

    public function remove(Tenant $tenant): void
    {
        $settings = $tenant->settings;
        $old = [$settings->logo_path, $settings->favicon_path];
        $settings->fill(['logo_path' => null, 'favicon_path' => null])->save();
        $this->deleteFiles($old);
    }

    /** A square PNG with the whole logo centred on a transparent background. */
    private function favicon(string $contents): ?string
    {
        $source = @imagecreatefromstring($contents);

        if (! $source instanceof GdImage) {
            return null;
        }

        $size = self::FAVICON_SIZE;
        $scale = min($size / imagesx($source), $size / imagesy($source));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $canvas = imagecreatetruecolor($size, $size);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled(
            $canvas, $source,
            intdiv($size - $width, 2), intdiv($size - $height, 2), 0, 0,
            $width, $height, imagesx($source), imagesy($source),
        );

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    private function deleteFiles(array $paths): void
    {
        Storage::disk('public')->delete(array_values(array_unique(array_filter($paths))));
    }
}
