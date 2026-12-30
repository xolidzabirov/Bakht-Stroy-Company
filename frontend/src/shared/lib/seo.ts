import { env } from "@/shared/config/env";

/** Builds an absolute URL on the public storefront domain. */
export function absoluteUrl(pathOrUrl: string): string {
  if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl;

  const base = env.siteUrl.replace(/\/$/, "");
  const path = pathOrUrl.startsWith("/") ? pathOrUrl : `/${pathOrUrl}`;

  return `${base}${path}`;
}

/** Strips HTML tags and collapses whitespace for clean meta descriptions and JSON-LD. */
export function plainText(value: string | null | undefined, maxLength = 160): string | undefined {
  if (!value) return undefined;

  const clean = value.replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
  if (!clean) return undefined;

  return clean.length > maxLength ? `${clean.slice(0, maxLength - 1).trimEnd()}…` : clean;
}

/** Safely serializes JSON-LD to avoid breaking out of the `<script>` tag. */
export function safeJsonLd(data: unknown): string {
  return JSON.stringify(data).replace(/</g, "\\u003c");
}
