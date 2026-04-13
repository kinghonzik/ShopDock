<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StorefrontDocumentController extends Controller
{
    public function index(): JsonResponse
    {
        $documents = DB::table('legacy_documents')
            ->select(['key', 'title', 'content_html', 'updated_at'])
            ->orderBy('id')
            ->get()
            ->map(fn (object $document): array => [
                'handle' => $document->key,
                'title' => $document->title,
                'content_html' => $document->content_html,
                'updated_at' => $document->updated_at,
            ])
            ->values()
            ->all();

        return response()->json([
            'data' => $documents,
        ]);
    }

    public function show(string $key): JsonResponse
    {
        $document = DB::table('legacy_documents')
            ->select(['key', 'title', 'content_html', 'updated_at'])
            ->where('key', $key)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'handle' => $document->key,
                'title' => $document->title,
                'content_html' => $document->content_html,
                'updated_at' => $document->updated_at,
            ],
        ]);
    }
}
