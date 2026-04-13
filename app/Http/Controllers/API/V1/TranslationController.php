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
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TranslationController extends Controller
{
    public function __construct(private TranslationServiceContract $service) {}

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

    public function export(Request $request): StreamedResponse|JsonResponse|Response
    {
        $fp = $this->service->exportFingerprint();

        if ($fp['etag'] === $request->headers->get('If-None-Match')) {
            return $this->exportNotModifiedResponse($fp);
        }

        return response()->stream(function (): void {
            $this->service->streamPlainExport(function (string $chunk): void {
                echo $chunk;
            });
        }, Response::HTTP_OK, $this->exportStreamHeaders($fp, 'application/json'));
    }

    public function exportWithMetadata(Request $request): StreamedResponse|JsonResponse|Response
    {
        $fp = $this->service->exportFingerprint();

        if ($fp['etag'] === $request->headers->get('If-None-Match')) {
            return $this->exportNotModifiedResponse($fp);
        }

        return response()->stream(function (): void {
            $this->service->streamMetadataExport(function (string $chunk): void {
                echo $chunk;
            });
        }, Response::HTTP_OK, $this->exportStreamHeaders($fp, 'application/json'));
    }

    public function locales(Request $request): JsonResponse|Response
    {
        $locales = Translation::supportedLocales();
        $default = config('supported_locales.default_locale', 'en');
        $etag = 'W/"'.hash('sha256', implode('|', $locales).'|'.$default).'"';

        if ($etag === $request->headers->get('If-None-Match')) {
            $response = response('', Response::HTTP_NOT_MODIFIED);

            return $this->applyCdnCacheHeaders($response, $etag, 300);
        }

        $response = response()->json([
            'success' => true,
            'supported_locales' => $locales,
            'default_locale' => $default,
        ]);

        return $this->applyCdnCacheHeaders($response, $etag, 300);
    }

    private function exportNotModifiedResponse(array $fp): Response
    {
        $response = response('', Response::HTTP_NOT_MODIFIED);

        $this->applyCdnCacheHeaders($response, $fp['etag'], 60);

        if ($fp['last_modified'] !== null) {
            $response->setLastModified($fp['last_modified']);
        }

        return $response;
    }

    private function applyCdnCacheHeaders(SymfonyResponse $response, string $etag, int $cdnMaxAgeSeconds): SymfonyResponse
    {
        $response->headers->set('ETag', $etag);
        $response->headers->set('Cache-Control', 'public, max-age=0, must-revalidate');
        $response->headers->set('CDN-Cache-Control', 'public, max-age='.$cdnMaxAgeSeconds);
        $response->headers->set('Vary', 'Accept-Encoding');

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function exportStreamHeaders(array $fp, string $contentType): array
    {
        $headers = [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Pragma' => 'no-cache',
            ...$this->cdnCacheHeaderLines($fp['etag'], 60),
        ];

        if ($fp['last_modified'] !== null) {
            $headers['Last-Modified'] = $fp['last_modified']->copy()->setTimezone('GMT')->format('D, d M Y H:i:s').' GMT';
        }

        return $headers;
    }

    /**
     * @return array<string, string>
     */
    private function cdnCacheHeaderLines(string $etag, int $cdnMaxAgeSeconds): array
    {
        return [
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=0, must-revalidate',
            'CDN-Cache-Control' => 'public, max-age='.$cdnMaxAgeSeconds,
            'Vary' => 'Accept-Encoding',
        ];
    }
}
