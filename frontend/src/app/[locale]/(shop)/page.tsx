import type { Metadata } from "next";
import { getBanners } from "@/entities/banner/api/getBanners";
import { getCategories } from "@/entities/category/api/getCategories";
import { getNews } from "@/entities/news/api/getNews";
import { getProducts } from "@/entities/product/api/getProducts";
import { getSettings } from "@/entities/settings/api/getSettings";
import { routes, site } from "@/shared/config/site";
import { getI18n, setLocaleFrom } from "@/shared/i18n/server";
import { absoluteUrl, safeJsonLd } from "@/shared/lib/seo";
import { Advantages } from "@/widgets/advantages/ui/Advantages";
import { CategoryGrid } from "@/widgets/category-grid/ui/CategoryGrid";
import { CategoryStrip } from "@/widgets/category-grid/ui/CategoryStrip";
import { ContactCta } from "@/widgets/contact-cta/ui/ContactCta";
import { Hero } from "@/widgets/hero/ui/Hero";
import { NewsSection } from "@/widgets/news-section/ui/NewsSection";
import { WorksGallery } from "@/widgets/works-gallery/ui/WorksGallery";
import { ProductGrid } from "@/widgets/product-grid/ui/ProductGrid";

/** Title and description come from the root layout; the home page only states its address. */
export const metadata: Metadata = { alternates: { canonical: "/" } };

export default async function HomePage({ params }: { params: Promise<{ locale: string }> }) {
  await setLocaleFrom(params);
  const [banners, heroSlides, works, categories, featured, discounted, news, settings] =
    await Promise.all([
      getBanners(),
      getBanners("hero"),
      getBanners("works"),
      getCategories(),
      getProducts({ featured: true, per_page: 8 }),
      getProducts({ sort: "popular", per_page: 60 }),
      getNews({ per_page: 3 }),
      getSettings(),
    ]);
  const { t } = await getI18n();

  const sale = (discounted?.data ?? []).filter(
    (product) => product.discount_percent,
  );
  const socials = Object.values(settings.socials ?? {}).filter((url): url is string => Boolean(url));
  const jsonLd = {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "WebSite",
        "@id": absoluteUrl("/#website"),
        name: settings.name || site.name,
        url: absoluteUrl("/"),
        description: t.meta.description,
        inLanguage: ["ru", "tg", "en"],
        potentialAction: {
          "@type": "SearchAction",
          target: `${absoluteUrl(routes.catalog)}?search={search_term_string}`,
          "query-input": "required name=search_term_string",
        },
      },
      {
        "@type": "HardwareStore",
        "@id": absoluteUrl("/#store"),
        name: settings.name || site.name,
        description: t.meta.description,
        url: absoluteUrl("/"),
        image: absoluteUrl("/icon.png"),
        logo: absoluteUrl("/icon.png"),
        priceRange: "$$",
        currenciesAccepted: "TJS",
        areaServed: [
          { "@type": "City", name: "Душанбе" },
          { "@type": "Country", name: "Таджикистан" },
        ],
        ...(settings.phones[0] ? { telephone: settings.phones[0] } : {}),
        ...(settings.email ? { email: settings.email } : {}),
        ...(settings.address
          ? {
              address: {
                "@type": "PostalAddress",
                streetAddress: settings.address,
                addressLocality: "Душанбе",
                addressCountry: "TJ",
              },
            }
          : {}),
        ...(settings.map?.lat != null && settings.map?.lng != null
          ? { geo: { "@type": "GeoCoordinates", latitude: settings.map.lat, longitude: settings.map.lng } }
          : {}),
        ...(socials.length > 0 ? { sameAs: socials } : {}),
      },
      ...(categories.length > 0
        ? [
            {
              "@type": "ItemList",
              name: t.nav.catalog,
              itemListElement: categories.slice(0, 12).map((category, index) => ({
                "@type": "ListItem",
                position: index + 1,
                name: category.name,
                url: absoluteUrl(routes.category(category.slug)),
              })),
            },
          ]
        : []),
    ],
  };

  return (
    <>
      <Hero banners={banners} heroSlides={heroSlides} phone={settings.phones[0]} />
      <CategoryStrip categories={categories} arrows={{ back: t.common.back, forward: t.common.forward }} />
      <div className="reveal">
        <Advantages />
      </div>
      <div className="reveal">
        <CategoryGrid categories={categories} />
      </div>
      <div className="reveal">
        <ProductGrid
          title={t.home.hitsTitle}
          subtitle={t.home.hitsSubtitle}
          href={`${routes.catalog}?featured=1`}
          products={featured?.data ?? []}
        />
      </div>
      {sale.length >= 4 && (
        <ProductGrid
          title={t.home.saleTitle}
          subtitle={t.home.saleSubtitle}
          href={routes.catalog}
          products={sale.slice(0, 16)}
        />
      )}
      <WorksGallery photos={works} />
      <div className="reveal">
        <NewsSection news={news?.data ?? []} />
      </div>
      <ContactCta
        phone={settings.phones[0]}
        whatsapp={settings.socials?.whatsapp}
        telegram={settings.socials?.telegram}
        telegramChat={settings.socials?.telegram_chat}
      />
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: safeJsonLd(jsonLd) }} />
    </>
  );
}
