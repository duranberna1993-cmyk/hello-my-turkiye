import { expectedPages } from "./scope.js";
export const TEST_ORIGIN = "https://hellomyturkiye.com";
export const TEST_ROOT_PATH = "/hmt-test/";

const BLOCKED_PATH =
  /wp-admin|wp-login|xmlrpc|\/feed\/|\/wp-json\//i;
const PLANNER =
  /tatil[-_\s]?planlay[ıi]c[ıi]|holiday[-_\s]?planner/i;

export function isPlannerUrl(input: string): boolean {
  try {
    const url = new URL(input);
    return PLANNER.test(decodeURIComponent(`${url.pathname} ${url.search} ${url.hash}`));
  } catch {
    return true;
  }
}

export function isExcludedUrl(input: string): boolean {
  try {
    const url = new URL(input);
    return isPlannerUrl(input) || /hospital|hastane|hastahane/i.test(decodeURIComponent(`${url.pathname} ${url.search} ${url.hash}`));
  } catch { return true; }
}

const ALLOWED_PAGES = new Set(expectedPages("full").map(p => p.url));
function normalizeAuditPage(input: string): string | null {
  try {
    const url = new URL(input);
    if (url.protocol !== "https:" || url.origin !== TEST_ORIGIN || url.username || url.password || url.hash || isExcludedUrl(input)) return null;
    if (!url.pathname.endsWith("/")) url.pathname += "/";
    return ALLOWED_PAGES.has(url.href) ? url.href : null;
  } catch { return null; }
}
export function isAllowedTestUrl(input: string): boolean {
  return normalizeAuditPage(input) !== null;
}
export function isSameAuditPage(a: string, b: string): boolean {
  const left = normalizeAuditPage(a);
  return left !== null && left === normalizeAuditPage(b);
}

export function assertAllowedTestUrl(input: string): void {
  if (!isAllowedTestUrl(input)) {
    throw new Error(`Kapsam dışı URL engellendi: ${input}`);
  }
}

export type RequestKind =
  | "navigation"
  | "stylesheet"
  | "script"
  | "image"
  | "font"
  | "other";

export function classifyRequest(
  resourceType: string,
  url: string,
): RequestKind {
  if (resourceType === "document") return "navigation";
  if (resourceType === "stylesheet") return "stylesheet";
  if (resourceType === "script") return "script";
  if (resourceType === "image") return "image";
  if (resourceType === "font") return "font";

  try {
    const parsed = new URL(url);
    if (/\.(woff2?|ttf|otf|eot)(?:$|\?)/i.test(parsed.href)) {
      return "font";
    }
  } catch {
    // Hatalı adres aşağıda diğer istek olarak değerlendirilir.
  }

  return "other";
}

export function isAllowedRequest(
  kind: RequestKind,
  input: string,
): boolean {
  if (["data:", "blob:"].some((scheme) => input.startsWith(scheme))) {
    return kind !== "navigation";
  }

  try {
    const url = new URL(input);

    if (kind === "navigation") {
      return isAllowedTestUrl(url.href);
    }

    if (kind === "other" || url.username || url.password || url.protocol !== "https:" || isExcludedUrl(url.href)) {
      return false;
    }

    if (
      url.origin === TEST_ORIGIN &&
      (url.pathname.startsWith(TEST_ROOT_PATH + "wp-content/") || url.pathname.startsWith(TEST_ROOT_PATH + "wp-includes/")) &&
      !BLOCKED_PATH.test(url.pathname)
    ) {
      // WP statik dosyalarındaki ?ver= sürüm parametreleri kabul edilir.
      return [...url.searchParams.keys()].every((key) =>
        ["ver"].includes(key),
      );
    }

    if (
      (kind === "font" || kind === "stylesheet") &&
      ["https://fonts.googleapis.com", "https://fonts.gstatic.com"].includes(url.origin)
    ) {
      return true;
    }

    return false;
  } catch {
    return false;
  }
}

export function isAllowedWebSocket(_input: string): boolean { return false; }
