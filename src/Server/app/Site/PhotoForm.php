<?php

namespace App\Site;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The photo part of an edit form (partials/photo-field and partials/gallery-field). A logo or cover is
 * uploaded ({field}_file), given as an address elsewhere ({field}_url) or taken off ({field}_remove).
 * A gallery takes new files (photos[]), captions (captions[{id}]) and removals (remove_photos[]).
 */
class PhotoForm
{
    public const MAX_GALLERY = 60;

    public const MAX_AT_ONCE = 20;

    /** Form field => metadata key. */
    public const FIELDS = ['logo' => 'logoUrl', 'image' => 'imageUrl'];

    public const LOGO = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::PARTNER];

    public const COVER = [ContentType::STATE, ContentType::CITY, ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::ARTICLE,
        ContentType::BLOG, ContentType::BLOG_POST, ContentType::EVENT, ContentType::PARTNER, ContentType::PROFILE];

    public const GALLERY = [ContentType::BUSINESS, ContentType::ORGANISATION, ContentType::ARTICLE, ContentType::BLOG_POST, ContentType::EVENT];

    public function __construct(private readonly Photos $photos) {}

    /** @return string[] The single-photo fields a type has. */
    public static function fieldsOf(string $type): array
    {
        return array_keys(array_filter(['logo' => in_array($type, self::LOGO, true), 'image' => in_array($type, self::COVER, true)]));
    }

    public static function rules(string $type): array
    {
        $rules = [];
        foreach (self::fieldsOf($type) as $field) {
            $rules["{$field}_file"] = ['nullable', ...Photos::rules()];
            $rules["{$field}_url"] = ['nullable', 'url:https', 'max:500'];
            $rules["{$field}_remove"] = ['nullable', 'boolean'];
        }
        if (in_array($type, self::GALLERY, true)) {
            $rules += [
                'photos' => ['nullable', 'array', 'max:'.self::MAX_AT_ONCE],
                'photos.*' => Photos::rules(),
                'captions' => ['nullable', 'array'],
                'captions.*' => ['nullable', 'string', 'max:200'],
                'remove_photos' => ['nullable', 'array'],
                'remove_photos.*' => ['string'],
            ];
        }

        return $rules;
    }

    public static function messages(): array
    {
        $big = 'That photo is too big to upload. Try a smaller one.';

        return [
            'photos.max' => 'Add up to '.self::MAX_AT_ONCE.' photos at a time.',
            'photos.*.uploaded' => $big, 'logo_file.uploaded' => $big, 'image_file.uploaded' => $big,
            'photos.*.mimetypes' => 'Use JPG, PNG or WebP photos.', 'logo_file.mimetypes' => 'Use a JPG, PNG or WebP picture.',
            'image_file.mimetypes' => 'Use a JPG, PNG or WebP photo.',
        ];
    }

    /** The metadata with the form's photos in it. Call once everything else is valid: it keeps the uploads. */
    public function apply(Request $request, string $type, array $metadata): array
    {
        $gallery = in_array($type, self::GALLERY, true) ? $this->keptGallery($request, $metadata) : null;
        $added = $gallery === null ? [] : (array) $request->file('photos', []);
        if ($gallery !== null && count($gallery) + count($added) > self::MAX_GALLERY) {
            throw ValidationException::withMessages(['photos' => 'A gallery holds up to '.self::MAX_GALLERY.' photos. Remove some first.']);
        }

        foreach (self::fieldsOf($type) as $field) {
            $key = self::FIELDS[$field];
            $current = $metadata[$key] ?? null;
            $metadata[$key] = match (true) {
                $request->hasFile("{$field}_file") => $this->photos->store($request->file("{$field}_file")),
                $request->boolean("{$field}_remove") => null,
                filled($request->input("{$field}_url")) => $request->input("{$field}_url"),
                // An emptied address takes an outside picture off; an uploaded one is not in that box.
                $request->has("{$field}_url") && ! Photos::isUploaded($current) => null,
                default => $current,
            };
        }

        if ($gallery !== null) {
            foreach ($added as $file) {
                $gallery[] = ['url' => $this->photos->store($file), 'caption' => ''];
            }
            $metadata['photos'] = $gallery === [] ? null : $gallery;
        }

        return $metadata;
    }

    private function keptGallery(Request $request, array $metadata): array
    {
        $removed = (array) $request->input('remove_photos', []);
        $captions = (array) $request->input('captions', []);
        $kept = [];
        foreach (Photos::gallery($metadata) as $photo) {
            $id = self::idOf($photo['url']);
            if (! in_array($id, $removed, true)) {
                $kept[] = ['url' => $photo['url'], 'caption' => trim((string) ($captions[$id] ?? $photo['caption']))];
            }
        }

        return $kept;
    }

    public static function idOf(string $url): string
    {
        return pathinfo($url, PATHINFO_FILENAME);
    }
}
