import { readFile } from "node:fs/promises";
import { isAbsolute, relative, resolve } from "node:path";
import pngjs from "pngjs";

export async function inspectScreenshot(directory: string, path: string) {
  const file = resolve(directory, path);
  const fromDirectory = relative(directory, file);
  if (isAbsolute(fromDirectory) || fromDirectory.split(/[\\/]/)[0] === "..") {
    return {path, status: "invalid"} as const;
  }
  try {
    const bytes = await readFile(file);
    const image = pngjs.PNG.sync.read(bytes, {checkCRC: true});
    return {path, status: image.width > 0 && image.height > 0 ? "verified" : "invalid"} as const;
  } catch (error) {
    return {path, status: (error as NodeJS.ErrnoException).code === "ENOENT" ? "missing" : "invalid"} as const;
  }
}
