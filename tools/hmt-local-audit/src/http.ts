import {
  assertAllowedTestUrl,
  isAllowedTestUrl,
  isSameAuditPage,
} from "./safety.js";
import type { HttpResult, RedirectHop } from "./types.js";

const MAX_REDIRECTS = 5;
const MAX_BODY_BYTES = 5_000_000;

export async function fetchInitialHtml(url: string): Promise<HttpResult> {
  assertAllowedTestUrl(url);

  let current = url;
  const redirectChain: RedirectHop[] = [];

  for (let index = 0; index <= MAX_REDIRECTS; index++) {
    assertAllowedTestUrl(current);

    const response = await fetch(current, {
      method: "GET",
      redirect: "manual",
      signal: AbortSignal.timeout(30_000),
      headers: {
        "User-Agent": "HMT-Local-ReadOnly-Audit/1.0",
        Accept: "text/html",
      },
    });

    const headers = Object.fromEntries(response.headers.entries());
    const status = response.status;

    if ([301, 302, 303, 307, 308].includes(status)) {
      const location = response.headers.get("location");
      await response.body?.cancel();

      if (!location) {
        throw new Error(`HTTP ${status}: Location başlığı yok.`);
      }

      const next = new URL(location, current).href;

      if (!isAllowedTestUrl(next) || !isSameAuditPage(url, next)) {
        throw new Error(`Kapsam dışı yönlendirme engellendi: ${next}`);
      }

      redirectChain.push({
        from: current,
        status,
        location,
        to: next,
      });
      current = next;
      continue;
    }

    const reader = response.body?.getReader();
    const chunks: Uint8Array[] = [];
    let size = 0;

    if (reader) {
      while (true) {
        const part = await reader.read();
        if (part.done) break;

        size += part.value.length;
        if (size > MAX_BODY_BYTES) {
          await reader.cancel();
          throw new Error(`HTML ${MAX_BODY_BYTES} baytı aştı.`);
        }
        chunks.push(part.value);
      }
    }

    return {
      requestedUrl: url,
      finalUrl: current,
      status,
      redirectChain,
      headers,
      html: Buffer.concat(chunks).toString("utf8"),
    };
  }

  throw new Error(`Yönlendirme limiti (${MAX_REDIRECTS}) aşıldı.`);
}
