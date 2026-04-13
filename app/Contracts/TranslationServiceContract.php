<?php

namespace App\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

interface TranslationServiceContract
{
    public function storeOrUpdate(array $data): Translation;

    public function update(Translation $translation, array $data): Translation;

    public function delete(Translation $translation): bool;

    public function search(array $filters): LengthAwarePaginator;

    /**
     * @return array{etag: string, last_modified: Carbon|null}
     */
    public function exportFingerprint(): array;

    public function streamPlainExport(callable $write): void;

    public function streamMetadataExport(callable $write): void;
}
