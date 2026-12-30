import Link from "next/link";
import { ChevronRight } from "lucide-react";
import { getI18n } from "@/shared/i18n/server";
import { absoluteUrl, safeJsonLd } from "@/shared/lib/seo";

export type Crumb = { label: string; href?: string };

/**
 * "Главная › Каталог › Цемент и бетон". The last crumb is the current page (no link).
 * Also emits schema.org/BreadcrumbList so Google shows clean navigation trails in search results.
 */
export async function Breadcrumbs({ items }: { items: Crumb[] }) {
  const { t } = await getI18n();
  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    itemListElement: items.map((item, index) => ({
      "@type": "ListItem",
      position: index + 1,
      name: item.label,
      ...(item.href ? { item: absoluteUrl(item.href) } : {}),
    })),
  };

  return (
    <nav aria-label={t.common.breadcrumbs} className="text-sm text-muted-foreground">
      <ol className="flex flex-wrap items-center gap-1.5">
        {items.map((item, index) => (
          <li key={`${item.label}-${index}`} className="flex items-center gap-1.5">
            {index > 0 && <ChevronRight className="size-3.5 shrink-0" />}
            {item.href ? (
              <Link prefetch={false} href={item.href} className="hover:text-foreground">
                {item.label}
              </Link>
            ) : (
              <span aria-current="page" className="font-medium text-foreground">
                {item.label}
              </span>
            )}
          </li>
        ))}
      </ol>
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: safeJsonLd(jsonLd) }} />
    </nav>
  );
}
