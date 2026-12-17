<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Communications\PublicHomepageSection;
use App\Models\Communications\PublicHomepageStory;
use App\Models\Foundation\Institution;
use Illuminate\Database\Seeder;

final class PublicHomepageSeeder extends Seeder
{
    /** @var list<string> */
    private const LEGACY_STOCK_TITLES = [
        'Find your next beginning.',
        'Small moments become a wider horizon.',
        'Learning looks different when you can try it.',
    ];

    public function run(): void
    {
        $institution = Institution::query()->where('code', 'SYN-INST-001')->first();
        if ($institution === null) {
            return;
        }

        $hero = (array) config('public-site.hero', []);
        $heroImage = (array) ($hero['image'] ?? []);
        $heroAttributes = [
            'eyebrow' => $hero['eyebrow'] ?? null,
            'title' => $hero['title'] ?? null,
            'body' => $hero['lede'] ?? null,
            'badge_text' => $hero['badge_text'] ?? null,
            'image_alt' => $heroImage['alt'] ?? null,
            'seed_image_src' => $heroImage['src'] ?? null,
            'image_source' => $heroImage['source'] ?? null,
            'is_active' => true,
            'version' => 1,
        ];
        $heroSection = PublicHomepageSection::query()->firstOrCreate(
            ['institution_id' => $institution->id, 'key' => 'hero'],
            $heroAttributes,
        );
        if ($this->isUntouchedStockPlaceholder($heroSection)) {
            $heroSection->update($heroAttributes);
        } elseif ($this->hasLegacyStockTitle($heroSection)) {
            $heroSection->update([
                'eyebrow' => $heroAttributes['eyebrow'],
                'title' => $heroAttributes['title'],
                'body' => $heroAttributes['body'],
                'badge_text' => $heroSection->badge_text ?? $heroAttributes['badge_text'],
                'image_alt' => $heroAttributes['image_alt'],
                'seed_image_src' => $heroAttributes['seed_image_src'],
                'image_source' => $heroSection->image_source ?? $heroAttributes['image_source'],
            ]);
        }

        $storiesSection = PublicHomepageSection::query()->firstOrCreate(
            ['institution_id' => $institution->id, 'key' => 'campus_stories'],
            ['title' => 'Campus life', 'is_active' => true, 'version' => 1],
        );

        foreach ((array) config('public-site.stories', []) as $index => $content) {
            $image = (array) ($content['image'] ?? []);
            $storyAttributes = [
                'section_id' => $storiesSection->id,
                'eyebrow' => $content['eyebrow'] ?? null,
                'title' => (string) ($content['title'] ?? ''),
                'body' => (string) ($content['body'] ?? ''),
                'image_alt' => $image['alt'] ?? null,
                'seed_image_src' => $image['src'] ?? null,
                'image_source' => $image['source'] ?? null,
                'cta_label' => $content['cta_label'] ?? null,
                'cta_href' => $content['cta_href'] ?? null,
                'align' => ($content['align'] ?? 'right') === 'left' ? 'left' : 'right',
                'sort_order' => $index + 1,
                'is_active' => true,
            ];
            $story = PublicHomepageStory::query()->firstOrCreate(
                ['institution_id' => $institution->id, 'seed_key' => 'campus-story-'.($index + 1)],
                $storyAttributes,
            );
            if ($this->isUntouchedStockPlaceholder($story)) {
                $story->update($storyAttributes);
            } elseif ($this->hasLegacyStockTitle($story)) {
                $story->update([
                    'eyebrow' => $storyAttributes['eyebrow'],
                    'title' => $storyAttributes['title'],
                    'body' => $storyAttributes['body'],
                    'image_alt' => $storyAttributes['image_alt'],
                    'seed_image_src' => $storyAttributes['seed_image_src'],
                    'image_source' => $story->image_source ?? $storyAttributes['image_source'],
                ]);
            }
        }
    }

    private function isUntouchedStockPlaceholder(PublicHomepageSection|PublicHomepageStory $record): bool
    {
        return $record->image_id === null
            && $record->updated_by === null
            && (
                $record->image_source === 'simulated stock photography'
                || str_contains((string) $record->seed_image_src, 'images.unsplash.com')
            );
    }

    private function hasLegacyStockTitle(PublicHomepageSection|PublicHomepageStory $record): bool
    {
        return in_array($record->title, self::LEGACY_STOCK_TITLES, true);
    }
}
