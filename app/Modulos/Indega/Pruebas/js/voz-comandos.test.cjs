// Pruebas del intérprete de voz del armador (port de tests/voz-comandos.test.mjs de la app Indega).
// Ejecutar: node --test app/Modulos/Indega/Pruebas/js/voz-comandos.test.cjs
'use strict';
const { test } = require("node:test");
const assert = require("node:assert/strict");
const { paraVoz, descripcionCorta, porParecido, interpretar, numerosEnTexto, motivoPausa, codigoCoincide, deletrearCodigo, gramaticaVosk, FRASES, normalizar, nombreHablado, cantidadHablada } = cargar();

/** voz-comandos.js es un script del navegador (el package.json es «type: module»): se carga como CommonJS a mano. */
function cargar() {
  const fs = require("node:fs"), path = require("node:path");
  const m = { exports: {} };
  new Function("module", fs.readFileSync(path.join(__dirname, "../../Frontend/Scripts/voz-comandos.js"), "utf8"))(m);
  return m.exports;
}

const MOTIVOS = [
  { id: "bano", nombre: "Baño" },
  { id: "hidratacion", nombre: "Hidratación" },
  { id: "supervisor", nombre: "Llamado del supervisor" },
  { id: "pausa-activa", nombre: "Pausa activa" },
  { id: "equipo", nombre: "Falla de equipo / montacargas" },
];
const t = (s) => interpretar(s, { motivosPausa: MOTIVOS });

test("normaliza tildes, mayúsculas y signos", () => {
  assert.equal(normalizar("¡Siamo, Pausa BAÑO!"), "siamo pausa bano");
});

test("tomar el siguiente marbete", () => {
  for (const s of ["tomar siguiente", "Siamo, siguiente marbete", "dame el siguiente", "tomar el siguiente marbete", "oye siamo tomar otro"]) {
    assert.equal(t(s).tipo, "tomar", s);
  }
});

test("producto listo (y errores típicos del reconocimiento)", () => {
  for (const s of ["listo", "Lista", "producto listo", "siguiente producto", "hecho", "siamo listo", "listó"]) {
    assert.equal(t(s).tipo, "listo", s);
  }
});

test("listo con código dicho cifra por cifra o completo", () => {
  assert.deepEqual(t("producto uno tres cinco siete cinco nueve listo"), { tipo: "listo", codigo: "135759" });
  assert.deepEqual(t("ciento treinta y cinco mil setecientos cincuenta y nueve listo"), { tipo: "listo", codigo: "135759" });
  assert.deepEqual(t("759 listo"), { tipo: "listo", codigo: "759" });
});

test("incidencias con motivo", () => {
  assert.deepEqual(t("reportar incidencia faltante").motivo, "faltante");
  assert.equal(t("incidencia producto dañado").motivo, "danado");
  assert.equal(t("novedad etiqueta ilegible").motivo, "etiqueta");
  assert.equal(t("reportar incidencia ubicación equivocada").motivo, "ubicacion");
  assert.equal(t("incidencia cantidad incompleta").motivo, "cantidad");
  assert.equal(t("reportar incidencia").motivo, null);
  // Decir el motivo directamente también es una incidencia.
  assert.equal(t("faltante").tipo, "incidencia");
  assert.equal(t("está roto").motivo, "danado");
});

test("pausas con motivo configurado", () => {
  assert.deepEqual(t("pausa baño"), { tipo: "pausa", motivoId: "bano", dicho: "pausa bano" });
  assert.equal(t("pausa hidratación").motivoId, "hidratacion");
  assert.equal(t("voy a tomar agua").motivoId, "hidratacion");
  assert.equal(t("pausa me llamó el supervisor").motivoId, "supervisor");
  assert.equal(t("pausa activa").motivoId, "pausa-activa");
  assert.equal(t("pausa falla del montacargas").motivoId, "equipo");
  assert.equal(t("pausa").motivoId, null);
});

test("reanudar, terminar y preguntas", () => {
  for (const s of ["reanudar", "ya volví", "continuar", "fin de pausa", "terminé la pausa"]) assert.equal(t(s).tipo, "reanudar", s);
  for (const s of ["terminar marbete", "terminé", "marbete terminado", "finalizar"]) assert.equal(t(s).tipo, "terminar", s);
  assert.equal(t("¿qué sigue?").tipo, "que_sigue");
  assert.equal(t("¿cuánto llevo?").tipo, "cuanto_llevo");
  assert.equal(t("¿cuánto me falta?").tipo, "cuanto_llevo");
  assert.equal(t("repite").tipo, "repetir");
  assert.equal(t("ayuda").tipo, "ayuda");
  assert.equal(t("cancelar").tipo, "cancelar");
});

test("lo que no es un comando no se ejecuta", () => {
  for (const s of ["", "hola cómo estás", "el partido de ayer"]) assert.equal(t(s).tipo, "no_entendido", s);
});

test("usa la primera alternativa que se entiende", () => {
  assert.equal(interpretar(["hola fresco", "pausa baño"], { motivosPausa: MOTIVOS }).tipo, "pausa");
});

test("números hablados", () => {
  assert.deepEqual(numerosEnTexto("uno tres cinco"), ["135"]);
  assert.deepEqual(numerosEnTexto("veintidos mil cuatrocientos"), ["22400"]);
  assert.deepEqual(numerosEnTexto("camion dos dos uno cinco cero"), ["22150"]);
});

test("motivo de pausa sin lista configurada", () => {
  assert.equal(motivoPausa("pausa bano", []), null);
});

test("el código dicho debe coincidir con el producto", () => {
  assert.ok(codigoCoincide("135759", "135759"));
  assert.ok(codigoCoincide("759", "135759"));
  assert.ok(!codigoCoincide("758", "135759"));
  assert.ok(!codigoCoincide("59", "135759"));
});

test("frases para leer en voz alta", () => {
  assert.equal(deletrearCodigo("135759"), "1 3 5, 7 5 9");
  assert.match(FRASES.productoListo("135759", 6), /Quedan 6/);
  assert.match(FRASES.productoListo("135759", 0), /ya terminé/);
  assert.match(FRASES.marbeteTomado("M-R01-009", 44, 7, 22), /44 unidades, 7 productos.*22 minutos/);
  assert.match(FRASES.terminado(20, 110), /20 minutos.*110 por ciento/);
  assert.doesNotMatch(FRASES.terminado(0.2, 8800), /por ciento/);
  assert.match(FRASES.productoListo("1", 1), /Queda 1\./);
});

test("gramática cerrada para reconocimiento sin internet", () => {
  const g = gramaticaVosk(MOTIVOS);
  assert.ok(g.includes("tomar siguiente") && g.includes("pausa baño") && g.includes("pausa bano"));
  assert.ok(g.includes("ya termine cual sigue") && g.includes("todo listo"));
  // Todas las frases de la gramática se entienden.
  for (const f of g.filter((x) => !/^(cero|uno|dos|tres|cuatro|cinco|seis|siete|ocho|nueve|pausa|incidencia|reportar incidencia|falta|no hay)$/.test(x))) {
    assert.notEqual(t(f).tipo, "no_entendido", f);
  }
  assert.equal(new Set(g).size, g.length);
});

test("los nombres en mayúsculas no se deletrean", () => {
  assert.equal(paraVoz("Lo hizo JORGE PEÑA."), "Lo hizo Jorge Peña.");
  assert.equal(paraVoz("Camión 22150 es CRÍTICO"), "Camión 22150 es Crítico");
  assert.equal(paraVoz("COCA COLA S/AZ 20Oz PET(15)KZ"), "Coca Cola S/Az 20Oz Pet(15)Kz");
  // Códigos con números se dejan igual.
  assert.equal(paraVoz("Marbete M-R01-009 en R01"), "Marbete M-R01-009 en R01");
});

test("activación con «hola Siamo» y lo que entiende el reconocimiento", () => {
  for (const s of ["hola siamo", "Hola Siamo", "siamo", "hola si amo", "oye sí amo", "ok siam", "eh hola siamo", "hola simo", "buenos días siamo", "hola ciamo", "hola y amo"]) {
    assert.equal(t(s).tipo, "activacion", s);
  }
  assert.equal(t("hola si amo listo").tipo, "listo");
  assert.equal(t("oye siamo pausa baño").motivoId, "bano");
  assert.equal(t("hola siamo cuánto llevo").tipo, "cuanto_llevo");
  // «hola» solo no es activación.
  assert.equal(t("hola").tipo, "no_entendido");
});

test("frases naturales: terminar y preguntar el siguiente", () => {
  assert.deepEqual(t("hola siamo ya terminé"), { tipo: "terminar" });
  assert.deepEqual(t("hola siamo ya terminé cuál es el siguiente"), { tipo: "terminar", luego: "que_sigue" });
  assert.deepEqual(t("ya acabé, qué sigue"), { tipo: "terminar", luego: "que_sigue" });
  assert.deepEqual(t("siamo terminé dame otro"), { tipo: "terminar", luego: "tomar" });
  assert.deepEqual(t("hola si amo ya terminé y voy por el siguiente"), { tipo: "terminar", luego: "tomar" });
  assert.equal(t("hola siamo cuál es el siguiente").tipo, "que_sigue");
  assert.equal(t("y ahora qué").tipo, "que_sigue");
  assert.equal(t("terminé la pausa").tipo, "reanudar");
  assert.equal(t("ya quedó el marbete").tipo, "terminar");
});

test("con varias alternativas gana el comando sobre la sola activación", () => {
  assert.equal(interpretar(["hola siamo", "hola siamo listo"], { motivosPausa: MOTIVOS }).tipo, "listo");
});

test("la activación no se confunde con frases normales", () => {
  assert.equal(t("sí señor").tipo, "no_entendido");
  assert.equal(t("hola cómo está").tipo, "no_entendido");
  assert.equal(t("listo").tipo, "listo"); // sin activación también sirve (botón del auricular)
});

test("más formas de decir que terminó", () => {
  for (const s of ["todo listo", "ya está todo", "listo todo", "bueno de todo", "ya todo", "ya lo terminé", "hola siamo todo listo"]) {
    assert.equal(t(s).tipo, "terminar", s);
  }
  for (const s of ["ya", "va", "dale", "bueno ya"]) assert.equal(t(s).tipo, "listo", s);
});

test("errores del reconocimiento: se entiende por parecido", () => {
  assert.equal(t("ya te mine").tipo, "terminar");
  assert.equal(t("ya terminen").tipo, "terminar");
  assert.equal(t("que si gue").tipo, "que_sigue");
  assert.equal(t("cuanto yevo").tipo, "cuanto_llevo");
  assert.equal(porParecido("el partido de ayer"), null);
});

test("descripción corta para leer rápido", () => {
  assert.equal(descripcionCorta("COCA COLA S/AZ 20Oz PET(15)KZ"), "COCA COLA S/AZ 20Oz");
  assert.equal(descripcionCorta("DVFRESH CITRUS 188ML TRP(24)"), "DVFRESH CITRUS 188ML TRP");
});

test("la voz dice el producto y la cantidad, no el código", () => {
  assert.equal(nombreHablado("COCA-COLA 400ML PET  (12)"), "Coca-Cola 400 mililitros pet");
  assert.equal(nombreHablado("CCSO 1.5L NR PET (12)"), "Coca-Cola sabor original 1,5 litros pet");
  assert.equal(nombreHablado("COCA COLA SA 400ML PET(12)KZ"), "Coca-Cola sin azúcar 400 mililitros pet");
  assert.equal(nombreHablado("AGUA BRISA BOTELLON 5 GL TAPA VALVULA"), "Agua brisa botellón 5 galones");
  assert.equal(nombreHablado("BRISA PET 280 ml (24)SIN PRECIO"), "Brisa pet 280 mililitros");
  assert.equal(nombreHablado("COCA COLA 1.25LT RGB(12) Nvo"), "Coca-Cola 1,25 litros retornable");
  assert.equal(cantidadHablada(1), "1 caja");
  assert.equal(cantidadHablada(2, "MONSTER 473ML LAT(12) (+4 und)"), "2 cajas y 4 unidades");
  const f = FRASES.producto("160318", "COCA-COLA 400ML PET  (12)", 51, "Capa 1");
  assert.equal(f, "Coca-Cola 400 mililitros pet: 51 cajas. Capa 1.");
  assert.doesNotMatch(f, /1 6 0|160318/);
});
