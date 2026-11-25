import test from "node:test";
import assert from "node:assert/strict";
import { readFile } from "node:fs/promises";
import { resolve } from "node:path";
import { fileURLToPath } from "node:url";

const root = resolve(fileURLToPath(new URL("..", import.meta.url)));

test("pilot envanterinde güvenli, benzersiz TR/EN pariteleri bulunur", async () => {
  const raw = await readFile(resolve(root, "inventory-pilot.json"), "utf8");
  const inventory = JSON.parse(raw) as {
    pages: Array<{
      id: string;
      language: string;
      topic: string;
      url: string;
    }>;
  };

  assert.equal(inventory.pages.length, 2);
  assert.equal(new Set(inventory.pages.map((page) => page.id)).size, 2);
  assert.equal(new Set(inventory.pages.map((page) => page.url)).size, 2);
  assert.deepEqual(
    new Set(inventory.pages.map((page) => page.language)),
    new Set(["tr", "en"]),
  );
  assert(inventory.pages.every((page) => /^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/.test(page.id)));
  assert(inventory.pages.every((page) => page.url.startsWith("https://hellomyturkiye.com/hmt-test/")));
  assert(inventory.pages.every((page) => !/tatil.?planlay/i.test(page.url)));
});

test("inventaire kimliği dosya yolu geçişi içermez", () => {
  for (const id of ["../escape", ".", "..", "x/y", "x\\y"]) {
    assert.equal(/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}$/.test(id), false);
  }
});
