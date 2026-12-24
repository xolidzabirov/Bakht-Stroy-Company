<?php

namespace Database\Seeders;

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Content\Database\Seeders\ContentSeeder;
use App\Modules\News\Database\Seeders\NewsSeeder;
use App\Modules\Order\Database\Seeders\DemoOrdersSeeder;
use App\Modules\User\Database\Seeders\AdminSeeder;
use App\Modules\User\Database\Seeders\DemoUsersSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     * By default only the admin account and store settings are seeded; demo data requires SEED_DEMO=true.
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            ContentSeeder::class,
        ]);

        if (config('shop.seed_demo') && ! app()->isProduction()) {
            $this->call([
                DemoUsersSeeder::class,
                CatalogSeeder::class,
                NewsSeeder::class,
                DemoOrdersSeeder::class,
            ]);
        }
    }
}
