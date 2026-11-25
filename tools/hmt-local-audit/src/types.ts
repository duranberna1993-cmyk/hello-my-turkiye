export type Language = "tr" | "en";

export interface InventoryPage {
  id: string;
  name: string;
  language: Language;
  topic: string;
  url: string;
}

export interface Inventory {
  name: string;
  pages: InventoryPage[];
}

export interface RedirectHop {
  from: string;
  status: number;
  location: string;
  to: string;
}

export interface HttpResult {
  requestedUrl: string;
  finalUrl: string;
  status: number;
  redirectChain: RedirectHop[];
  headers: Record<string, string>;
  html: string;
}

export interface SeoData {
  title: string[];
  h1: string[];
  metaDescription: string[];
  canonical: string[];
  hreflang: Array<{ language: string; url: string }>;
  robots: string[];
  openGraph: Record<string, string[]>;
  twitter: Record<string, string[]>;
  jsonLd: unknown[];
  imageSources: Array<{ src: string; alt: string }>;
}

export type FindingCategory =
  | "confirmed"
  | "suspicious"
  | "blocked"
  | "untestable"
  | "info";

export interface Finding {
  category: FindingCategory;
  title: string;
  detail: string;
}

export type MeasurementStatus = "pending" | "completed" | "failed";
export type RequestOutcome = "http" | "connection" | "blocked" | "tool" | "cancelled" | "context-closed";
export interface RequestRecord {
  pageId: string;
  width: number | null;
  stage: string;
  url: string;
  method: string;
  outcome: RequestOutcome;
  detail?: string;
  status?: number;
}
export interface ElementOverflow {
  selector: string;
  decorative: boolean;
  container: "clipped" | "local-scroll" | "viewport";
}
export interface FontEvidence {
  cssUsesTienne: boolean;
  loadedFaces: number;
  renderedTienne: boolean;
  renderedSamples: Array<{ selector: string; fonts: Array<{familyName: string; isCustomFont: boolean; glyphCount: number}> }>;
}
export interface ViewportMeasurement {
  width: number;
  status: MeasurementStatus;
  stage?: string;
  detail?: string;
  browserVersion?: string;
  seoDifferences?: string[];
  httpStatus?: number;
  finalUrl?: string;
}

export interface ViewportResult {
  width: number;
  documentWidth: number;
  horizontalOverflow: boolean;
  offenders: string[];
  overflowElements?: ElementOverflow[];
  tienne?: FontEvidence;
  firstScreen: string;
  fullPage: string;
}

export interface PageResult {
  id: string;
  name: string;
  language: Language;
  topic: string;
  requestedUrl: string;
  finalUrl: string | null;
  status: MeasurementStatus;
  httpStatus: number | null;
  redirectChain: RedirectHop[];
  sourceSeo: SeoData | null;
  renderedSeo: SeoData | null;
  seoDifferences: string[];
  findings: Finding[];
  viewports: ViewportResult[];
  screenshots: string[];
  measurements?: ViewportMeasurement[];
  requests?: RequestRecord[];
  independentHttp?: { status: number; finalUrl: string; seo: SeoData };
  screenshotChecks?: Array<{ path: string; status: "verified" | "missing" | "invalid" }>;
  openingFrames?: Array<{ path: string; elapsedMs: number | null; phase: "before-domcontentloaded" | "after-domcontentloaded" | "unknown" }>;
  svgErrors?: Array<{ width: number; kind: "undefined" | "NaN"; text: string; url?: string; line?: number }>;
  errors: {
    blockedRequests: Array<{
      url: string;
      method: string;
      reason: string;
    }>;
    failedRequests: Array<{ url: string; error: string }>;
    resourceErrors: Array<{
      url: string;
      status: number;
      type: string;
    }>;
    brokenImages: string[];
    console: Array<{ type: string; text: string }>;
    pageErrors: string[];
    webSockets: Array<{ url: string; status: "allowed" | "blocked" }>;
  };
  lcp: { valueMs: number | null; method: string };
  cls: { value: number | null; method: string };
  error: string | null;
}
