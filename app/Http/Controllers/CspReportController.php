<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Receives Content-Security-Policy violation reports so blocked resources can be spotted
 * (and allow-listed) without breaking pages silently.
 */
class CspReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $payload = Str::limit((string) $request->getContent(), 2000, '...');

        Log::channel(config('logging.default'))->warning('CSP violation report', [
            'report' => $payload,
            'ua' => Str::limit((string) $request->userAgent(), 150),
        ]);

        return response()->noContent();
    }
}
