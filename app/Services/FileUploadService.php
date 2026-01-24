<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * Upload a payment receipt file
     */
    public function uploadPaymentReceipt(UploadedFile $file, int $feeRecordId): string
    {
        // Generate a unique filename
        $extension = $file->getClientOriginalExtension();
        $filename = 'receipt_' . $feeRecordId . '_' . time() . '_' . Str::random(8) . '.' . $extension;
        
        // Store the file in the receipts directory
        $path = $file->storeAs('receipts', $filename, 'public');
        
        return $path;
    }

    /**
     * Upload a study material file
     */
    public function uploadStudyMaterial(UploadedFile $file, int $batchId, string $type = 'document'): string
    {
        // Generate a unique filename
        $extension = $file->getClientOriginalExtension();
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $sanitizedName = Str::slug($originalName);
        $filename = $type . '_' . $batchId . '_' . $sanitizedName . '_' . time() . '.' . $extension;
        
        // Store the file in the study materials directory
        $path = $file->storeAs('study-materials', $filename, 'public');
        
        return $path;
    }

    /**
     * Delete a file from storage
     */
    public function deleteFile(string $path): bool
    {
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }
        
        return false;
    }

    /**
     * Get file information
     */
    public function getFileInfo(string $path): array
    {
        if (!Storage::disk('public')->exists($path)) {
            return [
                'exists' => false,
                'size' => 0,
                'mime_type' => null,
                'extension' => null,
            ];
        }

        $fullPath = Storage::disk('public')->path($path);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        
        return [
            'exists' => true,
            'size' => Storage::disk('public')->size($path),
            'mime_type' => mime_content_type($fullPath),
            'extension' => strtolower($extension),
            'is_image' => in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']),
            'is_pdf' => strtolower($extension) === 'pdf',
            'url' => Storage::disk('public')->url($path),
        ];
    }

    /**
     * Validate file upload
     */
    public function validateReceiptFile(UploadedFile $file): array
    {
        $errors = [];
        
        // Check file size (max 5MB)
        if ($file->getSize() > 5 * 1024 * 1024) {
            $errors[] = 'File size must be less than 5MB';
        }
        
        // Check file type
        $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($file->getMimeType(), $allowedMimes)) {
            $errors[] = 'File must be a PDF, JPG, or PNG';
        }
        
        // Check file extension
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $allowedExtensions)) {
            $errors[] = 'File extension must be PDF, JPG, or PNG';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Generate secure download URL with expiration
     */
    public function generateSecureDownloadUrl(string $path, int $expirationMinutes = 60): string
    {
        // For now, return the public URL
        // In production, you might want to implement signed URLs or token-based access
        return Storage::disk('public')->url($path);
    }

    /**
     * Clean up old receipt files (for maintenance)
     */
    public function cleanupOldReceipts(int $daysOld = 365): int
    {
        $cutoffDate = now()->subDays($daysOld);
        $receiptFiles = Storage::disk('public')->files('receipts');
        $deletedCount = 0;
        
        foreach ($receiptFiles as $file) {
            $lastModified = Storage::disk('public')->lastModified($file);
            if ($lastModified < $cutoffDate->timestamp) {
                if (Storage::disk('public')->delete($file)) {
                    $deletedCount++;
                }
            }
        }
        
        return $deletedCount;
    }

    /**
     * Get storage statistics
     */
    public function getStorageStats(): array
    {
        $receiptFiles = Storage::disk('public')->files('receipts');
        $totalSize = 0;
        $fileCount = count($receiptFiles);
        
        foreach ($receiptFiles as $file) {
            $totalSize += Storage::disk('public')->size($file);
        }
        
        return [
            'receipt_files_count' => $fileCount,
            'total_size_bytes' => $totalSize,
            'total_size_mb' => round($totalSize / (1024 * 1024), 2),
            'average_file_size_kb' => $fileCount > 0 ? round(($totalSize / $fileCount) / 1024, 2) : 0,
        ];
    }
}