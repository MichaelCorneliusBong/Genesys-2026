<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AppRelease extends Model
{
    protected $fillable = [
        'name',
        'version',
        'platform',
        'file_path',
        'external_url',
        'file_size',
        'sha256',
        'notes',
        'requirements',
        'is_active',
        'is_latest',
        'released_at',
        'download_count',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'download_count' => 'integer',
        'is_active' => 'boolean',
        'is_latest' => 'boolean',
        'released_at' => 'date',
    ];

    /**
     * Every platform keeps one "latest" release.
     */
    protected static function booted(): void
    {
        static::saving(function (self $release) {

            if ($release->is_latest) {

                static::query()
                    ->where('platform', $release->platform)
                    ->whereKeyNot($release->getKey())
                    ->update(['is_latest' => false]);
            }

            if (
                $release->isDirty('file_path')
                && $release->file_path
                && Storage::disk('public')->exists($release->file_path)
            ) {

                $disk = Storage::disk('public');

                $release->file_size = $disk->size($release->file_path);

                $release->sha256 = hash_file(
                    'sha256',
                    $disk->path($release->file_path)
                );
            }
        });

        static::saved(function (self $release) {

            if (! $release->file_size && $release->hasFile()) {

                $disk = Storage::disk('public');

                $release->updateQuietly([
                    'file_size' => $disk->size($release->file_path),
                    'sha256' => hash_file(
                        'sha256',
                        $disk->path($release->file_path)
                    ),
                ]);
            }
        });

        static::deleting(function (self $release) {

            if (
                $release->file_path
                && Storage::disk('public')->exists($release->file_path)
            ) {

                Storage::disk('public')->delete($release->file_path);
            }
        });
    }

    public function hasFile(): bool
    {
        return $this->file_path
            && Storage::disk('public')->exists($this->file_path);
    }

    /**
     * An external link (for example a GitHub Release asset) wins over
     * an uploaded file. This keeps big APKs off the site server.
     */
    public function getDownloadUrlAttribute(): ?string
    {
        if (filled($this->external_url)) {
            return $this->external_url;
        }

        if (! $this->file_path) {
            return null;
        }

        return Storage::disk('public')->url($this->file_path);
    }

    public function usesExternalLink(): bool
    {
        return filled($this->external_url);
    }

    public function getFileNameAttribute(): ?string
    {
        return $this->file_path
            ? basename($this->file_path)
            : null;
    }

    public function getSizeForHumansAttribute(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes <= 0) {
            return 'Unknown size';
        }

        $units = ['B', 'KB', 'MB', 'GB'];

        $power = min(
            (int) floor(log($bytes, 1024)),
            count($units) - 1
        );

        $value = $bytes / (1024 ** $power);

        return round($value, $power === 0 ? 0 : 1)
            . ' ' . $units[$power];
    }

    public function getPlatformLabelAttribute(): string
    {
        return match ($this->platform) {
            'windows' => 'Windows',
            'macos' => 'macOS',
            'linux' => 'Linux',
            'android' => 'Android',
            'ios' => 'iOS',
            'web' => 'Web',
            default => ucfirst($this->platform),
        };
    }
}
