// Operación en vivo: el personal de apoyo de cada cargo sale en la ciudad según su última acción.
// Ejecutar: node --test app/Modulos/Indega/Pruebas/js/envivo-cargos.test.cjs
'use strict';
const { test } = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs"), path = require("node:path");

/** panel-envivo-modelo.js es un script del navegador que cuelga IDG.Vivo de window. */
function cargarVivo() {
  const IDG = { esc: String };
  new Function("window", fs.readFileSync(path.join(__dirname, "../../Frontend/Scripts/panel-envivo-modelo.js"), "utf8"))({ IDG });
  return IDG.Vivo;
}
const V = cargarVivo();
const ahora = Date.UTC(2026, 11, 12, 15, 0);
const zonas = ["AGUAS", "OFERTAS", "PET-GRANDE"].map((code, i) => ({ id: i + 1, code, name: code, sector: "A" }));
const persona = (id, rol) => ({ id, name: rol + " " + id, rol, color: "#123456" });
const accion = (texto, lugar, marbete, min) => ({ tipo: "x", texto, lugar, marbete, at: ahora - min * 60000 });

function modelo(apoyo, actividad, membretes = []) {
  return V.buildCityModel({ zones: zonas, armadores: [], apoyo, membretes, jornada: { activa: true, startedAt: ahora - 3600000 }, prioridades: {}, now: ahora, actividad });
}
const de = (m, id) => m.apoyo.find((a) => a.armador.id === id);

test("cada cargo de apoyo tiene nombre; el armador no es apoyo", () => {
  for (const rol of ["supervisor", "patinador", "montacarga", "contador", "auditor", "retornos"]) assert.ok(V.CARGOS[rol], rol);
  const m = modelo([persona(1, "armador"), persona(2, "contador")], {});
  assert.deepEqual(m.apoyo.map((a) => a.rol), ["contador"]);
});

test("el contador sale en la familia FAM-<familia> donde acaba de contar", () => {
  const m = modelo([persona(3, "contador")], { 3: { total: 4, acciones: [accion("Contó 160047 en FAM-PET-GRANDE", "FAM-PET-GRANDE", null, 2)] } });
  const a = de(m, 3);
  assert.equal(a.estado, "en_familia");
  assert.equal(a.zoneCode, "PET-GRANDE");
  assert.equal(a.total, 4);
  assert.match(a.texto, /hace 2 min/);
});

test("el auditor se ubica por la familia del marbete que auditó", () => {
  const m = modelo([persona(5, "auditor")], { 5: { total: 1, acciones: [accion("Auditó un pallet: bien", null, 99, 1)] } }, [{ id: 99, zonaCode: "OFERTAS", status: "completed" }]);
  assert.equal(de(m, 5).zoneCode, "OFERTAS");
});

test("si la última acción no es en una familia, está trabajando sin familia", () => {
  const m = modelo([persona(6, "retornos")], { 6: { total: 1, acciones: [accion("Clasificó 160047 como apto", "DEVOLUCION", null, 3)] } });
  assert.equal(de(m, 6).estado, "trabajando");
  assert.equal(de(m, 6).zoneCode, null);
});

test("sin acciones recientes vuelve a su puesto; sin acciones dice que no ha hecho nada", () => {
  const viejo = modelo([persona(7, "montacarga")], { 7: { total: 1, acciones: [accion("Llevó algo", "FAM-AGUAS", null, V.PRESENCIA_CARGO_MIN + 1)] } });
  assert.equal(de(viejo, 7).estado, "en_puesto");
  assert.equal(de(viejo, 7).zoneCode, null);
  const nada = modelo([persona(8, "montacarga")], {});
  assert.equal(de(nada, 8).estado, "en_puesto");
  assert.equal(de(nada, 8).texto, "Aún sin acciones en el turno");
});

test("un lugar que no es familia de la ciudad no la inventa", () => {
  const m = modelo([persona(9, "contador")], { 9: { total: 1, acciones: [accion("Contó", "R-01-02", null, 1)] } });
  assert.equal(de(m, 9).zoneCode, null);
});
