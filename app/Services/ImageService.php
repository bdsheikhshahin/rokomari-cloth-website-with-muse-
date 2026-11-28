<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * ImageService — product image uploads.
 *
 * Stores under storage/app/public/products (the `public` disk), converts to
 * WebP via GD when available (max width 1200, thumb 400px), and otherwise
 * keeps the original file. Must not crash if GD is missing — it degrades
 * gracefully to storing the original.
 */
class ImageService
{
    public const MAX_WIDTH = 1200;
    public const THUMB_WIDTH = 400;

    /**
     * Store an uploaded image for a product.
     *
     * @param  UploadedFile|string  $file  UploadedFile, or a path to a file on disk.
     * @param  mixed  $product  Product model / row / array / id (used for the filename prefix).
     * @return array{ok: bool, path: string|null, thumb_path: string|null, hash: string|null, duplicate: bool, error?: string}
     */
    public function storeUploaded($file, $product): array
    {
        try {
            $sourcePath = $this->sourcePath($file);
            if ($sourcePath === null || ! is_file($sourcePath)) {
                return ['ok' => false, 'path' => null, 'thumb_path' => null, 'hash' => null, 'duplicate' => false, 'error' => 'No file to store.'];
            }

            $hash = $this->hashFile($sourcePath);
            $duplicatePath = $hash !== null ? $this->findDuplicate($hash) : null;

            $prefix = $this->filenamePrefix($product);
            $baseName = $prefix.'-'.Str::random(8);

            $disk = Storage::disk('public');
            $path = null;
            $thumbPath = null;

            if ($this->gdAvailable()) {
                $converted = $this->convertToWebp($sourcePath, $baseName);
                if ($converted !== null) {
                    [$path, $thumbPath] = $converted;
                }
            }

            if ($path === null) {
                // GD missing, unsupported format, or conversion failed:
                // keep the original file as-is.
                $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg');
                $path = 'products/'.$baseName.'.'.$extension;
                $disk->put($path, file_get_contents($sourcePath));
            }

            return [
                'ok' => true,
                'path' => $path,
                'thumb_path' => $thumbPath,
                'hash' => $hash,
                'duplicate' => $duplicatePath !== null,
                'duplicate_of' => $duplicatePath,
            ];
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'path' => null, 'thumb_path' => null, 'hash' => null, 'duplicate' => false, 'error' => $e->getMessage()];
        }
    }

    /** sha256 of a file. Accepts an absolute path or a `public`-disk relative path. */
    public function hashFile(string $path): ?string
    {
        $absolute = $this->resolveAbsolute($path);
        if ($absolute === null || ! is_file($absolute)) {
            return null;
        }
        $hash = hash_file('sha256', $absolute);

        return $hash === false ? null : $hash;
    }

    /**
     * Find an already-stored product image with the same sha256 hash.
     * Returns the stored relative path, or null. (There is no hash column in
     * the spec, so this scans the products directory — fine at this scale.)
     */
    public function findDuplicate(string $hash): ?string
    {
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists('products')) {
                return null;
            }
            foreach ($disk->files('products') as $file) {
                if (str_ends_with($file, '.webp') || preg_match('/\.(jpe?g|png)$/i', $file)) {
                    $absolute = $disk->path($file);
                    if (is_file($absolute) && hash_file('sha256', $absolute) === $hash) {
                        return $file;
                    }
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Copy an order item's image to a small snapshot copy so the order keeps
     * its picture even if the product image is later replaced/deleted.
     * Returns the snapshot relative path, the original path if copying is
     * impossible, or null when there is no image at all.
     */
    public function snapshotForOrder($orderItem): ?string
    {
        $source = null;
        if (is_array($orderItem)) {
            $source = $orderItem['snapshot_image_path'] ?? $orderItem['image_path'] ?? null;
        } elseif (is_object($orderItem)) {
            $source = $orderItem->snapshot_image_path ?? $orderItem->image_path ?? null;
        }
        if (! $source) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($source)) {
                return $source; // Keep the reference; nothing to copy.
            }
            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION) ?: 'jpg');
            $target = 'order_snapshots/'.Str::random(12).'.'.$extension;
            $disk->copy($source, $target);

            return $target;
        } catch (\Throwable) {
            return $source;
        }
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    protected function gdAvailable(): bool
    {
        return function_exists('imagecreatefromstring')
            && function_exists('imagewebp')
            && function_exists('imagescale');
    }

    /**
     * Convert to WebP (max width 1200) + a 400px thumb.
     * Returns [path, thumbPath] on success, null on any failure.
     */
    protected function convertToWebp(string $sourcePath, string $baseName): ?array
    {
        $contents = @file_get_contents($sourcePath);
        if ($contents === false) {
            return null;
        }
        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            $main = $this->resizeAndSaveWebp($image, self::MAX_WIDTH, $disk, 'products/'.$baseName.'.webp');
            $thumb = $this->resizeAndSaveWebp($image, self::THUMB_WIDTH, $disk, 'products/'.$baseName.'-thumb.webp');

            return $main !== null ? [$main, $thumb] : null;
        } catch (\Throwable) {
            return null;
        } finally {
            imagedestroy($image);
        }
    }

    protected function resizeAndSaveWebp($image, int $maxWidth, $disk, string $target): ?string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $toSave = $image;
        $resized = null;
        if ($width > $maxWidth) {
            $resized = imagescale($image, $maxWidth, (int) round($height * $maxWidth / $width));
            if ($resized !== false) {
                $toSave = $resized;
            }
        }

        $tmp = tempnam(sys_get_temp_dir(), 'webp');
        $ok = $tmp !== false && imagewebp($toSave, $tmp, 82);
        if ($resized !== null && $resized !== false) {
            imagedestroy($resized);
        }
        if (! $ok || $tmp === false) {
            return null;
        }
        $disk->put($target, file_get_contents($tmp));
        @unlink($tmp);

        return $target;
    }

    protected function sourcePath($file): ?string
    {
        if ($file instanceof UploadedFile) {
            return $file->getPathname() ?: null;
        }
        if (is_string($file)) {
            return $this->resolveAbsolute($file) ?? $file;
        }

        return null;
    }

    protected function resolveAbsolute(string $path): ?string
    {
        if (is_file($path)) {
            return $path;
        }
        try {
            $diskPath = Storage::disk('public')->path($path);
            if (is_file($diskPath)) {
                return $diskPath;
            }
        } catch (\Throwable) {
            // Fall through.
        }

        return null;
    }

    protected function filenamePrefix($product): string
    {
        $code = null;
        if (is_array($product)) {
            $code = $product['code'] ?? $product['id'] ?? null;
        } elseif (is_object($product)) {
            $code = $product->code ?? $product->id ?? null;
        } elseif (is_int($product) || is_string($product)) {
            $code = $product;
        }

        $slug = Str::slug((string) ($code ?? 'product'), '-');

        return $slug !== '' ? $slug : 'product';
    }
}
