import type { MetadataRoute } from "next";
import { env, isIndexableSite } from "@/shared/config/env";

/** Search engines index only the real production domain; staging/localhost stay closed to avoid duplicates. */
export default function robots(): MetadataRoute.Robots {
  if (!isIndexableSite()) {
    return {
      rules: [{ userAgent: "*", disallow: "/" }],
    };
  }

  return {
    rules: [
      {
        userAgent: "*",
        allow: "/",
        disallow: ["/account", "/admin", "/manager", "/cart", "/checkout", "/favorites", "/login", "/register", "/forgot-password", "/api/"],
      },
    ],
    sitemap: `${env.siteUrl.replace(/\/$/, "")}/sitemap.xml`,
    host: env.siteUrl.replace(/\/$/, ""),
  };
}
