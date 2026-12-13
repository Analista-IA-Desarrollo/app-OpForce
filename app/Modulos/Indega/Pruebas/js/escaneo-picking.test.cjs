// Pruebas del escaneo del producto en el picking (Frontend/Scripts/escaneo-picking.js).
// Ejecutar: node --test app/Modulos/Indega/Pruebas/js/escaneo-picking.test.cjs
'use strict';
const { test } = require("node:test");
const assert = require("node:assert/strict");
const E = cargar();

/** escaneo-picking.js es un script del navegador: se carga como CommonJS a mano. */
function cargar() {
  const fs = require("node:fs"), path = require("node:path");
  const m = { exports: {} };
  new Function("module", fs.readFileSync(path.join(__dirname, "../../Frontend/Scripts/escaneo-picking.js"), "utf8"))(m);
  return m.exports;
}

const EAN = "7501031311309";

test("el SKU coincide sin ceros a la izquierda ni espacios", () => {
  assert.equal(E.coincide("0120116", "120116", []), true);
  assert.equal(E.coincide(" 120116\n", "120116", []), true);
  assert.equal(E.coincide("120117", "120116", []), false);
});

test("el EAN del maestro coincide (también con ceros adelante: UPC-A y GTIN-14)", () => {
  assert.equal(E.coincide(EAN, "120116", [EAN]), true);
  assert.equal(E.coincide("0" + EAN, "120116", [EAN]), true);
  assert.equal(E.coincide("012345678905", "1", ["12345678905"]), true);
  assert.equal(E.coincide("7501031311316", "120116", [EAN]), false);
});

test("el código de la caja (DUN-14) del EAN coincide; con indicador 0 o 9 no", () => {
  assert.equal(E.coincide("17501031311306", "120116", [EAN]), true);
  assert.equal(E.coincide("37501031311300", "120116", [EAN]), true);
  assert.equal(E.coincide("97501031311303", "120116", [EAN]), false);
  assert.equal(E.coincide("17501031311406", "120116", [EAN]), false);
});

test("un QR de ubicación no es un producto", () => {
  assert.equal(E.esUbicacion("UBI:A-01-1-01"), true);
  assert.equal(E.coincide("UBI:120116", "120116", []), false);
});

test("vacío o raro no coincide", () => {
  assert.equal(E.coincide("", "120116", [EAN]), false);
  assert.equal(E.coincide(null, "120116", [EAN]), false);
  assert.equal(E.coincide("ABC", "", []), false);
  assert.equal(E.gtin("1234567"), null);
});

test("modo y exige: solo obligatorio, con EAN y sin escanear", () => {
  assert.equal(E.modo("raro"), "no");
  assert.equal(E.exige("obligatorio", { ean: [EAN] }), true);
  assert.equal(E.exige("obligatorio", { ean: [EAN], escaneadoAt: 1 }), false);
  assert.equal(E.exige("obligatorio", { ean: [] }), false);
  assert.equal(E.exige("opcional", { ean: [EAN] }), false);
});

test("buscar prefiere el pendiente", () => {
  const l = [
    { id: 1, codigo: "120116", ean: [EAN], listo: true },
    { id: 2, codigo: "120116", ean: [EAN], listo: false },
    { id: 3, codigo: "999", ean: [] },
  ];
  assert.equal(E.buscar(EAN, l, (p) => !p.listo).id, 2);
  assert.equal(E.buscar("999", l, (p) => !p.listo).id, 3);
  assert.equal(E.buscar("000", l), null);
});
