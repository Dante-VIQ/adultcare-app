<?php

namespace App\Models;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class EmployeeDocument extends Model
{
    /** Private (non-web-accessible) disk and folder for HR documents. */
    public const DISK = 'local';
    public const FOLDER = 'employee_documents';

    protected $fillable = ['employee_id', 'file_path', 'original_name', 'file_size'];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Documents uploaded before this change live under public/uploads and are web-readable.
     * Run `php artisan employees:secure-documents` to move them to private storage.
     */
    public function isLegacyPublic(): bool
    {
        return str_starts_with((string) $this->file_path, 'uploads/');
    }

    public function absolutePath(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        $path = $this->isLegacyPublic()
            ? public_path($this->file_path)
            : Storage::disk(self::DISK)->path($this->file_path);

        return is_file($path) ? $path : null;
    }

    public function deleteStoredFile(): void
    {
        if (! $this->file_path) {
            return;
        }

        if ($this->isLegacyPublic()) {
            $path = public_path($this->file_path);
            if (is_file($path)) {
                @unlink($path);
            }

            return;
        }

        Storage::disk(self::DISK)->delete($this->file_path);
    }
}
