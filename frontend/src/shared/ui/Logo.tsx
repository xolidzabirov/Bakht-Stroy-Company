import { cn } from "@/shared/lib/cn";

type LogoProps = {
  className?: string;
  /** Show the "BAKHT STROY" wordmark next to the sign. */
  withText?: boolean;
  /** Text color for dark backgrounds. */
  inverted?: boolean;
  /** Localized city label under the wordmark. */
  city?: string;
};

// Joined into one line: a line break inside the attribute differs between the server HTML and the browser (hydration error).
const OUTER_TOP =
  "M25 180 A155 155 0 0 1 325.3 126 H292.7 A125 125 0 0 0 55.9 165 H90 V195 H25 Z";
const OUTER_BOTTOM =
  "M335 180 A155 155 0 0 1 34.7 234 H67.3 A125 125 0 0 0 304.1 195 H270 V165 H335 Z";
const B_SHAPE = [
  "M115 102.5 H202 C229 102.5 243 120 243 145 C243 158 240 167 237 173 C247 183 254 196 254 212 C254 239 238 257.5 210 257.5 H115 V164 H198 C207 164 212 158 212 149.5 C212 141 207 135 198 135 H115 Z",
  "M147 196 H208 C217 196 222 202 222 210.75 C222 219.5 217 225.5 208 225.5 H147 Z",
].join(" ");

/**
 * Bakht Stroy sign: the custom circular monogram with open-top B on the brand yellow.
 */
export function LogoMark({ className }: { className?: string }) {
  return (
    <svg viewBox="0 0 360 360" className={className} role="img" aria-label="Bakht Stroy">
      <rect width="360" height="360" rx="86" fill="#FFB800" />
      <path d={OUTER_TOP} fill="#0A0A0A" />
      <path d={OUTER_BOTTOM} fill="#0A0A0A" />
      <path d={B_SHAPE} fill="#0A0A0A" fillRule="evenodd" />
    </svg>
  );
}

export function Logo({ className, withText = true, inverted = false, city = "Душанбе" }: LogoProps) {
  return (
    <span className={cn("inline-flex items-center gap-2.5", className)}>
      <LogoMark className="size-10 shrink-0" />
      {withText && (
        <span className="leading-none">
          <span
            className={cn(
              "block whitespace-nowrap font-display text-lg font-extrabold tracking-tight",
              inverted ? "text-white" : "text-foreground",
            )}
          >
            BAKHT STROY
          </span>
          <span className={cn("hidden whitespace-nowrap text-[10px] font-medium uppercase tracking-[0.18em] min-[400px]:block", inverted ? "text-white/60" : "text-muted-foreground")}>
            company · {city}
          </span>
        </span>
      )}
    </span>
  );
}
