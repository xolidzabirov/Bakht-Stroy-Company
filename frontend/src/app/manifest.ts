import type { MetadataRoute } from "next";
import { site } from "@/shared/config/site";

/** Web manifest: crisp icons and brand theme for Chrome, Android, and Google Search snippets. */
export default function manifest(): MetadataRoute.Manifest {
  return {
    name: site.name,
    short_name: site.shortName,
    description: site.description,
    start_url: "/",
    display: "standalone",
    background_color: "#ffffff",
    theme_color: "#FFB800",
    lang: "ru",
    icons: [
      { src: "/icon.svg", sizes: "any", type: "image/svg+xml" },
      { src: "/icon.png", sizes: "512x512", type: "image/png" },
    ],
  };
}
