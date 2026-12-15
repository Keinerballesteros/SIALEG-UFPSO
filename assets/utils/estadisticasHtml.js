/**
 * Informe de estadísticas en un solo archivo HTML: se abre en cualquier navegador, sin internet ni sesión.
 * Los gráficos son SVG/CSS propios y cada uno trae su tabla.
 */
const COLOR = { casos: '#2a78d6', consultas: '#eb6834', otros: '#9ca3af' }
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']

const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c])
const fmt = n => new Intl.NumberFormat('es-CO').format(n ?? 0)
const pct = (v, t) => (t ? `${(Math.round((v / t) * 1000) / 10).toLocaleString('es-CO')}%` : '0%')
const mes = m => { const [a, n] = m.split('-'); return `${MESES[+n - 1]} ${a}` }

function tarjeta(titulo, datos, max = 10) {
  const todos = (datos ?? []).filter(d => d.valor > 0).map(d => ({ ...d, nombre: String(d.nombre).replace(/^\d\.\s/, '') }))
  if (!todos.length) return `<section class="tarjeta"><h3>${esc(titulo)}</h3><p class="vacio">Sin datos para los filtros seleccionados.</p></section>`
  const total = todos.reduce((s, d) => s + d.valor, 0)
  const lista = todos.length <= max ? todos : [...todos.slice(0, max - 1), { nombre: 'Otros', valor: todos.slice(max - 1).reduce((s, d) => s + d.valor, 0), otros: true }]
  const tope = Math.max(...lista.map(d => d.valor))
  return `<section class="tarjeta"><h3>${esc(titulo)}</h3>
<ul class="barras">${lista.map(d => `<li title="${esc(d.nombre)}: ${fmt(d.valor)} (${pct(d.valor, total)})"><span class="n">${esc(d.nombre)}</span><span class="pista"><i style="width:${Math.max(2, (d.valor / tope) * 100).toFixed(1)}%;background:${d.otros ? COLOR.otros : COLOR.casos}"></i></span><span class="v">${fmt(d.valor)} <small>${pct(d.valor, total)}</small></span></li>`).join('')}</ul>
<details><summary>Ver tabla</summary><table><thead><tr><th>Categoría</th><th class="num">Cantidad</th><th class="num">%</th></tr></thead><tbody>${todos.map(d => `<tr><td>${esc(d.nombre)}</td><td class="num">${fmt(d.valor)}</td><td class="num">${pct(d.valor, total)}</td></tr>`).join('')}<tr class="total"><td>Total</td><td class="num">${fmt(total)}</td><td class="num">100%</td></tr></tbody></table></details></section>`
}

function lineas(datos) {
  if (!datos?.length) return '<section class="tarjeta ancho"><h3>Casos radicados y consultas por mes</h3><p class="vacio">Sin datos para los filtros seleccionados.</p></section>'
  const W = 900, H = 280, m = { l: 40, r: 40, t: 16, b: 34 }
  const series = [['casos', 'Casos radicados'], ['consultas', 'Consultas']]
  const paso = Math.max(1, Math.ceil(Math.max(1, ...datos.flatMap(d => [d.casos, d.consultas])) / 4))
  const px = i => m.l + (datos.length === 1 ? (W - m.l - m.r) / 2 : (i * (W - m.l - m.r)) / (datos.length - 1))
  const py = v => m.t + (1 - v / (paso * 4)) * (H - m.t - m.b)
  const cada = Math.ceil(datos.length / 8)
  const mitad = datos.length > 1 ? (px(1) - px(0)) / 2 : (W - m.l - m.r) / 2
  return `<section class="tarjeta ancho"><h3>Casos radicados y consultas por mes</h3>
<p class="leyenda">${series.map(([k, n]) => `<span><i style="background:${COLOR[k]}"></i>${n}</span>`).join('')}</p>
<div class="grafico"><svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Casos radicados y consultas por mes">
${[0, 1, 2, 3, 4].map(k => `<line x1="${m.l}" x2="${W - m.r}" y1="${py(k * paso)}" y2="${py(k * paso)}" stroke="#e5e7eb"/><text x="${m.l - 8}" y="${py(k * paso) + 4}" text-anchor="end">${k * paso}</text>`).join('')}
${datos.map((d, i) => (i % cada === 0 ? `<text x="${px(i)}" y="${H - 10}" text-anchor="middle">${mes(d.mes)}</text>` : '')).join('')}
${series.map(([k]) => `<polyline fill="none" stroke="${COLOR[k]}" stroke-width="2" stroke-linejoin="round" points="${datos.map((d, i) => `${px(i)},${py(d[k])}`).join(' ')}"/>${datos.map((d, i) => `<circle cx="${px(i)}" cy="${py(d[k])}" r="4" fill="${COLOR[k]}" stroke="#fff" stroke-width="2"/>`).join('')}`).join('')}
${datos.map((d, i) => `<g class="col" data-t="${esc(`${mes(d.mes)}|Casos radicados: ${fmt(d.casos)}|Consultas: ${fmt(d.consultas)}`)}" data-x="${(px(i) / W) * 100}"><rect x="${px(i) - mitad}" y="${m.t}" width="${mitad * 2}" height="${H - m.t - m.b}" fill="transparent"/><line class="guia" x1="${px(i)}" x2="${px(i)}" y1="${m.t}" y2="${H - m.b}" stroke="#9ca3af" stroke-dasharray="3 3"/></g>`).join('')}
</svg><div class="globo" hidden></div></div>
<details><summary>Ver tabla</summary><table><thead><tr><th>Mes</th><th class="num">Casos radicados</th><th class="num">Consultas</th></tr></thead><tbody>${datos.map(d => `<tr><td>${mes(d.mes)}</td><td class="num">${fmt(d.casos)}</td><td class="num">${fmt(d.consultas)}</td></tr>`).join('')}</tbody></table></details></section>`
}

function porEstudiante(filas, areas) {
  if (!filas?.length) return '<section class="tarjeta ancho"><h3>Casos activos de cada estudiante por área</h3><p class="vacio">No hay casos activos asignados con estos filtros.</p></section>'
  const est = [...new Map(filas.map(x => [x.id, x])).values()].map(e => {
    const n = Object.fromEntries(filas.filter(x => x.id === e.id).map(x => [x.area, Number(x.casos)]))
    return { ...e, n, total: Object.values(n).reduce((a, b) => a + b, 0) }
  }).sort((a, b) => b.total - a.total || a.nombre.localeCompare(b.nombre))
  return `<section class="tarjeta ancho"><h3>Casos activos de cada estudiante por área</h3><div class="desliza"><table><thead><tr><th>Estudiante</th>${areas.map(a => `<th class="num">${esc(a.nombre)}</th>`).join('')}<th class="num">Total</th></tr></thead><tbody>${est.map(e => `<tr><td>${esc(e.nombre)} <small>${esc(e.codigo)}</small></td>${areas.map(a => `<td class="num${e.n[a.id] ? '' : ' cero'}">${e.n[a.id] ?? 0}</td>`).join('')}<td class="num"><b>${e.total}</b></td></tr>`).join('')}</tbody></table></div></section>`
}

const CSS = `
:root{color-scheme:light}*{box-sizing:border-box}html{scroll-behavior:smooth}
body{margin:0;background:#f7f7f7;color:#1f2937;font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
header{background:#e2001a;color:#fff;padding:18px 16px}header .c{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
header img{height:52px;background:#fff;border-radius:6px}header h1{margin:0;font-size:24px;line-height:1.2}header p{margin:2px 0 0;opacity:.92;font-size:14px}
.c{max-width:1200px;margin:0 auto}
nav{position:sticky;top:0;z-index:5;background:#fff;border-bottom:1px solid #e5e7eb;padding:0 16px;overflow-x:auto}nav .c{display:flex;gap:4px}
nav a{padding:12px;color:#374151;text-decoration:none;font-weight:600;font-size:14px;white-space:nowrap;border-bottom:2px solid transparent}nav a:hover,nav a:focus{color:#b3122a;border-color:#e2001a}
main{padding:20px 16px 40px}main>.c>h2{color:#b3122a;font-size:20px;margin:32px 0 12px;scroll-margin-top:60px}
.filtros{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 18px}.filtros span{background:#fff;border:1px solid #e5e7eb;border-radius:999px;padding:4px 12px;font-size:13px}
.kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
.kpi{background:#fff;border-radius:12px;padding:14px 16px;box-shadow:0 1px 2px rgba(0,0,0,.06)}.kpi b{display:block;font-size:28px;line-height:1.2;color:#111827}.kpi span{font-size:13px;color:#6b7280}.kpi small{display:block;color:#6b7280}
.rejilla{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,360px),1fr));gap:16px}
.tarjeta{background:#fff;border-radius:12px;padding:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);min-width:0;break-inside:avoid}.tarjeta.ancho{margin-top:16px}
h3{margin:0 0 14px;font-size:16px;color:#111827}
.barras{list-style:none;margin:0;padding:0;display:grid;gap:8px}.barras li{display:grid;grid-template-columns:minmax(80px,38%) 1fr auto;gap:10px;align-items:center;font-size:14px}
.barras .n{overflow-wrap:anywhere;color:#374151}.pista{height:16px;background:#f3f4f6;border-radius:0 4px 4px 0;overflow:hidden}.pista i{display:block;height:100%;border-radius:0 4px 4px 0}
.barras li:hover .pista i{filter:brightness(.88)}.v{font-weight:600;font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap}small{color:#6b7280;font-weight:400}
details{margin-top:12px}summary{cursor:pointer;color:#b3122a;font-weight:600;font-size:14px}
table{width:100%;border-collapse:collapse;margin-top:8px;font-size:14px}th{text-align:left;color:#6b7280;font-weight:600;border-bottom:1px solid #d1d5db;padding:6px 8px}td{border-bottom:1px solid #f0f0f0;padding:6px 8px}.num{text-align:right;font-variant-numeric:tabular-nums}.cero{color:#c4c8cf}.total td{font-weight:700;border-top:1px solid #d1d5db}
.desliza{overflow-x:auto}.leyenda{display:flex;gap:18px;margin:0 0 6px;font-size:14px}.leyenda i{display:inline-block;width:16px;height:3px;border-radius:2px;vertical-align:middle;margin-right:7px}
.grafico{position:relative}svg{width:100%;height:auto;display:block}svg text{font-size:12px;fill:#6b7280}.guia{opacity:0}.col:hover .guia,.col.on .guia{opacity:1}
.globo{position:absolute;top:6px;transform:translateX(-50%);background:#111827;color:#fff;font-size:13px;border-radius:8px;padding:8px 12px;pointer-events:none;white-space:nowrap}
.vacio{color:#9ca3af;text-align:center;padding:24px 0;margin:0}footer{color:#6b7280;font-size:13px;text-align:center;padding:0 16px 32px}
@media print{nav{display:none}body{background:#fff}.tarjeta,.kpi{box-shadow:none;border:1px solid #e5e7eb}details{display:none}header,.pista i,.leyenda i{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
`
// Globo con los valores del mes al pasar el cursor o tocar
const JS = `document.querySelectorAll('.grafico').forEach(function(g){var b=g.querySelector('.globo');g.querySelectorAll('.col').forEach(function(c){function ver(){b.textContent='';c.dataset.t.split('|').forEach(function(t,i){var d=document.createElement(i?'div':'b');d.textContent=t;b.appendChild(d)});b.style.left=Math.min(88,Math.max(12,c.dataset.x))+'%';b.hidden=false}c.addEventListener('mouseenter',ver);c.addEventListener('click',ver);c.addEventListener('mouseleave',function(){b.hidden=true})})})`

/**
 * @param d respuesta de /api/estadisticas
 * @param filtros textos de los filtros aplicados
 * @param areas catálogo de áreas
 * @param logo data URI del logo (opcional)
 */
export function estadisticasHtml(d, { filtros = [], areas = [], logo = '', generado = new Date() } = {}) {
  const k = d.indicadores
  const kpis = [
    ['Casos', fmt(k.casos), `${fmt(k.enTramite)} en trámite · ${fmt(k.suspendidos)} suspendidos · ${fmt(k.cerrados)} cerrados`],
    ['Consultas', fmt(k.consultas), 'Atenciones que no se convirtieron en caso'],
    ['Personas atendidas', fmt(k.solicitantes), 'Solicitantes distintos'],
    ['Tiempo promedio de cierre', k.diasCierre !== null ? `${fmt(k.diasCierre)} días` : '—', 'Desde la radicación hasta el cierre'],
    ['Conciliaciones', fmt(k.conciliaciones), k.conciliaciones ? `${pct(k.acuerdos, k.conciliaciones)} con acuerdo` : 'Sin conciliaciones'],
    ['Audiencias', fmt(k.audiencias), `${fmt(k.audienciasProximas)} próximas`],
    ['Actuaciones', fmt(k.actuaciones), `${fmt(k.actuacionesPendientes)} pendientes de firma del asesor`],
    ['En revisión / en cierre', `${fmt(k.enRevision)} / ${fmt(k.enCierre)}`, 'Entrevistas y cierres por aprobar'],
  ]
  const fecha = generado.toLocaleString('es-CO', { dateStyle: 'long', timeStyle: 'short' })
  return `<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Estadísticas · Consultorio Jurídico UFPSO</title><style>${CSS}</style></head><body>
<header><div class="c">${logo ? `<img src="${esc(logo)}" alt="SIALEG">` : ''}<div><h1>Estadísticas del Consultorio Jurídico</h1><p>Universidad Francisco de Paula Santander Ocaña · Generado el ${esc(fecha)}</p></div></div></header>
<nav aria-label="Secciones"><div class="c"><a href="#resumen">Resumen</a><a href="#casos">Casos</a><a href="#poblacion">Población atendida</a><a href="#carga">Carga de trabajo</a></div></nav>
<main><div class="c">
<h2 id="resumen">Resumen</h2>
<p class="filtros">${(filtros.length ? filtros : ['Todos los registros']).map(f => `<span>${esc(f)}</span>`).join('')}</p>
<div class="kpis">${kpis.map(([t, v, s]) => `<div class="kpi"><span>${esc(t)}</span><b>${esc(v)}</b><small>${esc(s)}</small></div>`).join('')}</div>
${lineas(d.porMes)}
<h2 id="casos">Casos</h2><div class="rejilla">${[['Casos por estado', d.casosPorEstado], ['Casos por área del derecho', d.casosPorArea], ['Consultas por área del derecho', d.consultasPorArea], ['Tipos de proceso judicial', d.tiposProceso], ['Resultado de las conciliaciones', d.conciliaciones], ['Audiencias por estado', d.audienciasPorEstado]].map(([t, x]) => tarjeta(t, x)).join('')}</div>
<h2 id="poblacion">Población atendida</h2><div class="rejilla">${[['Sexo', d.sexo], ['Rango de edad', d.edad], ['Estrato socioeconómico', d.estrato], ['Municipio de residencia', d.municipios], ['Nacionalidad', d.nacionalidad], ['Nivel de estudios', d.estudios], ['Ocupación', d.ocupacion], ['Población en condición de vulnerabilidad', d.vulnerabilidad]].map(([t, x]) => tarjeta(t, x)).join('')}</div>
<h2 id="carga">Carga de trabajo</h2><div class="rejilla">${tarjeta('Casos por practicante', d.porPracticante, 12)}${tarjeta('Casos por asesor(a)', d.porAsesor, 12)}</div>
${porEstudiante(d.practicanteArea, areas)}
</div></main>
<footer>Informe generado por SIALEG. Los casos se filtran por su fecha de radicación y las consultas por su fecha de registro.</footer>
<script>${JS}</script></body></html>`
}
