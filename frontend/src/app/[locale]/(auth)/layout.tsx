import type { Metadata } from "next";
import Link from "next/link";
import { ArrowLeft, BellRing, Heart, PackageCheck, Phone } from "lucide-react";
import { LocaleSwitcher } from "@/features/preferences/ui/LocaleSwitcher";
import { ThemeToggle } from "@/features/preferences/ui/ThemeToggle";
import { routes, site } from "@/shared/config/site";
import { fmt } from "@/shared/i18n/format";
import { getI18n, setLocaleFrom } from "@/shared/i18n/server";
import { formatPhone } from "@/shared/lib/format";
import { Logo } from "@/shared/ui";

const icons = [PackageCheck, Heart, BellRing];

export const metadata: Metadata = {
  robots: { index: false, follow: false },
};

/**
 * Login, registration, password reset: no site header/footer, brand panel on the left (desktop).
 */
export default async function AuthLayout({ children, params }: Readonly<{ children: React.ReactNode; params: Promise<{ locale: string }> }>) {
  await setLocaleFrom(params);
  const { t, locale } = await getI18n();
  const city = locale === "en" ? "Dushanbe" : "Душанбе";

  return (
    <div className="grid min-h-dvh lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
      <aside className="relative hidden overflow-hidden bg-ink p-12 text-white lg:flex lg:flex-col">
        <div
          aria-hidden
          className="pointer-events-none absolute inset-0 opacity-[0.07]"
          style={{ backgroundImage: "repeating-linear-gradient(135deg, var(--brand) 0 2px, transparent 2px 28px)" }}
        />
        <Link href={routes.home} className="relative w-fit">
          <Logo inverted city={city} />
        </Link>

        <div className="relative my-auto max-w-md py-12">
          <h2 className="text-4xl font-extrabold leading-tight">
            {t.auth.panelTitleStart}
            <span className="text-brand">{t.auth.panelTitleAccent}</span>
          </h2>
          <ul className="mt-10 space-y-6">
            {t.auth.benefits.map(({ title, text }, i) => {
              const Icon = icons[i];

              return (
              <li key={title} className="flex gap-4">
                <span className="grid size-11 shrink-0 place-items-center rounded-full bg-brand text-on-brand">
                  <Icon className="size-5" />
                </span>
                <span>
                  <b className="block">{title}</b>
                  <span className="text-sm leading-relaxed text-white/65">{text}</span>
                </span>
              </li>
              );
            })}
          </ul>
        </div>

        <a href={`tel:${site.phones[0]}`} className="relative inline-flex w-fit items-center gap-2 text-sm text-white/70 hover:text-brand">
          <Phone className="size-4 text-brand" />
          {fmt(t.auth.questions, { phone: formatPhone(site.phones[0]) })}
        </a>
      </aside>

      <main className="flex flex-col px-4 py-6 sm:px-8 lg:px-16">
        <div className="flex items-center justify-between gap-2">
          <Link href={routes.home} className="shrink-0 lg:hidden">
            <Logo city={city} className="[&>span:last-child>span:last-child]:hidden max-[400px]:[&>span:last-child>span:first-child]:text-base" />
          </Link>
          <div className="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            <LocaleSwitcher />
            <ThemeToggle />
            <Link
              href={routes.home}
              aria-label={t.common.toSite}
              title={t.common.toSite}
              className="ml-0.5 inline-flex h-10 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground max-[420px]:w-10 max-[420px]:justify-center max-[420px]:px-0"
            >
              <ArrowLeft className="size-4 shrink-0" />
              <span className="max-[420px]:sr-only">{t.common.toSite}</span>
            </Link>
          </div>
        </div>
        <div className="mx-auto my-auto w-full max-w-md py-10">{children}</div>
      </main>
    </div>
  );
}
