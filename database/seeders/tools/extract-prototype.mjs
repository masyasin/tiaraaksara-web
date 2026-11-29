#!/usr/bin/env node
/**
 * Ekstrak data prototipe v5.1 (`prototype/src/data/*.ts`) menjadi
 * `database/seeders/data/prototype.json` (T-014). Jalankan ulang setiap kali
 * prototipe berubah:
 *
 *   node database/seeders/tools/extract-prototype.mjs
 *
 * Berkas TS di-transpile dengan `typescript` (devDependency) lalu dievaluasi
 * di `vm` tanpa akses jaringan/berkas, sehingga tidak perlu menyalin manual.
 */
import fs from "node:fs";
import path from "node:path";
import vm from "node:vm";
import { fileURLToPath } from "node:url";
import ts from "typescript";

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), "../../..");
const dataDir = path.join(root, "prototype/src/data");
const photosDir = path.join(root, "prototype/src/assets/photos");
const outDir = path.join(root, "database/seeders/data");

function loadTs(file) {
  const source = fs.readFileSync(path.join(dataDir, file), "utf8");
  const js = ts.transpileModule(source, {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
    fileName: file,
  }).outputText;

  const module = { exports: {} };
  vm.runInNewContext(js, { module, exports: module.exports, require: () => ({}) }, { filename: file });

  return module.exports;
}

const units = loadTs("units.ts");
const site = loadTs("site.ts");

const photos = fs
  .readdirSync(photosDir)
  .filter((name) => /\.(webp|jpg|jpeg|png)$/i.test(name))
  .sort()
  .map((name) => ({
    key: name.replace(/\.\w+$/, ""),
    file: `photos/${name}`,
  }));

const payload = {
  generated_from: "prototype v5.1",
  units: units.units,
  portal_theme: units.portalTheme,
  site: {
    contact: site.contact,
    stats: site.stats,
    reasons: site.reasons,
    programs: site.programs,
    facilities: site.facilities,
    testimonials: site.testimonials,
    news: site.news,
    history: site.history,
  },
  photos,
};

fs.mkdirSync(outDir, { recursive: true });
fs.writeFileSync(path.join(outDir, "prototype.json"), `${JSON.stringify(payload, null, 2)}\n`);

console.log(
  `prototype.json: ${payload.units.length} unit, ${payload.photos.length} foto, ` +
    `${payload.site.facilities.length} fasilitas, ${payload.site.testimonials.length} testimoni.`,
);
