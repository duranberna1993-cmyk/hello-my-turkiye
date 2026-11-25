import { JSDOM, VirtualConsole } from "jsdom";
import type { SeoData } from "./types.js";

function absoluteHref(value: string, base: string): string {
  try {
    return new URL(value, base).href;
  } catch {
    return value;
  }
}

function collectMeta(
  document: Document,
  selector: string,
  keyAttribute: string,
): Record<string, string[]> {
  const output: Record<string, string[]> = {};

  for (const item of document.querySelectorAll(selector)) {
    const key = item.getAttribute(keyAttribute)?.trim();
    const value = item.getAttribute("content")?.trim();

    if (key && value) (output[key] ??= []).push(value);
  }

  return output;
}

export function extractSeo(html: string, baseUrl: string): SeoData {
  const virtualConsole = new VirtualConsole();
  virtualConsole.on("jsdomError", (error) => {
    if (error.message === "Could not parse CSS stylesheet") {
      console.warn("[SEO] CSS ayrıştırma uyarısı");
    } else {
      console.error(error);
    }
  });
  const document = new JSDOM(html, { url: baseUrl, virtualConsole }).window.document;

  const jsonLd: unknown[] = [];
  for (const script of document.querySelectorAll(
    'script[type="application/ld+json"]',
  )) {
    try {
      jsonLd.push(JSON.parse(script.textContent ?? ""));
    } catch {
      jsonLd.push({ invalidJsonLd: true });
    }
  }

  const seo: SeoData = {
    title: [...document.querySelectorAll("title")].map(
      (item) => item.textContent?.trim() ?? "",
    ),
    h1: [...document.querySelectorAll("h1")]
      .map((item) => item.textContent?.trim() ?? "")
      .filter(Boolean),
    metaDescription: [
      ...document.querySelectorAll('meta[name="description"]'),
    ].map((item) => item.getAttribute("content")?.trim() ?? ""),
    canonical: [...document.querySelectorAll('link[rel="canonical"]')].map(
      (item) => absoluteHref(item.getAttribute("href") ?? "", baseUrl),
    ),
    hreflang: [...document.querySelectorAll("link[hreflang]")].map(
      (item) => ({
        language: item.getAttribute("hreflang") ?? "",
        url: absoluteHref(item.getAttribute("href") ?? "", baseUrl),
      }),
    ),
    robots: [...document.querySelectorAll('meta[name="robots"]')].map(
      (item) => item.getAttribute("content")?.trim() ?? "",
    ),
    openGraph: collectMeta(
      document,
      'meta[property^="og:"]',
      "property",
    ),
    twitter: collectMeta(
      document,
      'meta[name^="twitter:"]',
      "name",
    ),
    jsonLd,
    imageSources: [...document.querySelectorAll("img")]
      .map((item) => ({
        src: absoluteHref(
          item.getAttribute("src") ??
            item.getAttribute("data-src") ??
            "",
          baseUrl,
        ),
        alt: item.getAttribute("alt")?.trim() ?? "",
      }))
      .filter((item) => item.src),
  };
  document.defaultView?.close();
  return seo;
}

export function compareSeo(source: SeoData, rendered: SeoData): string[] {
  const keys: Array<keyof SeoData> = [
    "title",
    "h1",
    "metaDescription",
    "canonical",
    "hreflang",
    "robots",
    "openGraph",
    "twitter",
    "jsonLd",
    "imageSources",
  ];

  return keys.flatMap((key) =>
    JSON.stringify(source[key]) === JSON.stringify(rendered[key])
      ? []
      : [`${key}: ilk HTML ve render edilmiş DOM farklı.`],
  );
}

export function duplicateFindings(seo: SeoData): string[] {
  const findings: string[] = [];

  const singletons = [
    ["title", seo.title],
    ["description", seo.metaDescription],
    ["canonical", seo.canonical],
  ] as const;

  for (const [name, values] of singletons) {
    if (values.length > 1) {
      findings.push(`Mükerrer ${name}: ${values.length} adet.`);
    }
  }

  for (const [name, entries] of [
    ["Open Graph", seo.openGraph],
    ["Twitter", seo.twitter],
  ] as const) {
    for (const [key, values] of Object.entries(entries)) {
      if (values.length > 1) {
        findings.push(`Mükerrer ${name} ${key}: ${values.length} adet.`);
      }
    }
  }

  const urls = seo.imageSources.map((item) =>
    item.src.replace(/-\d+x\d+(?=\.\w+$)/, ""),
  );
  if (new Set(urls).size !== urls.length) {
    findings.push("Mükerrer görsel URL’si bulundu.");
  }

  return findings;
}
