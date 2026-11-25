import type { Inventory, InventoryPage, Language } from "./types.js";
export const ROOTS = {"tr": "https://hellomyturkiye.com/hmt-test/sehirler/zonguldak/", "en": "https://hellomyturkiye.com/hmt-test/en/cities/zonguldak/"} as const;
export const TOPICS = {
  "main": "Zonguldak ana sayfa",
  "places": "Gezilecek Yerler",
  "events": "Etkinlik ve Deneyimler",
  "restaurants": "Restoranlar",
  "accommodation": "Konaklama",
  "beaches": "Deniz ve Plajlar",
  "transport": "Ulaşım",
  "history": "Tarih ve Kültür",
  "shopping": "Alışveriş",
  "education": "Eğitim",
  "economy": "Ekonomi ve OSB",
  "municipality": "Belediyecilik ve Projeler",
  "sports": "Spor",
  "about": "Hakkında",
  "health": "Sağlık",
  "medical": "Medikal",
  "pharmacies": "Eczaneler",
  "private_clinics": "Özel Klinikler",
  "dentistry": "Diş Sağlığı",
  "psychology": "Psikoloji",
  "opticians": "Optikler",
  "hearing_aids": "İşitme Cihazları"
} as const;
export const WIDTHS = [1440, 768, 390, 320] as const;
export function expectedPages(mode: "pilot" | "full"): InventoryPage[] {
  return (Object.keys(ROOTS) as Language[]).flatMap(language =>
    (Object.keys(TOPICS) as Array<keyof typeof TOPICS>).filter(topic => mode === "full" || topic === "main").map(topic => ({
      id: `zonguldak-${topic}-${language}`, name: TOPICS[topic], language, topic,
      url: ROOTS[language] + (topic === "main" ? "" : `?hmt_konu=${topic}`),
    })));
}
export function assertExactInventory(inventory: Inventory, mode: "pilot" | "full"): void {
  const expected = expectedPages(mode);
  if (inventory.pages.length !== expected.length || !expected.every(e => inventory.pages.some(p => p.id === e.id && p.language === e.language && p.topic === e.topic && p.url === e.url))) {
    throw new Error(`Envanter ${mode} için beklenen ${expected.length} sabit görünümle eşleşmiyor.`);
  }
}
export function hasAllWidths(viewports: Array<{width: number}>): boolean {
  return viewports.length === WIDTHS.length && WIDTHS.every(w => viewports.some(v => v.width === w));
}
