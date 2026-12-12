<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Serves HR documents only to signed-in, verified staff (route is inside the role-protected group).
 */
class EmployeeDocumentController extends Controller
{
    public function show(EmployeeDocument $document)
    {
        abort_unless(Gate::allows('access-admin'), 403);

        $path = $document->absolutePath();
        abort_if($path === null, 404);

        Log::info('Employee document viewed', ['by' => auth()->id(), 'document' => $document->id]);

        $name = $document->original_name ?: basename($path);
        $inline = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png'], true);

        return response()->file($path, [
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . addslashes(basename($name)) . '"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
