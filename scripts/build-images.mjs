#!/usr/bin/env node
// build-images.mjs
// Minimal, robust image builder: scans a source dir, emits webp/jpg at multiple widths.
// ENV overrides: SRC_DIR, OUT_DIR, WIDTHS, QUALITY, FORMAT (webp|jpeg), CONCURRENCY

import { glob } from "glob";
import fs from "fs-extra";
import path from "node:path";
import sharp from "sharp";
import os from "node:os";

// ----- Config -----
const ROOT = process.cwd();
const SRC_DIR = process.env.SRC_DIR || path.join(ROOT, "assets/images/originals");
const OUT_DIR = process.env.OUT_DIR || path.join(ROOT, "public/images/build");
const QUALITY = Number(process.env.QUALITY || 82);
const FORMAT = (process.env.FORMAT || "webp").toLowerCase(); // "webp" or "jpeg"
const WIDTHS = (process.env.WIDTHS || "480,768,1080,1600").split(",").map(w => Number(w.trim())).filter(Boolean);
const CONCURRENCY = Math.max(1, Number(process.env.CONCURRENCY || os.cpus().length));

const SUPPORTED_INPUTS = [".jpg", ".jpeg", ".png", ".webp", ".tiff", ".gif", ".avif"];

// ----- Helpers -----
const timer = (label) => {
  const start = Date.now();
  return () => console.log(`${label} in ${((Date.now() - start) / 1000).toFixed(2)}s`);
};

async function processOne(file) {
  const rel = path.relative(SRC_DIR, file);
  const ext = path.extname(rel).toLowerCase();
  const base = rel.slice(0, -ext.length);

  // Skip unsupported
  if (!SUPPORTED_INPUTS.includes(ext)) return { skipped: true };

  // Ensure output base dir
  const outBaseDir = path.join(OUT_DIR, path.dirname(rel));
  await fs.mkdirp(outBaseDir);

  // Load once
  const input = sharp(file).rotate(); // auto-orient

  // For each width emit one file
  for (const w of WIDTHS) {
    const pipeline = input.clone().resize({ width: w, withoutEnlargement: true });
    const outPath = path.join(outBaseDir, `${path.basename(base)}-${w}.${FORMAT === "jpeg" ? "jpg" : "webp"}`);

    if (FORMAT === "jpeg") {
      await pipeline.jpeg({ quality: QUALITY, mozjpeg: true }).toFile(outPath);
    } else {
      await pipeline.webp({ quality: QUALITY }).toFile(outPath);
    }
    // console.log(`→ ${outPath}`);
  }
  return { ok: true };
}

async function main() {
  const stop = timer("Done");
  console.log(`Source: ${SRC_DIR}`);
  console.log(`Output: ${OUT_DIR}`);
  console.log(`Widths: ${WIDTHS.join(", ")} | Format: ${FORMAT} | Quality: ${QUALITY} | Concurrency: ${CONCURRENCY}`);

  await fs.mkdirp(OUT_DIR);

  const files = await glob("**/*", { cwd: SRC_DIR, dot: false, absolute: true, nodir: true });
  if (!files.length) {
    console.warn("No source images found. Put files under:", SRC_DIR);
    return;
  }

  // Simple concurrency control
  let idx = 0, ok = 0, skipped = 0, fail = 0;
  const workers = Array.from({ length: CONCURRENCY }).map(async () => {
    while (idx < files.length) {
      const file = files[idx++];
      try {
        const res = await processOne(file);
        if (res?.skipped) skipped++;
        else ok++;
      } catch (e) {
        fail++;
        console.error("FAIL:", file, e?.message || e);
      }
    }
  });
  await Promise.all(workers);

  console.log(`Summary: ok=${ok}, skipped=${skipped}, fail=${fail}, total=${files.length}`);
  stop();
}

main().catch(err => {
  console.error(err);
  process.exit(1);
});
