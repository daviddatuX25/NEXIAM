<?php

declare(strict_types=1);

namespace App\DocumentTemplate\Services;

use App\Authorization\CapabilityAuthorizer;
use App\DocumentTemplate\DocumentSurfaceRegistry;
use App\Foundation\Actions\RecordAuditEvent;
use App\Models\Reports\ReportTemplateImageAsset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReportTemplateImageAssetService
{
    private const MAX_BYTES = 2097152;

    private const MAX_PIXELS = 20000000;

    /** @return array{asset_id:string,sha256:string,src:string,width:int,height:int,label:string} */
    public function store(
        User $actor,
        string $surface,
        UploadedFile $image,
        CapabilityAuthorizer $authorizer,
        ?RecordAuditEvent $audit = null,
    ): array {
        return DB::transaction(function () use ($actor, $surface, $image, $authorizer, $audit): array {
            [$institutionId, $office] = $this->scope($actor, $surface, $authorizer);
            abort_unless($image->isValid() && $image->getSize() <= self::MAX_BYTES, 422, 'Invalid or oversized image.');
            $bytes = file_get_contents($image->getRealPath());
            abort_unless(is_string($bytes), 422, 'Image bytes are unavailable.');
            [$mime, $width, $height] = $this->inspect($bytes);
            $sha256 = hash('sha256', $bytes);
            $extension = $mime === 'image/png' ? 'png' : 'jpg';
            $path = "report-template-images/{$institutionId}/{$office}/{$sha256}.{$extension}";
            $disk = Storage::disk('local');
            if (! $disk->exists($path)) {
                abort_unless($disk->put($path, $bytes, ['visibility' => 'private']), 500, 'Unable to store the private image.');
            }

            $asset = ReportTemplateImageAsset::query()->firstOrCreate(
                ['institution_id' => $institutionId, 'office' => $office, 'sha256' => $sha256],
                [
                    'storage_path' => $path,
                    'mime_type' => $mime,
                    'file_size_bytes' => strlen($bytes),
                    'width' => $width,
                    'height' => $height,
                    'created_by_user_id' => $actor->getAuthIdentifier(),
                ],
            );
            $verifiedBytes = $this->verifiedBytes($asset);
            $projected = $this->project($asset, $verifiedBytes);
            $audit?->handle('report_template.image_uploaded', [
                'asset_id' => $projected['asset_id'],
                'surface_key' => $surface,
                'sha256' => $projected['sha256'],
            ], (string) $actor->getAuthIdentifier());

            return $projected;
        });
    }

    /**
     * Replaces every referenced image src with bytes re-read and checked in private storage.
     *
     * @param  array<string, mixed>|null  $document
     * @return array<string, mixed>|null
     */
    public function materialize(
        User $actor,
        string $surface,
        ?array $document,
        CapabilityAuthorizer $authorizer,
        ?int $templateInstitutionId = null,
        ?string $templateOffice = null,
        bool $forView = false,
    ): ?array {
        if ($document === null) {
            return null;
        }

        $components = $document['components'] ?? [];
        $hasImageComponents = is_array($components) && collect($components)->contains(
            static fn (mixed $component): bool => is_array($component)
                && (($component['type'] ?? null) === 'image' || is_array($component['props'] ?? null) && array_key_exists('asset_id', $component['props'])),
        );
        if (($document['branding_layout_version'] ?? null) !== 1 && ! $hasImageComponents) {
            return $document;
        }

        [$institutionId, $office] = $this->scope($actor, $surface, $authorizer, $forView);
        abort_if($templateInstitutionId !== null && $templateInstitutionId !== $institutionId, 404);
        abort_if($templateOffice !== null && $templateOffice !== $office, 404);
        if (! is_array($components)) {
            throw ValidationException::withMessages(['builder_json' => 'The image document components are invalid.']);
        }

        $assetIds = array_values(array_unique(array_filter(array_map(
            static fn (mixed $component): mixed => is_array($component)
                ? (is_array($component['props'] ?? null) ? ($component['props']['asset_id'] ?? null) : null)
                : null,
            $components,
        ), static fn (mixed $assetId): bool => is_string($assetId) && Str::isUuid($assetId))));
        $assets = ReportTemplateImageAsset::query()
            ->where('institution_id', $institutionId)
            ->where('office', $office)
            ->whereIn('id', $assetIds)
            ->get()
            ->keyBy('id');
        $verifiedBytesByAsset = [];

        foreach ($components as $index => $component) {
            if (! is_array($component)) {
                continue;
            }
            $props = is_array($component['props'] ?? null) ? $component['props'] : [];
            if (($component['type'] ?? null) !== 'image' && ! array_key_exists('asset_id', $props)) {
                continue;
            }
            $assetId = $props['asset_id'] ?? null;
            if (! is_string($assetId) || ! Str::isUuid($assetId)) {
                throw ValidationException::withMessages([
                    "builder_json.components.{$index}.props.asset_id" => 'Choose a verified private report image before using this image component.',
                ]);
            }

            $asset = $assets->get($assetId);
            abort_unless($asset !== null, 422, 'The selected image is unavailable in this institution and office.');
            $expectedSha256 = $props['sha256'] ?? null;
            abort_unless($expectedSha256 === null
                || (is_string($expectedSha256) && hash_equals($asset->sha256, $expectedSha256)),
                422,
                'The selected image hash no longer matches its pinned source.');
            $verifiedBytesByAsset[$assetId] ??= $this->verifiedBytes($asset);
            $props['asset_id'] = $asset->getKey();
            $props['sha256'] = $asset->sha256;
            $props['intrinsic_width'] = (int) $asset->width;
            $props['intrinsic_height'] = (int) $asset->height;
            $props['src'] = $this->dataUri($asset->mime_type, $verifiedBytesByAsset[$assetId]);
            $component['props'] = $props;
            $components[$index] = $component;
        }

        $document['components'] = array_values($components);

        return $document;
    }

    /** @param array<string, mixed>|null $document */
    public function validateDocument(
        User $actor,
        string $surface,
        ?array $document,
        CapabilityAuthorizer $authorizer,
    ): void {
        $this->materialize($actor, $surface, $document, $authorizer);
    }

    /**
     * Returns metadata only for assets referenced by this document, after current scope and file verification.
     *
     * @param  array<string, mixed>|null  $document
     * @return list<array{asset_id:string,sha256:string,src:string,width:int,height:int,label:string}>
     */
    public function referencedAssets(
        User $actor,
        string $surface,
        ?array $document,
        CapabilityAuthorizer $authorizer,
        ?int $templateInstitutionId = null,
        ?string $templateOffice = null,
    ): array {
        $materialized = $this->materialize($actor, $surface, $document, $authorizer, $templateInstitutionId, $templateOffice);
        if ($materialized === null) {
            return [];
        }
        [$institutionId, $office] = $this->scope($actor, $surface, $authorizer, true);
        $components = is_array($materialized['components'] ?? null) ? $materialized['components'] : [];
        $assetIds = array_values(array_unique(array_filter(array_map(
            static fn (mixed $component): mixed => is_array($component) && ($component['type'] ?? null) === 'image'
                ? (is_array($component['props'] ?? null) ? ($component['props']['asset_id'] ?? null) : null)
                : null,
            $components,
        ), static fn (mixed $assetId): bool => is_string($assetId) && Str::isUuid($assetId))));
        $assetsById = ReportTemplateImageAsset::query()
            ->where('institution_id', $institutionId)
            ->where('office', $office)
            ->whereIn('id', $assetIds)
            ->get()
            ->keyBy('id');
        $assets = [];
        foreach ($components as $component) {
            if (! is_array($component) || ($component['type'] ?? null) !== 'image') {
                continue;
            }
            $props = is_array($component['props'] ?? null) ? $component['props'] : [];
            $assetId = $props['asset_id'] ?? null;
            if (! is_string($assetId) || ! is_string($props['src'] ?? null)) {
                continue;
            }
            $asset = $assetsById->get($assetId);
            if ($asset === null) {
                continue;
            }
            $assets[$assetId] = [
                'asset_id' => (string) $asset->getKey(),
                'sha256' => $asset->sha256,
                'src' => $props['src'],
                'width' => (int) $asset->width,
                'height' => (int) $asset->height,
                'label' => $asset->mime_type === 'image/png' ? 'PNG image' : 'JPEG image',
            ];
        }

        return array_values($assets);
    }

    /** @return array{int,string} */
    private function scope(User $actor, string $surface, CapabilityAuthorizer $authorizer, bool $forView = false): array
    {
        $freshActor = User::query()->find($actor->getKey());
        abort_unless($freshActor !== null && DocumentSurfaceRegistry::has($surface), 403);
        $authorized = $forView
            ? DocumentSurfaceRegistry::canViewSurface($authorizer, $freshActor, $surface)
            : DocumentSurfaceRegistry::canAuthorSurface($authorizer, $freshActor, $surface);
        abort_unless($authorized, 403);
        $scope = $freshActor->actorScope();
        $definition = DocumentSurfaceRegistry::definition($surface);
        $institutionId = $scope->institutionId;
        $office = $surface === 'custom_document' ? $scope->office : ($definition['office'] ?? null);
        abort_unless(is_int($institutionId) && $institutionId > 0 && is_string($office) && $office !== '', 403);
        abort_unless($forView || $scope->office === $office, 403);

        return [$institutionId, $office];
    }

    /** @return array{string,int,int} */
    private function inspect(string $bytes): array
    {
        $image = strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;
        $mime = is_array($image) ? ($image['mime'] ?? null) : null;
        abort_unless(in_array($mime, ['image/png', 'image/jpeg'], true)
            && $image[0] > 0 && $image[1] > 0 && $image[0] * $image[1] <= self::MAX_PIXELS
            && (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) === $mime
            && function_exists('imagecreatefromstring'), 422,
            'Image signature, dimensions or bounds are invalid.');
        $decodedImage = @imagecreatefromstring($bytes);
        abort_unless($decodedImage instanceof \GdImage, 422, 'The image could not be fully decoded.');
        $decodedWidth = imagesx($decodedImage);
        $decodedHeight = imagesy($decodedImage);
        imagedestroy($decodedImage);
        abort_unless($decodedWidth === (int) $image[0] && $decodedHeight === (int) $image[1],
            422, 'The decoded image dimensions do not match its header.');

        return [$mime, (int) $image[0], (int) $image[1]];
    }

    private function verifiedBytes(ReportTemplateImageAsset $asset): string
    {
        $prefix = "report-template-images/{$asset->institution_id}/{$asset->office}/";
        $expectedPath = $prefix.$asset->sha256.'.'.($asset->mime_type === 'image/png' ? 'png' : 'jpg');
        $disk = Storage::disk('local');
        abort_unless(in_array($asset->mime_type, ['image/png', 'image/jpeg'], true)
            && $asset->storage_path === $expectedPath && $disk->exists($expectedPath)
            && $disk->size($expectedPath) <= self::MAX_BYTES, 422, 'The private report image is unavailable.');
        $bytes = $disk->get($expectedPath);
        abort_unless(is_string($bytes) && strlen($bytes) === (int) $asset->file_size_bytes
            && hash_equals($asset->sha256, hash('sha256', $bytes)), 422, 'The private report image checksum changed.');
        [$mime, $width, $height] = $this->inspect($bytes);
        abort_unless($mime === $asset->mime_type && $width === (int) $asset->width && $height === (int) $asset->height,
            422, 'The private report image metadata changed.');

        return $bytes;
    }

    /** @return array{asset_id:string,sha256:string,src:string,width:int,height:int,label:string} */
    private function project(ReportTemplateImageAsset $asset, string $bytes): array
    {
        return [
            'asset_id' => (string) $asset->getKey(),
            'sha256' => $asset->sha256,
            'src' => $this->dataUri($asset->mime_type, $bytes),
            'width' => (int) $asset->width,
            'height' => (int) $asset->height,
            'label' => $asset->mime_type === 'image/png' ? 'PNG image' : 'JPEG image',
        ];
    }

    private function dataUri(string $mime, string $bytes): string
    {
        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }
}
