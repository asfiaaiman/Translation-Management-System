<?php

namespace App\Http\Controllers\API\V1;

use App\Contracts\TranslationServiceContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\V1\Translation\SearchTranslationRequest;
use App\Http\Requests\API\V1\Translation\StoreTranslationRequest;
use App\Http\Requests\API\V1\Translation\UpdateTranslationRequest;
use App\Http\Resources\V1\Translation\TranslationResource;
use App\Models\Translation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TranslationController extends Controller
{
    public function __construct(private TranslationServiceContract $service)
    {
    }

    public function store(StoreTranslationRequest $request): JsonResponse
    {
        try {
            $translation = $this->service->storeOrUpdate($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Translation created/updated successfully.',
                'data' => new TranslationResource($translation),
            ], Response::HTTP_CREATED);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    public function show(Translation $translation): JsonResponse
    {
        $translation->load('tags:id,slug');

        return response()->json([
            'success' => true,
            'data' => new TranslationResource($translation),
        ]);
    }

    public function update(Translation $translation, UpdateTranslationRequest $request): JsonResponse
    {
        $updated = $this->service->update($translation, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Translation updated successfully.',
            'data' => new TranslationResource($updated),
        ]);
    }

    public function destroy(Translation $translation): JsonResponse
    {
        $this->service->delete($translation);

        return response()->json([
            'success' => true,
            'message' => 'Translation deleted successfully.',
        ]);
    }

    public function search(SearchTranslationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $results = $this->service->search($validated);

        return response()->json([
            'success' => true,
            'data' => TranslationResource::collection($results->items()),
            'pagination' => [
                'total' => $results->total(),
                'per_page' => $results->perPage(),
                'current_page' => $results->currentPage(),
                'last_page' => $results->lastPage(),
                'from' => $results->firstItem(),
                'to' => $results->lastItem(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $fp = $this->service->exportFingerprint();

        if ($fp['etag'] === $request->headers->get('If-None-Match')) {
            $notModified = response('', Response::HTTP_NOT_MODIFIED)
                ->header('ETag', $fp['etag'])
                ->header('Cache-Control', 'public, max-age=0, must-revalidate')
                ->header('CDN-Cache-Control', 'public, max-age=60')
                ->header('Vary', 'Accept-Encoding');
            if ($fp['last_modified'] !== null) {
                $notModified->setLastModified($fp['last_modified']);
            }

            return $notModified;
        }

        return response()->stream(function (): void {
            $this->service->streamPlainExport(function (string $chunk): void {
                echo $chunk;
            });
        }, Response::HTTP_OK, $this->exportStreamHeaders($fp, 'application/json'));
    }

    public function exportWithMetadata(Request $request): StreamedResponse|JsonResponse
    {
        $fp = $this->service->exportFingerprint();

        if ($fp['etag'] === $request->headers->get('If-None-Match')) {
            $notModified = response('', Response::HTTP_NOT_MODIFIED)
                ->header('ETag', $fp['etag'])
                ->header('Cache-Control', 'public, max-age=0, must-revalidate')
                ->header('CDN-Cache-Control', 'public, max-age=60')
                ->header('Vary', 'Accept-Encoding');
            if ($fp['last_modified'] !== null) {
                $notModified->setLastModified($fp['last_modified']);
            }

            return $notModified;
        }

        return response()->stream(function (): void {
            $this->service->streamMetadataExport(function (string $chunk): void {
                echo $chunk;
            });
        }, Response::HTTP_OK, $this->exportStreamHeaders($fp, 'application/json'));
    }

    public function locales(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'supported_locales' => Translation::supportedLocales(),
            'default_locale' => config('supported_locales.default_locale', 'en'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function exportStreamHeaders(array $fp, string $contentType): array
    {
        $headers = [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'CDN-Cache-Control' => 'public, max-age=60',
            'Pragma' => 'no-cache',
            'Vary' => 'Accept-Encoding',
            'ETag' => $fp['etag'],
        ];

        if ($fp['last_modified'] !== null) {
            $headers['Last-Modified'] = $fp['last_modified']->copy()->setTimezone('GMT')->format('D, d M Y H:i:s').' GMT';
        }

        return $headers;
    }
}
