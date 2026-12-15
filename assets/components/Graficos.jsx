import { useMemo, useState } from 'react'

/**
 * Gráficos SVG livianos para el módulo de estadísticas.
 * Paleta categórica validada (orden fijo, nunca se rota); "Otros" siempre en gris.
 */
export const PALETA = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#6250d6', '#e34948']
const OTROS = '#9ca3af'
const fmt = n => new Intl.NumberFormat('es-CO').format(n)
const pct = (v, t) => (t ? `${Math.round((v / t) * 1000) / 10}%` : '0%')

/** Deja las primeras (max - 1) categorías y agrupa el resto en "Otros" */
export function agrupar(datos, max = 6) {
  if (datos.length <= max) return datos
  const resto = datos.slice(max - 1).reduce((s, d) => s + d.valor, 0)
  return [...datos.slice(0, max - 1), { nombre: 'Otros', valor: resto, otros: true }]
}

function Tooltip({ x, y, children }) {
  return (
    <div className="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg bg-gray-900 text-white text-xs px-3 py-2 shadow-lg whitespace-nowrap" style={{ left: x, top: y - 8 }}>
      {children}
    </div>
  )
}

// ---------------- Dona ----------------
export function Dona({ datos, unidad = '' }) {
  const lista = useMemo(() => agrupar(datos.filter(d => d.valor > 0), 6), [datos])
  const total = lista.reduce((s, d) => s + d.valor, 0)
  const [activo, setActivo] = useState(null)
  const [pos, setPos] = useState({ x: 0, y: 0 })
  if (!total) return <SinDatos />

  const R = 80, r = 50, C = 100
  let angulo = -Math.PI / 2
  const arcos = lista.map((d, i) => {
    const a = (d.valor / total) * Math.PI * 2
    const ini = angulo
    angulo += a
    const fin = angulo
    const largo = a > Math.PI ? 1 : 0
    const p = (rad, ang) => [C + rad * Math.cos(ang), C + rad * Math.sin(ang)]
    const [x1, y1] = p(R, ini), [x2, y2] = p(R, fin), [x3, y3] = p(r, fin), [x4, y4] = p(r, ini)
    // Un solo segmento: círculo completo
    const d360 = lista.length === 1
      ? `M ${C} ${C - R} A ${R} ${R} 0 1 1 ${C - 0.01} ${C - R} L ${C - 0.01} ${C - r} A ${r} ${r} 0 1 0 ${C} ${C - r} Z`
      : `M ${x1} ${y1} A ${R} ${R} 0 ${largo} 1 ${x2} ${y2} L ${x3} ${y3} A ${r} ${r} 0 ${largo} 0 ${x4} ${y4} Z`
    return { ...d, path: d360, color: d.otros ? OTROS : PALETA[i % PALETA.length] }
  })
  const sel = activo !== null ? arcos[activo] : null

  return (
    <div className="flex flex-col sm:flex-row items-center gap-5">
      <div className="relative shrink-0" onMouseLeave={() => setActivo(null)}>
        <svg viewBox="0 0 200 200" className="w-44 h-44" role="img" aria-label={`Gráfico circular: ${lista.map(d => `${d.nombre} ${d.valor}`).join(', ')}`}>
          {arcos.map((a, i) => (
            <path key={a.nombre} d={a.path} fill={a.color} stroke="#ffffff" strokeWidth="2"
              opacity={activo === null || activo === i ? 1 : 0.35} className="cursor-pointer transition-opacity"
              onMouseMove={e => { const b = e.currentTarget.ownerSVGElement.getBoundingClientRect(); setPos({ x: e.clientX - b.left, y: e.clientY - b.top }); setActivo(i) }} />
          ))}
          <text x="100" y="96" textAnchor="middle" className="fill-gray-900" style={{ fontSize: 26, fontWeight: 700 }}>{fmt(sel ? sel.valor : total)}</text>
          <text x="100" y="118" textAnchor="middle" className="fill-gray-500" style={{ fontSize: 11 }}>{sel ? pct(sel.valor, total) : `total${unidad ? ' ' + unidad : ''}`}</text>
        </svg>
        {sel && <Tooltip x={pos.x} y={pos.y}><b>{sel.nombre}</b>: {fmt(sel.valor)} ({pct(sel.valor, total)})</Tooltip>}
      </div>
      <ul className="w-full space-y-1.5 text-sm">
        {arcos.map((a, i) => (
          <li key={a.nombre} onMouseEnter={() => setActivo(i)} onMouseLeave={() => setActivo(null)}
            className={`flex items-center gap-2 rounded px-1 ${activo === i ? 'bg-gray-50' : ''}`}>
            <span className="w-3 h-3 rounded-sm shrink-0" style={{ backgroundColor: a.color }} />
            <span className="flex-1 text-gray-700 truncate">{a.nombre}</span>
            <span className="font-semibold text-gray-900 tabular-nums">{fmt(a.valor)}</span>
            <span className="w-12 text-right text-gray-500 tabular-nums">{pct(a.valor, total)}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}

// ---------------- Barras horizontales (una sola serie: un color) ----------------
export function Barras({ datos, color = PALETA[0], max = 10 }) {
  const lista = useMemo(() => agrupar(datos.filter(d => d.valor > 0), max), [datos, max])
  const tope = Math.max(...lista.map(d => d.valor), 0)
  const total = lista.reduce((s, d) => s + d.valor, 0)
  const [activo, setActivo] = useState(null)
  if (!tope) return <SinDatos />
  return (
    <ul className="space-y-2" role="list">
      {lista.map((d, i) => (
        <li key={d.nombre} className="grid grid-cols-[minmax(6rem,11rem)_1fr_auto] items-center gap-3 text-sm"
          onMouseEnter={() => setActivo(i)} onMouseLeave={() => setActivo(null)} title={`${d.nombre}: ${fmt(d.valor)} (${pct(d.valor, total)})`}>
          <span className="text-gray-700 truncate">{d.nombre}</span>
          <span className="h-5 bg-gray-100 rounded-r-md overflow-hidden">
            <span className="block h-full rounded-r-md transition-all"
              style={{ width: `${Math.max(2, (d.valor / tope) * 100)}%`, backgroundColor: d.otros ? OTROS : color, opacity: activo === null || activo === i ? 1 : 0.45 }} />
          </span>
          <span className="font-semibold text-gray-900 tabular-nums w-16 text-right">
            {fmt(d.valor)} {activo === i && <span className="font-normal text-gray-500 text-xs">{pct(d.valor, total)}</span>}
          </span>
        </li>
      ))}
    </ul>
  )
}

// ---------------- Líneas (varias series de la misma unidad, un solo eje) ----------------
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']
export const nombreMes = m => { const [y, mm] = m.split('-'); return `${MESES[+mm - 1]} ${y.slice(2)}` }

export function Lineas({ datos, series, x = 'mes', etiquetaX = nombreMes }) {
  const [activo, setActivo] = useState(null)
  if (!datos.length) return <SinDatos />
  const W = 640, H = 240, m = { l: 36, r: 16, t: 16, b: 32 }
  const tope = Math.max(1, ...datos.flatMap(d => series.map(s => d[s.clave])))
  const paso = Math.max(1, Math.ceil(tope / 4))
  const yMax = paso * 4
  const px = i => m.l + (datos.length === 1 ? (W - m.l - m.r) / 2 : (i * (W - m.l - m.r)) / (datos.length - 1))
  const py = v => m.t + (1 - v / yMax) * (H - m.t - m.b)
  const cada = Math.ceil(datos.length / 8)

  return (
    <div>
      <div className="flex flex-wrap gap-4 mb-2 text-sm">
        {series.map(s => (
          <span key={s.clave} className="flex items-center gap-2 text-gray-700"><span className="w-4 h-0.5 rounded" style={{ backgroundColor: s.color }} />{s.nombre}</span>
        ))}
      </div>
      <div className="relative">
        <svg viewBox={`0 0 ${W} ${H}`} className="w-full h-auto" role="img"
          aria-label={`Gráfico de líneas: ${series.map(s => s.nombre).join(' y ')} por mes`}
          onMouseLeave={() => setActivo(null)}
          onMouseMove={e => {
            const b = e.currentTarget.getBoundingClientRect()
            const xs = ((e.clientX - b.left) / b.width) * W
            let mejor = 0
            datos.forEach((_, i) => { if (Math.abs(px(i) - xs) < Math.abs(px(mejor) - xs)) mejor = i })
            setActivo(mejor)
          }}>
          {[0, 1, 2, 3, 4].map(k => (
            <g key={k}>
              <line x1={m.l} x2={W - m.r} y1={py(k * paso)} y2={py(k * paso)} stroke="#e5e7eb" strokeWidth="1" />
              <text x={m.l - 8} y={py(k * paso) + 4} textAnchor="end" className="fill-gray-500" style={{ fontSize: 11 }}>{k * paso}</text>
            </g>
          ))}
          {datos.map((d, i) => i % cada === 0 && (
            <text key={d[x]} x={px(i)} y={H - 10} textAnchor="middle" className="fill-gray-500" style={{ fontSize: 11 }}>{etiquetaX(d[x])}</text>
          ))}
          {activo !== null && <line x1={px(activo)} x2={px(activo)} y1={m.t} y2={H - m.b} stroke="#9ca3af" strokeDasharray="3 3" />}
          {series.map(s => (
            <g key={s.clave}>
              <polyline fill="none" stroke={s.color} strokeWidth="2" strokeLinejoin="round" strokeLinecap="round"
                points={datos.map((d, i) => `${px(i)},${py(d[s.clave])}`).join(' ')} />
              {datos.map((d, i) => (
                <circle key={i} cx={px(i)} cy={py(d[s.clave])} r={activo === i ? 5 : 4} fill={s.color} stroke="#ffffff" strokeWidth="2" />
              ))}
            </g>
          ))}
        </svg>
        {activo !== null && (
          <Tooltip x={`${(px(activo) / W) * 100}%`} y={20}>
            <b>{etiquetaX(datos[activo][x])}</b>
            {series.map(s => <div key={s.clave}>{s.nombre}: {fmt(datos[activo][s.clave])}</div>)}
          </Tooltip>
        )}
      </div>
    </div>
  )
}

/** Vista de tabla de cualquier conjunto (accesible y exportable) */
export function TablaDatos({ datos, columnas }) {
  const total = columnas.length === 2 ? datos.reduce((s, d) => s + d.valor, 0) : null
  return (
    <div className="overflow-x-auto">
      <table className="w-full text-sm">
        <thead><tr className="text-left text-gray-500 border-b">{columnas.map(c => <th key={c.campo} className="py-2 pr-4 font-semibold">{c.titulo}</th>)}{total !== null && <th className="py-2 text-right font-semibold">%</th>}</tr></thead>
        <tbody>
          {datos.map((d, i) => (
            <tr key={i} className="border-b border-gray-100 last:border-0">
              {columnas.map(c => <td key={c.campo} className={`py-1.5 pr-4 ${typeof d[c.campo] === 'number' ? 'tabular-nums font-semibold' : 'text-gray-700'}`}>{c.formato ? c.formato(d[c.campo]) : d[c.campo]}</td>)}
              {total !== null && <td className="py-1.5 text-right text-gray-500 tabular-nums">{pct(d.valor, total)}</td>}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

export function SinDatos() {
  return <p className="text-sm text-gray-400 text-center py-10">Sin datos para los filtros seleccionados.</p>
}
