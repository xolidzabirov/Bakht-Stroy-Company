import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { getProduct, getProductReviews, getRelatedProducts } from "@/entities/product/api/getProduct";
import { ProductReviews } from "@/features/product-reviews/ui/ProductReviews";
import { getSettings } from "@/entities/settings/api/getSettings";
import { routes, site } from "@/shared/config/site";
import { fmt } from "@/shared/i18n/format";
import { getI18n, setLocaleFrom } from "@/shared/i18n/server";
import { formatMoney } from "@/shared/lib/format";
import { absoluteUrl, plainText, safeJsonLd } from "@/shared/lib/seo";
import { Container } from "@/shared/ui";
import { Breadcrumbs } from "@/shared/ui/Breadcrumbs";
import { TrackView } from "@/shared/ui/TrackView";
import { ProductDetailsView } from "@/widgets/product-details/ui/ProductDetailsView";
import { ProductGrid } from "@/widgets/product-grid/ui/ProductGrid";

type Props = { params: Promise<{ locale: string; slug: string }> };

/** Rendered on the first visit, then served from the cache and refreshed in the background (ISR). */
export function generateStaticParams() {
  return [];
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  await setLocaleFrom(params);
  const [product, { t, locale }] = await Promise.all([getProduct((await params).slug), getI18n()]);

  if (!product) return { title: t.meta.productNotFound };

  const price = formatMoney(product.price, locale);
  const description =
    plainText(product.description, 160) ??
    fmt(t.meta.productDescription, { name: product.name, price, unit: product.unit.label });

  return {
    title: fmt(t.meta.product, { name: product.name, price, unit: product.unit.label }),
    description,
    alternates: { canonical: routes.product(product.slug) },
    openGraph: {
      images: [product.image ? product.image.card : "/opengraph-image"],
    },
  };
}

export default async function ProductPage({ params }: Props) {
  await setLocaleFrom(params);
  const { slug } = await params;
  const [product, related, reviews, settings, { t, locale }] = await Promise.all([getProduct(slug), getRelatedProducts(slug), getProductReviews(slug), getSettings(), getI18n()]);

  if (!product) notFound();

  const description =
    plainText(product.description, 300) ??
    fmt(t.meta.productDescription, { name: product.name, price: formatMoney(product.price, locale), unit: product.unit.label });
  const productImages = product.images?.length ? product.images.map((image) => absoluteUrl(image.full)) : [absoluteUrl("/opengraph-image")];

  // Structured data for Google: price, currency, stock, category and seller.
  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "Product",
    name: product.name,
    sku: product.sku,
    image: productImages,
    description,
    ...(product.category ? { category: product.category.name } : {}),
    brand: { "@type": "Brand", name: settings.name || site.name },
    ...(product.reviews_count > 0 && product.rating ? { aggregateRating: { "@type": "AggregateRating", ratingValue: product.rating, reviewCount: product.reviews_count } } : {}),
    offers: {
      "@type": "Offer",
      price: (product.price / 100).toFixed(2),
      priceCurrency: "TJS",
      availability: product.in_stock ? "https://schema.org/InStock" : "https://schema.org/OutOfStock",
      itemCondition: "https://schema.org/NewCondition",
      url: absoluteUrl(routes.product(product.slug)),
      seller: { "@type": "Organization", name: settings.name || site.name, url: absoluteUrl("/") },
    },
  };

  return (
    <>
      <Container className="py-8">
        <Breadcrumbs
          items={[
            { label: t.nav.home, href: routes.home },
            { label: t.nav.catalog, href: routes.catalog },
            ...(product.category ? [{ label: product.category.name, href: routes.category(product.category.slug) }] : []),
            { label: product.name },
          ]}
        />
        <div className="mt-6">
          <ProductDetailsView product={product} phone={settings.phones[0]} whatsapp={settings.socials?.whatsapp} delivery={settings.delivery} />
        </div>
        <ProductReviews slug={product.slug} productName={product.name} initial={reviews} />
      </Container>

      <ProductGrid
        title={t.product.related}
        href={product.category ? routes.category(product.category.slug) : undefined}
        products={related.slice(0, 4)}
      />

      <TrackView path={`/products/${product.slug}/view`} />
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: safeJsonLd(jsonLd) }} />
    </>
  );
}
