import { ImageResponse } from "next/og";
import { site } from "@/shared/config/site";
import { formatPhone } from "@/shared/lib/format";

/**
 * Link preview (Telegram, WhatsApp, Facebook, search): the brand card for every page
 * that has no picture of its own (products and posts use their photo). Built once, at deploy.
 * Latin text only: the default font of the image renderer has no Cyrillic.
 */
export const alt = "Bakht Stroy Company — building materials in Dushanbe";
export const size = { width: 1200, height: 630 };
export const contentType = "image/png";

export default function OpenGraphImage() {
  return new ImageResponse(
    (
      <div style={{ width: "100%", height: "100%", display: "flex", background: "#0A0A0A", color: "#FFFFFF", fontFamily: "sans-serif" }}>
        <div style={{ width: 28, height: "100%", background: "#FFB800" }} />
        <div style={{ flex: 1, display: "flex", flexDirection: "column", justifyContent: "space-between", padding: "72px 80px" }}>
          <div style={{ display: "flex", alignItems: "center", gap: 28 }}>
            <svg width="120" height="120" viewBox="0 0 360 360">
              <rect width="360" height="360" rx="86" fill="#FFB800" />
              <path d="M25 180 A155 155 0 0 1 325.3 126 H292.7 A125 125 0 0 0 55.9 165 H90 V195 H25 Z" fill="#0A0A0A" />
              <path d="M335 180 A155 155 0 0 1 34.7 234 H67.3 A125 125 0 0 0 304.1 195 H270 V165 H335 Z" fill="#0A0A0A" />
              <path
                d="M115 102.5 H202 C229 102.5 243 120 243 145 C243 158 240 167 237 173 C247 183 254 196 254 212 C254 239 238 257.5 210 257.5 H115 V164 H198 C207 164 212 158 212 149.5 C212 141 207 135 198 135 H115 Z M147 196 H208 C217 196 222 202 222 210.75 C222 219.5 217 225.5 208 225.5 H147 Z"
                fill="#0A0A0A"
                fillRule="evenodd"
              />
            </svg>
            <div style={{ display: "flex", flexDirection: "column" }}>
              <div style={{ fontSize: 64, fontWeight: 800, letterSpacing: -1 }}>BAKHT STROY</div>
              <div style={{ fontSize: 26, letterSpacing: 8, color: "#FFB800" }}>COMPANY · DUSHANBE</div>
            </div>
          </div>
          <div style={{ display: "flex", flexDirection: "column", gap: 18 }}>
            <div style={{ fontSize: 52, fontWeight: 700, lineHeight: 1.15, maxWidth: 900 }}>Building materials for every project — with delivery to your site</div>
            <div style={{ fontSize: 30, color: "rgba(255,255,255,0.7)" }}>Asphalt · Cement & concrete · Bricks · Rebar · Windows & doors</div>
          </div>
          <div style={{ display: "flex", alignItems: "center", gap: 24, fontSize: 34, fontWeight: 700 }}>
            <div style={{ display: "flex", background: "#FFB800", color: "#0A0A0A", borderRadius: 16, padding: "10px 24px" }}>{formatPhone(site.phones[0])}</div>
            <div style={{ color: "rgba(255,255,255,0.7)", fontWeight: 400 }}>Mon–Sat 08:00–17:30</div>
          </div>
        </div>
      </div>
    ),
    size,
  );
}
