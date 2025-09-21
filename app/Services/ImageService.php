<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class ImageService
{
    /**
     * Get the URL for an image stored in public disk
     */
    public static function getImageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        // If it's already a full URL, return as is
        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        // Check if file exists in public/uploads
        $publicPath = public_path('uploads/' . $path);
        if (File::exists($publicPath)) {
            return url('uploads/' . $path);
        }

        // Check if file exists in storage/app/public (fallback)
        $storagePath = storage_path('app/public/' . $path);
        if (File::exists($storagePath)) {
            return url('storage/' . $path);
        }

        return null;
    }

    /**
     * Get the URL for a profile picture
     */
    public static function getProfilePictureUrl(?string $path): string
    {
        $url = self::getImageUrl($path);
        return $url ?: asset('images/default-profile.png');
    }

    /**
     * Get the URL for a shop image
     */
    public static function getShopImageUrl(?string $path): string
    {
        $url = self::getImageUrl($path);
        return $url ?: asset('images/default-shop.png');
    }

    /**
     * Get the URL for a payment method image
     */
    public static function getPaymentMethodImageUrl(?string $path): string
    {
        $url = self::getImageUrl($path);
        return $url ?: asset('images/default-payment.png');
    }

    /**
     * Store an uploaded file in the public disk
     */
    public static function storeUploadedFile($file, string $directory): string
    {
        // Ensure directory exists
        $fullPath = public_path('uploads/' . $directory);
        if (!File::exists($fullPath)) {
            File::makeDirectory($fullPath, 0755, true);
        }

        // Store the file
        $path = $file->store($directory, 'public');
        
        // Return the relative path
        return $path;
    }

    /**
     * Delete an image file
     */
    public static function deleteImage(?string $path): bool
    {
        if (!$path) {
            return true;
        }

        $deleted = false;

        // Try to delete from public/uploads
        $publicPath = public_path('uploads/' . $path);
        if (File::exists($publicPath)) {
            $deleted = File::delete($publicPath) || $deleted;
        }

        // Try to delete from storage/app/public (fallback)
        $storagePath = storage_path('app/public/' . $path);
        if (File::exists($storagePath)) {
            $deleted = File::delete($storagePath) || $deleted;
        }

        return $deleted;
    }

    /**
     * Move images from storage to public directory (for migration)
     */
    public static function migrateImagesToPublic(): array
    {
        $migrated = [];
        $errors = [];

        $directories = ['profile-pictures', 'shop-images', 'payment-methods'];

        foreach ($directories as $dir) {
            $sourceDir = storage_path('app/public/' . $dir);
            $targetDir = public_path('uploads/' . $dir);

            if (File::exists($sourceDir)) {
                // Create target directory if it doesn't exist
                if (!File::exists($targetDir)) {
                    File::makeDirectory($targetDir, 0755, true);
                }

                // Move files
                $files = File::files($sourceDir);
                foreach ($files as $file) {
                    $filename = $file->getFilename();
                    $sourcePath = $file->getPathname();
                    $targetPath = $targetDir . '/' . $filename;

                    try {
                        File::move($sourcePath, $targetPath);
                        $migrated[] = $dir . '/' . $filename;
                    } catch (\Exception $e) {
                        $errors[] = "Failed to move {$filename}: " . $e->getMessage();
                    }
                }
            }
        }

        return [
            'migrated' => $migrated,
            'errors' => $errors
        ];
    }
}
