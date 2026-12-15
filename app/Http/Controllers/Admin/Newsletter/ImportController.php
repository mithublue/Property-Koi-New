<?php

namespace App\Http\Controllers\Admin\Newsletter;

use App\Http\Controllers\Controller;
use App\Models\NewsletterList;
use App\Services\Newsletter\ContactImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ImportController extends Controller
{
    public function importBatch(Request $request, NewsletterList $list, ContactImportService $importer): JsonResponse
    {
        $validated = $request->validate([
            'consent_confirmed' => ['required', 'boolean'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
        ]);

        try {
            $report = $importer->importBatch(
                $list,
                $validated['rows'],
                (bool) $validated['consent_confirmed']
            );

            return response()->json([
                'success' => true,
                'report' => $report,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
