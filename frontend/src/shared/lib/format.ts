import { localeNames, type Locale } from "@/shared/i18n/config";
import { plural } from "@/shared/i18n/format";

export const SHOP_TIME_ZONE = "Asia/Dushanbe";

const money = new Map<Locale, Intl.NumberFormat>();
const dates = new Map<Locale, Intl.DateTimeFormat>();

function dateTag(locale: Locale): string {
  // Tajik month names are not in every runtime — fall back to Russian ones.
  return locale === "tg" && !Intl.DateTimeFormat.supportedLocalesOf("tg").length ? "ru-RU" : localeNames[locale].intl;
}

/**
 * Money from the API is in dirams (1 сомони = 100 дирам): 6550 → "65,5 сом." (ru, tg) or "65.5 TJS" (en).
 */
export function formatMoney(dirams: number | null | undefined, locale: Locale = "ru"): string {
  if (dirams === null || dirams === undefined) {
    return "";
  }

  if (!money.has(locale)) {
    money.set(locale, new Intl.NumberFormat(locale === "en" ? "en-US" : "ru-RU", { minimumFractionDigits: 0, maximumFractionDigits: 2 }));
  }

  return `${money.get(locale)!.format(dirams / 100)} ${locale === "en" ? "TJS" : "сом."}`;
}

/**
 * "+992907666609" → "+992 90 766 66 09".
 */
export function formatPhone(phone: string): string {
  const digits = phone.replace(/\D/g, "");

  if (digits.startsWith("992") && digits.length === 12) {
    return `+992 ${digits.slice(3, 5)} ${digits.slice(5, 8)} ${digits.slice(8, 10)} ${digits.slice(10)}`;
  }

  return phone;
}

export function formatDate(iso: string | null | undefined, locale: Locale = "ru"): string {
  if (!iso) return "";

  if (!dates.has(locale)) {
    dates.set(locale, new Intl.DateTimeFormat(dateTag(locale), { day: "numeric", month: "long", year: "numeric", timeZone: SHOP_TIME_ZONE }));
  }

  return dates.get(locale)!.format(new Date(iso));
}

const UNIT_FORMS: Record<Locale, Record<string, readonly string[]>> = {
  ru: {
    piece: ["шт"],
    bag: ["мешок", "мешка", "мешков"],
    kg: ["кг"],
    ton: ["т"],
    m: ["м"],
    m2: ["м²"],
    m3: ["м³"],
    pack: ["упак."],
    roll: ["рулон", "рулона", "рулонов"],
    sheet: ["лист", "листа", "листов"],
  },
  en: {
    piece: ["pcs"],
    bag: ["bag", "bags"],
    kg: ["kg"],
    ton: ["t"],
    m: ["m"],
    m2: ["m²"],
    m3: ["m³"],
    pack: ["pack", "packs"],
    roll: ["roll", "rolls"],
    sheet: ["sheet", "sheets"],
  },
  tg: {
    piece: ["дона"],
    bag: ["халта"],
    kg: ["кг"],
    ton: ["т"],
    m: ["м"],
    m2: ["м²"],
    m3: ["м³"],
    pack: ["упак."],
    roll: ["рулон"],
    sheet: ["лист"],
  },
};

/** Proper unit form for a quantity: (1497, "bag", "ru") → "мешков". */
export function formatUnit(unitCode: string | undefined, qty: number, locale: Locale = "ru", fallback = ""): string {
  const forms = unitCode ? UNIT_FORMS[locale][unitCode] : undefined;
  if (!forms) return fallback;

  return plural(locale, Math.abs(Math.trunc(qty)), forms);
}

/** Localizes the standard Russian working-hours string from settings when viewing in EN or TG. */
export function formatWorkHours(raw: string, locale: Locale): string {
  if (locale === "ru") return raw;

  const map: Record<Locale, Record<string, string>> = {
    ru: {},
    en: {
      "Пн–Сб": "Mon–Sat",
      "Пн–Пт": "Mon–Fri",
      "Пн–Вс": "Mon–Sun",
      "Вс — выходной": "Sun — closed",
      "Сб, Вс — выходной": "Sat–Sun — closed",
      "выходной": "closed",
      "ежедневно": "daily",
      "Ежедневно": "Daily",
    },
    tg: {
      "Пн–Сб": "Дш–Шб",
      "Пн–Пт": "Дш–Ҷм",
      "Пн–Вс": "Дш–Якш",
      "Вс — выходной": "Якш — истироҳат",
      "Сб, Вс — выходной": "Шб, Якш — истироҳат",
      "выходной": "истироҳат",
      "ежедневно": "ҳар рӯз",
      "Ежедневно": "Ҳар рӯз",
    },
  };

  return Object.entries(map[locale]).reduce((text, [from, to]) => text.replaceAll(from, to), raw);
}
