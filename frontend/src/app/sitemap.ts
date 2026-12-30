import type { MetadataRoute } from "next";
import { getCategories } from "@/entities/category/api/getCategories";
import { getNews } from "@/entities/news/api/getNews";
import { getProducts } from "@/entities/product/api/getProducts";
import { routes } from "@/shared/config/site";
import { absoluteUrl } from "@/shared/lib/seo";

/** Rebuilt once an hour: new products and posts reach search engines without a deploy. */
export const revalidate = 3600;

const MAX_PAGES = 20;

/** Walks through every page of a paginated list (up to MAX_PAGES pages). */
async function collect<T>(load: (page: number) => Promise<{ data: T[]; meta: { last_page: number } } | null>): Promise<T[]> {
  const first = await load(1);
  if (!first) return [];

  const rest = await Promise.all(Array.from({ length: Math.min(first.meta.last_page, MAX_PAGES) - 1 }, (_, i) => load(i + 2)));

  return [first, ...rest].flatMap((page) => page?.data ?? []);
}

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [categories, products, news] = await Promise.all([
    getCategories(),
    collect((page) => getProducts({ page, per_page: 60 })),
    collect((page) => getNews({ page, per_page: 50 })),
  ]);

  return [
    { url: absoluteUrl(routes.home), changeFrequency: "daily", priority: 1 },
    { url: absoluteUrl(routes.catalog), changeFrequency: "daily", priority: 0.9 },
    ...categories.map((category) => ({
      url: absoluteUrl(routes.category(category.slug)),
      changeFrequency: "weekly" as const,
      priority: 0.85,
      ...(category.image ? { images: [absoluteUrl(category.image)] } : {}),
    })),
    ...products.map((product) => ({
      url: absoluteUrl(routes.product(product.slug)),
      changeFrequency: "weekly" as const,
      priority: 0.75,
      ...(product.image ? { images: [absoluteUrl(product.image.card)] } : {}),
    })),
    { url: absoluteUrl(routes.news), changeFrequency: "daily", priority: 0.6 },
    ...news.map((item) => ({
      url: absoluteUrl(routes.newsItem(item.slug)),
      lastModified: item.published_at ?? undefined,
      changeFrequency: "monthly" as const,
      priority: 0.5,
      ...(item.cover ? { images: [absoluteUrl(item.cover.card)] } : {}),
    })),
    ...[routes.about, routes.delivery, routes.contacts].map((path) => ({
      url: absoluteUrl(path),
      changeFrequency: "monthly" as const,
      priority: 0.5,
    })),
  ];
}
