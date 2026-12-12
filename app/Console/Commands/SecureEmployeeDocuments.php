<?php

namespace App\Console\Commands;

use App\Models\EmployeeDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SecureEmployeeDocuments extends Command
{
    protected $signature = 'employees:secure-documents {--dry-run : Show what would move without changing anything}';

    protected $description = 'Move employee documents out of public/uploads (web-readable) into private storage';

    public function handle(): int
    {
        $moved = 0;

        EmployeeDocument::where('file_path', 'like', 'uploads/%')->each(function (EmployeeDocument $doc) use (&$moved) {
            $source = public_path($doc->file_path);

            if (! is_file($source)) {
                $this->warn("Missing file for document #{$doc->id}: {$doc->file_path}");

                return;
            }

            $target = EmployeeDocument::FOLDER . '/' . basename($source);
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '') . "#{$doc->id}: {$doc->file_path} -> {$target}");

            if ($this->option('dry-run')) {
                return;
            }

            Storage::disk(EmployeeDocument::DISK)->put($target, File::get($source));
            $doc->update(['file_path' => $target]);
            File::delete($source);
            $moved++;
        });

        $this->info("Moved {$moved} document(s) to private storage.");
        $this->comment('Reminder: copies of these files remain in git history. Remove them with git filter-repo if they contain sensitive data.');

        return self::SUCCESS;
    }
}
