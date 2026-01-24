<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyMaterial extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'teacher_id',
        'title',
        'description',
        'chapter',
        'type',
        'file_path',
        'external_link',
        'file_size',
        'version',
        'original_filename',
        'status',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    // Relationships
    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // Helper methods
    public function getFileUrl()
    {
        if ($this->type === 'link') {
            return $this->external_link;
        }
        
        return $this->file_path ? asset('storage/' . $this->file_path) : null;
    }

    public function getFileSizeFormatted()
    {
        if (!$this->file_size) return 'Unknown';
        
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Generate versioned filename with date
     */
    public function generateVersionedFilename($originalFilename, $batchId)
    {
        $extension = pathinfo($originalFilename, PATHINFO_EXTENSION);
        $basename = pathinfo($originalFilename, PATHINFO_FILENAME);
        $date = now()->format('Y-m-d_H-i-s');
        
        return "batch_{$batchId}/{$basename}_{$date}.{$extension}";
    }

    /**
     * Get all versions of this material (same title and batch)
     */
    public function getVersions()
    {
        return static::where('batch_id', $this->batch_id)
            ->where('title', $this->title)
            ->where('id', '!=', $this->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if this is the latest version
     */
    public function isLatestVersion()
    {
        $latest = static::where('batch_id', $this->batch_id)
            ->where('title', $this->title)
            ->orderBy('created_at', 'desc')
            ->first();
            
        return $latest && $latest->id === $this->id;
    }
}