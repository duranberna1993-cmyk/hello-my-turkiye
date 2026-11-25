import { readdir, readFile, stat, writeFile } from "node:fs/promises";
import { basename, join, relative, resolve, sep } from "node:path";
import { deflateRawSync } from "node:zlib";

const CRC_TABLE = new Uint32Array(256);

for (let n = 0; n < 256; n++) {
  let c = n;
  for (let k = 0; k < 8; k++) {
    c = (c & 1) !== 0 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
  }
  CRC_TABLE[n] = c >>> 0;
}

function crc32(buffer: Buffer): number {
  let crc = 0xffffffff;
  for (const byte of buffer) {
    crc = CRC_TABLE[(crc ^ byte) & 0xff]! ^ (crc >>> 8);
  }
  return (crc ^ 0xffffffff) >>> 0;
}

function dosDateTime(date: Date): { date: number; time: number } {
  const year = Math.max(1980, date.getFullYear());
  return {
    date:
      ((year - 1980) << 9) |
      ((date.getMonth() + 1) << 5) |
      date.getDate(),
    time:
      (date.getHours() << 11) |
      (date.getMinutes() << 5) |
      Math.floor(date.getSeconds() / 2),
  };
}

function localHeader(
  name: Buffer,
  data: Buffer,
  crc: number,
  date: number,
  time: number,
): Buffer {
  const header = Buffer.alloc(30);
  header.writeUInt32LE(0x04034b50, 0);
  header.writeUInt16LE(20, 4);
  header.writeUInt16LE(0x0800, 6); // UTF-8
  header.writeUInt16LE(8, 8); // deflate
  header.writeUInt16LE(time, 10);
  header.writeUInt16LE(date, 12);
  header.writeUInt32LE(crc, 14);
  header.writeUInt32LE(data.length, 18);
  header.writeUInt32LE(0, 22); // set below to uncompressed size
  header.writeUInt16LE(name.length, 26);
  header.writeUInt16LE(0, 28);

  // Caller passes compressed data; set uncompressed size separately below.
  return header;
}

type ZipEntry = {
  name: Buffer;
  data: Buffer;
  rawSize: number;
  crc: number;
  date: number;
  time: number;
  offset: number;
};

function centralHeader(entry: ZipEntry): Buffer {
  const header = Buffer.alloc(46);
  header.writeUInt32LE(0x02014b50, 0);
  header.writeUInt16LE(20, 4);
  header.writeUInt16LE(20, 6);
  header.writeUInt16LE(0x0800, 8);
  header.writeUInt16LE(8, 10);
  header.writeUInt16LE(entry.time, 12);
  header.writeUInt16LE(entry.date, 14);
  header.writeUInt32LE(entry.crc, 16);
  header.writeUInt32LE(entry.data.length, 20);
  header.writeUInt32LE(entry.rawSize, 24);
  header.writeUInt16LE(entry.name.length, 28);
  header.writeUInt16LE(0, 30);
  header.writeUInt16LE(0, 32);
  header.writeUInt16LE(0, 34);
  header.writeUInt16LE(0, 36);
  header.writeUInt32LE(0, 38);
  header.writeUInt32LE(entry.offset, 42);
  return Buffer.concat([header, entry.name]);
}

function sanitizeRelPath(path: string): string {
  const normalized = path.split(sep).join("/");
  if (
    normalized.startsWith("/") ||
    normalized.split("/").some((part) => part === "..") ||
    normalized.includes("\0")
  ) {
    throw new Error(`ZIP path traversal engellendi: ${path}`);
  }
  return normalized;
}

async function listFiles(root: string): Promise<string[]> {
  const output: string[] = [];

  async function visit(directory: string): Promise<void> {
    const entries = await readdir(directory, { withFileTypes: true });

    for (const entry of entries) {
      const path = join(directory, entry.name);
      if (entry.isSymbolicLink()) {
        throw new Error(`Sembolik bağlantı ZIP'e eklenemez: ${path}`);
      }
      if (entry.isDirectory()) {
        await visit(path);
      } else if (entry.isFile()) {
        output.push(path);
      }
    }
  }

  await visit(root);
  return output;
}

/**
 * Üçüncü taraf paket gerektirmeyen ZIP üreticisi.
 * Yalnızca verilen tek bir tarama klasörünü arşivler; yol geçişi ve symlink
 * girdileri reddedilir.
 */
export async function createRunZip(
  runDirectory: string,
  outputFile?: string,
): Promise<string> {
  const root = resolve(runDirectory);
  const rootStat = await stat(root);
  if (!rootStat.isDirectory()) {
    throw new Error("ZIP kaynağı bir tarama klasörü olmalı.");
  }

  const destination =
    outputFile ??
    resolve(root, `${basename(root)}.zip`);

  const files = await listFiles(root);
  const entries: ZipEntry[] = [];
  const localParts: Buffer[] = [];
  let offset = 0;

  for (const file of files) {
    if (resolve(file) === resolve(destination)) continue;

    const relativeName = sanitizeRelPath(relative(root, file));
    const name = Buffer.from(relativeName, "utf8");
    const raw = await readFile(file);
    const compressed = deflateRawSync(raw, { level: 6 });
    const crc = crc32(raw);
    const stamp = dosDateTime((await stat(file)).mtime);

    const entry: ZipEntry = {
      name,
      data: compressed,
      rawSize: raw.length,
      crc,
      date: stamp.date,
      time: stamp.time,
      offset,
    };

    const header = localHeader(name, compressed, crc, stamp.date, stamp.time);
    header.writeUInt32LE(raw.length, 22);
    localParts.push(header, name, compressed);
    offset += header.length + name.length + compressed.length;
    entries.push(entry);
  }

  const centralOffset = offset;
  const centralParts = entries.map(centralHeader);
  const centralSize = centralParts.reduce(
    (sum, part) => sum + part.length,
    0,
  );

  const end = Buffer.alloc(22);
  end.writeUInt32LE(0x06054b50, 0);
  end.writeUInt16LE(0, 4);
  end.writeUInt16LE(0, 6);
  end.writeUInt16LE(entries.length, 8);
  end.writeUInt16LE(entries.length, 10);
  end.writeUInt32LE(centralSize, 12);
  end.writeUInt32LE(centralOffset, 16);
  end.writeUInt16LE(0, 20);

  await writeFile(destination, Buffer.concat([
    ...localParts,
    ...centralParts,
    end,
  ]));

  return destination;
}
