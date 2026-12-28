<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Queries\CategoryTreeQuery;
use App\Shared\Providers\ModuleServiceProvider;
use App\Shared\Support\PublicCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    protected function bootModule(): void
    {
        // A customer can edit their review right away, but not flood many reviews in one minute.
        RateLimiter::for('reviews', fn (Request $request): array => [
            Limit::perMinute(3)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())),
            Limit::perHour(10)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);

        // The cached category tree shows names, images and product counts: drop it on any change.
        foreach ([Category::class, Product::class] as $model) {
            $model::saved(function (): void {
                CategoryTreeQuery::forget();
                PublicCache::flush();
            });
            $model::deleted(function (): void {
                CategoryTreeQuery::forget();
                PublicCache::flush();
            });
        }

        $forgetForCategoryImage = function (Media $media): void {
            if ($media->model_type === (new Category)->getMorphClass()) {
                CategoryTreeQuery::forget();
            }

            // Photos of products, banners and news are part of their public answers.
            PublicCache::flush();
        };

        Media::saved($forgetForCategoryImage);
        Media::deleted($forgetForCategoryImage);
    }
}
