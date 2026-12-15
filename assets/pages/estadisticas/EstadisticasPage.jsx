import { useState } from 'react'
import logoSialeg from '../../images/logoSIALEG.png'
import { estadisticasHtml } from '../../utils/estadisticasHtml'
import { Barras, Dona, Lineas, PALETA, TablaDatos, nombreMes } from '../../components/Graficos'
import { Alerta, Boton, Cargando, Icono, Tarjeta, TituloPagina } from '../../components/ui'
import { useCatalogos, useDatos } from '../../hooks/useDatos'

const sinOrden = lista => (lista ?? []).map(d => ({ ...d, nombre: String(d.nombre).replace(/^\d\.\s/, '') }))
const fmt = n => new Intl.NumberFormat('es-CO').format(n ?? 0)

/** Atajos de periodo */
function rango(tipo) {
  const hoy = new Date()
  const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  if (tipo === 'mes') return [iso(new Date(hoy.getFullYear(), hoy.getMonth(), 1)), iso(hoy)]
  if (tipo === 'semestre') return [iso(new Date(hoy.getFullYear(), hoy.getMonth() < 6 ? 0 : 6, 1)), iso(hoy)]
  if (tipo === 'anio') return [iso(new Date(hoy.getFullYear(), 0, 1)), iso(hoy)]
  return ['', '']
}

function Indicador({ titulo, valor, detalle, icono }) {
  return (
    <div className="bg-white rounded-xl shadow-sm p-4 flex items-start gap-3">
      <span className="w-10 h-10 rounded-full bg-red-50 text-sialeg grid place-items-center shrink-0"><Icono nombre={icono} /></span>
      <div className="min-w-0">
        <p className="text-xs text-gray-500">{titulo}</p>
        <p className="text-2xl font-bold text-gray-900 tabular-nums">{valor}</p>
        {detalle && <p className="text-xs text-gray-500 mt-0.5">{detalle}</p>}
      </div>
    </div>
  )
}

/** Tarjeta de gráfico con cambio de vista: dona / barras / tabla */
function Grafico({ titulo, datos, vistas = ['dona', 'barras', 'tabla'], color, className = '' }) {
  const [vista, setVista] = useState(vistas[0])
  const nombres = { dona: 'Circular', barras: 'Barras', tabla: 'Tabla' }
  return (
    <Tarjeta titulo={titulo} className={className} acciones={
      <div className="inline-flex rounded-lg border border-gray-200 p-0.5" role="group" aria-label={`Vista de ${titulo}`}>
        {vistas.map(v => (
          <button key={v} onClick={() => setVista(v)} aria-pressed={vista === v}
            className={`px-2.5 py-1 text-xs font-semibold rounded-md cursor-pointer ${vista === v ? 'bg-sialeg text-white' : 'text-gray-600 hover:bg-gray-100'}`}>
            {nombres[v]}
          </button>
        ))}
      </div>
    }>
      {vista === 'dona' && <Dona datos={datos} />}
      {vista === 'barras' && <Barras datos={datos} color={color} />}
      {vista === 'tabla' && <TablaDatos datos={datos} columnas={[{ campo: 'nombre', titulo: 'Categoría' }, { campo: 'valor', titulo: 'Cantidad' }]} />}
    </Tarjeta>
  )
}

/** Exporta todos los conjuntos visibles a un CSV (se abre en Excel) */
function exportar(d, filtros, nombreArea) {
  const filas = [['Conjunto', 'Categoría', 'Cantidad']]
  const conjuntos = {
    'Casos por estado': d.casosPorEstado, 'Casos por área': d.casosPorArea, 'Consultas por área': d.consultasPorArea,
    'Tipos de proceso': d.tiposProceso, 'Conciliaciones': d.conciliaciones, 'Audiencias por estado': d.audienciasPorEstado,
    'Sexo': d.sexo, 'Edad': sinOrden(d.edad), 'Estrato': d.estrato, 'Municipio': d.municipios, 'Nacionalidad': d.nacionalidad,
    'Estudios': d.estudios, 'Ocupación': d.ocupacion, 'Población vulnerable': d.vulnerabilidad,
    'Casos por abogado practicante': d.porPracticante, 'Casos por abogado asesor': d.porAsesor,
  }
  d.practicanteArea.forEach(x => filas.push(['Casos activos por abogado practicante y área', `${x.nombre} (${x.codigo}) · ${nombreArea(x.area)}`, x.casos]))
  Object.entries(d.indicadores).forEach(([k, v]) => filas.push(['Indicadores', k, v ?? '']))
  Object.entries(conjuntos).forEach(([n, lista]) => lista.forEach(x => filas.push([n, x.nombre, x.valor])))
  d.porMes.forEach(x => { filas.push(['Casos por mes', x.mes, x.casos]); filas.push(['Consultas por mes', x.mes, x.consultas]) })
  const csv = '﻿' + filas.map(f => f.map(c => `"${String(c).replaceAll('"', '""')}"`).join(';')).join('\r\n')
  const a = document.createElement('a')
  a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }))
  a.download = `estadisticas_sialeg${filtros.desde ? '_' + filtros.desde : ''}${filtros.hasta ? '_' + filtros.hasta : ''}.csv`
  a.click()
  setTimeout(() => URL.revokeObjectURL(a.href), 10000)
}

/** Imagen incrustada (data URI) para que el informe no dependa del servidor */
const incrustar = url => fetch(url).then(r => r.blob()).then(b => new Promise(ok => {
  const l = new FileReader()
  l.onload = () => ok(l.result)
  l.onerror = () => ok('')
  l.readAsDataURL(b)
})).catch(() => '')

/** Informe en un archivo HTML que se abre en cualquier navegador */
async function exportarHtml(d, f, areas) {
  const corta = v => (v ? v.split('-').reverse().join('/') : '…')
  const filtros = [
    (f.desde || f.hasta) && `Periodo: ${corta(f.desde)} – ${corta(f.hasta)}`,
    f.area && `Área: ${areas.find(a => a.id === f.area)?.nombre ?? f.area}`,
    f.asesor && `Abogado(a) asesor(a): ${d.opciones.asesores.find(a => String(a.id) === String(f.asesor))?.nombre ?? f.asesor}`,
  ].filter(Boolean)
  const html = estadisticasHtml(d, { filtros, areas, logo: await incrustar(logoSialeg) })
  const a = document.createElement('a')
  a.href = URL.createObjectURL(new Blob([html], { type: 'text/html;charset=utf-8' }))
  a.download = `estadisticas_sialeg${f.desde ? '_' + f.desde : ''}${f.hasta ? '_' + f.hasta : ''}.html`
  a.click()
  setTimeout(() => URL.revokeObjectURL(a.href), 10000)
}

const VACIO = { desde: '', hasta: '', area: '', asesor: '' }
const PERIODOS = [['todo', 'Todo'], ['mes', 'Este mes'], ['semestre', 'Este semestre'], ['anio', 'Este año']]

/** Lista desplegable con ícono, resaltada en rojo cuando tiene un valor elegido */
function FiltroSelect({ etiqueta, icono, valor, alCambiar, opciones = [], vacio }) {
  const activo = Boolean(valor)
  return (
    <label className="block min-w-0">
      <span className="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">{etiqueta}</span>
      <span className={`relative flex items-center rounded-xl border-2 transition ${activo ? 'border-sialeg bg-red-50/60' : 'border-gray-200 bg-white hover:border-gray-300'}`}>
        <span className={`pl-3 ${activo ? 'text-sialeg' : 'text-gray-400'}`}><Icono nombre={icono} className="w-5 h-5" /></span>
        <select value={valor} onChange={e => alCambiar(e.target.value)}
          className="w-full appearance-none bg-transparent pl-2 pr-9 py-2.5 text-sm font-medium text-gray-800 outline-none cursor-pointer truncate">
          <option value="">{vacio}</option>
          {opciones.map(o => <option key={o.id} value={o.id}>{o.nombre}</option>)}
        </select>
        <svg className="pointer-events-none absolute right-3 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" />
        </svg>
      </span>
    </label>
  )
}

function Filtros({ f, setF, cat, opciones, cargando, total }) {
  const set = (k, v) => setF({ ...f, [k]: v })
  // Atajo de periodo que coincide con las fechas elegidas (ninguno si las fechas se escriben a mano)
  const periodo = PERIODOS.find(([k]) => { const [a, b] = rango(k); return a === f.desde && b === f.hasta })?.[0]
  const nombre = (lista, id) => lista?.find(x => String(x.id) === String(id))?.nombre ?? id
  const fechaCorta = v => v ? v.split('-').reverse().join('/') : '…'

  const chips = [
    (f.desde || f.hasta) && { k: ['desde', 'hasta'], texto: `Periodo: ${fechaCorta(f.desde)} – ${fechaCorta(f.hasta)}` },
    f.area && { k: ['area'], texto: `Área: ${nombre(cat?.areas, f.area)}` },
    f.asesor && { k: ['asesor'], texto: `Abogado(a) asesor(a): ${nombre(opciones?.asesores, f.asesor)}` },
  ].filter(Boolean)

  return (
    <section className="bg-white rounded-xl shadow-sm overflow-hidden">
      <div className="flex flex-wrap items-center justify-between gap-3 px-5 py-3 border-b border-gray-100 bg-gray-50/70">
        <p className="flex items-center gap-2 font-bold text-gray-800">
          <svg className="w-5 h-5 text-sialeg" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
          </svg>
          Filtros
          {chips.length > 0 && <span className="ml-1 min-w-6 h-6 px-1.5 rounded-full bg-sialeg text-white text-xs grid place-items-center">{chips.length}</span>}
        </p>
        <p className="text-sm text-gray-500 flex items-center gap-2" aria-live="polite">
          {cargando ? <><span className="w-3 h-3 rounded-full border-2 border-sialeg border-t-transparent animate-spin" /> Actualizando…</>
            : total !== undefined && <>Mostrando <b className="text-gray-800">{fmt(total)}</b> caso(s)</>}
        </p>
      </div>

      <div className="p-5 space-y-5">
        {/* Periodo: atajos + rango personalizado */}
        <div className="grid xl:grid-cols-[auto_1fr] gap-4 items-end">
          <div>
            <span className="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Periodo</span>
            <div className="inline-flex flex-wrap rounded-xl bg-gray-100 p-1 gap-1" role="group" aria-label="Periodo">
              {PERIODOS.map(([k, t]) => (
                <button key={k} type="button" aria-pressed={periodo === k}
                  onClick={() => { const [desde, hasta] = rango(k); setF({ ...f, desde, hasta }) }}
                  className={`px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer ${periodo === k ? 'bg-white text-sialeg-oscuro shadow-sm' : 'text-gray-600 hover:text-gray-900'}`}>
                  {t}
                </button>
              ))}
            </div>
          </div>
          <div>
            <span className="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-1.5">Rango de fechas</span>
            <div className={`flex items-center rounded-xl border-2 transition max-w-xl ${f.desde || f.hasta ? 'border-sialeg bg-red-50/60' : 'border-gray-200 bg-white'}`}>
              <span className={`pl-3 ${f.desde || f.hasta ? 'text-sialeg' : 'text-gray-400'}`}><Icono nombre="calendar" className="w-5 h-5" /></span>
              <input type="date" aria-label="Desde" value={f.desde} max={f.hasta || undefined} onChange={e => set('desde', e.target.value)}
                className="flex-1 min-w-0 bg-transparent px-2 py-2.5 text-sm font-medium text-gray-800 outline-none cursor-pointer" />
              <span className="text-gray-400 font-bold" aria-hidden="true">→</span>
              <input type="date" aria-label="Hasta" value={f.hasta} min={f.desde || undefined} onChange={e => set('hasta', e.target.value)}
                className="flex-1 min-w-0 bg-transparent px-2 py-2.5 text-sm font-medium text-gray-800 outline-none cursor-pointer" />
            </div>
          </div>
        </div>

        {/* Área y asesor en columnas iguales */}
        <div className="grid sm:grid-cols-2 gap-4">
          <FiltroSelect etiqueta="Área del derecho" icono="folder" valor={f.area} alCambiar={v => set('area', v)} opciones={cat?.areas} vacio="Todas las áreas" />
          <FiltroSelect etiqueta="Abogado(a) asesor(a)" icono="users" valor={f.asesor} alCambiar={v => set('asesor', v)} opciones={opciones?.asesores} vacio="Todos los abogados asesores" />
        </div>

        {/* Filtros activos: se quitan uno a uno */}
        {chips.length > 0 && (
          <div className="flex flex-wrap items-center gap-2 pt-1">
            {chips.map(c => (
              <span key={c.texto} className="inline-flex items-center gap-1.5 rounded-full bg-red-50 text-sialeg-oscuro border border-red-200 pl-3 pr-1 py-1 text-sm font-medium">
                {c.texto}
                <button type="button" onClick={() => setF({ ...f, ...Object.fromEntries(c.k.map(k => [k, ''])) })}
                  className="w-6 h-6 rounded-full grid place-items-center hover:bg-red-100 cursor-pointer" aria-label={`Quitar filtro ${c.texto}`}>
                  <Icono nombre="x" className="w-3.5 h-3.5" />
                </button>
              </span>
            ))}
            <button type="button" onClick={() => setF(VACIO)} className="text-sm font-semibold text-gray-500 hover:text-sialeg-oscuro underline-offset-2 hover:underline cursor-pointer ml-1">
              Limpiar todo
            </button>
          </div>
        )}

        <p className="text-xs text-gray-500 flex gap-1.5">
          <Icono nombre="info" className="w-4 h-4 shrink-0" />
          Los casos se filtran por su fecha de radicación y las consultas por su fecha de registro. La población atendida corresponde a los solicitantes de esos casos y consultas.
        </p>
      </div>
    </section>
  )
}

/** Cuántos casos activos lleva cada estudiante en cada área */
function EstudiantesPorArea({ filas, areas }) {
  if (!filas.length) return <p className="p-5 text-sm text-gray-500">No hay casos activos asignados con estos filtros.</p>
  const porEstudiante = [...new Map(filas.map(x => [x.id, { id: x.id, nombre: x.nombre, codigo: x.codigo }])).values()]
    .map(e => ({ ...e, n: Object.fromEntries(filas.filter(x => x.id === e.id).map(x => [x.area, Number(x.casos)])) }))
    .map(e => ({ ...e, total: Object.values(e.n).reduce((a, b) => a + b, 0) }))
    .sort((a, b) => b.total - a.total || a.nombre.localeCompare(b.nombre))
  return (
    <div className="overflow-x-auto scroll-fino">
      <table className="w-full text-sm">
        <thead><tr className="text-left text-gray-500 border-b border-gray-200">
          <th className="px-5 py-3 font-semibold">Abogado(a) practicante</th>
          {areas.map(a => <th key={a.id} className="px-3 py-3 font-semibold text-center">{a.nombre}</th>)}
          <th className="px-5 py-3 font-semibold text-center">Total</th>
        </tr></thead>
        <tbody>
          {porEstudiante.map(e => (
            <tr key={e.id} className="border-b border-gray-100 last:border-0">
              <td className="px-5 py-3"><span className="font-semibold text-gray-800">{e.nombre}</span> <span className="text-xs text-gray-500">{e.codigo}</span></td>
              {areas.map(a => <td key={a.id} className={`px-3 py-3 text-center tabular-nums ${e.n[a.id] ? 'text-gray-900 font-semibold' : 'text-gray-300'}`}>{e.n[a.id] ?? 0}</td>)}
              <td className="px-5 py-3 text-center font-bold text-sialeg-oscuro tabular-nums">{e.total}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

export default function EstadisticasPage() {
  const cat = useCatalogos()
  const [f, setF] = useState(VACIO)
  const params = new URLSearchParams(Object.entries(f).filter(([, v]) => v)).toString()
  const { datos: d, cargando, error } = useDatos(`/api/estadisticas?${params}`)

  return (
    <div className="w-full space-y-6">
      <TituloPagina titulo="Estadísticas" subtitulo="Indicadores del consultorio jurídico: casos, consultas, población atendida y carga de trabajo.">
        {d && <Boton variante="secundario" icono="doc" onClick={() => exportarHtml(d, f, cat?.areas ?? [])}>Exportar a HTML (web)</Boton>}
        {d && <Boton variante="secundario" icono="download" onClick={() => exportar(d, f, id => cat?.areas.find(a => a.id === id)?.nombre ?? id)}>Exportar a Excel (CSV)</Boton>}
      </TituloPagina>

      <Filtros f={f} setF={setF} cat={cat} opciones={d?.opciones} cargando={cargando} total={d?.indicadores.casos} />

      {error && <Alerta tipo="error">{error}</Alerta>}
      {!d ? <Cargando /> : (
        <div className={`space-y-6 transition-opacity ${cargando ? 'opacity-60' : ''}`}>
          {/* Indicadores principales */}
          <div className="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <Indicador icono="folder" titulo="Casos" valor={fmt(d.indicadores.casos)} detalle={`${fmt(d.indicadores.enTramite)} en trámite · ${fmt(d.indicadores.suspendidos)} suspendidos · ${fmt(d.indicadores.cerrados)} cerrados`} />
            <Indicador icono="chat" titulo="Consultas" valor={fmt(d.indicadores.consultas)} detalle="Atenciones que no se convirtieron en caso" />
            <Indicador icono="users" titulo="Personas atendidas" valor={fmt(d.indicadores.solicitantes)} detalle="Solicitantes distintos" />
            <Indicador icono="clock" titulo="Tiempo promedio de cierre" valor={d.indicadores.diasCierre !== null ? `${fmt(d.indicadores.diasCierre)} días` : '—'} detalle="Desde la radicación hasta el cierre" />
            <Indicador icono="handshake" titulo="Conciliaciones" valor={fmt(d.indicadores.conciliaciones)}
              detalle={d.indicadores.conciliaciones ? `${Math.round((d.indicadores.acuerdos / d.indicadores.conciliaciones) * 100)}% con acuerdo` : 'Sin conciliaciones'} />
            <Indicador icono="gavel" titulo="Audiencias" valor={fmt(d.indicadores.audiencias)} detalle={`${fmt(d.indicadores.audienciasProximas)} próximas`} />
            <Indicador icono="clipboard" titulo="Actuaciones" valor={fmt(d.indicadores.actuaciones)} detalle={`${fmt(d.indicadores.actuacionesPendientes)} pendientes de firma del abogado asesor`} />
            <Indicador icono="alerta" titulo="En revisión / en cierre" valor={`${fmt(d.indicadores.enRevision)} / ${fmt(d.indicadores.enCierre)}`} detalle="Entrevistas por aprobar / cierres por aprobar" />
          </div>

          <Tarjeta titulo="Casos radicados y consultas por mes">
            <Lineas datos={d.porMes} series={[{ clave: 'casos', nombre: 'Casos radicados', color: PALETA[0] }, { clave: 'consultas', nombre: 'Consultas', color: PALETA[1] }]} />
            <details className="mt-3">
              <summary className="text-sm text-sialeg-oscuro font-semibold cursor-pointer">Ver tabla</summary>
              <TablaDatos datos={d.porMes.map(x => ({ ...x, mes: nombreMes(x.mes) }))} columnas={[{ campo: 'mes', titulo: 'Mes' }, { campo: 'casos', titulo: 'Casos' }, { campo: 'consultas', titulo: 'Consultas' }]} />
            </details>
          </Tarjeta>

          <h2 className="text-lg font-bold text-sialeg-oscuro">Casos</h2>
          <div className="grid lg:grid-cols-2 2xl:grid-cols-3 gap-6">
            <Grafico titulo="Casos por estado" datos={d.casosPorEstado} />
            <Grafico titulo="Casos por área del derecho" datos={d.casosPorArea} />
            <Grafico titulo="Consultas por área del derecho" datos={d.consultasPorArea} />
            <Grafico titulo="Tipos de proceso judicial" datos={d.tiposProceso} vistas={['barras', 'dona', 'tabla']} />
            <Grafico titulo="Resultado de las conciliaciones" datos={d.conciliaciones} />
            <Grafico titulo="Audiencias por estado" datos={d.audienciasPorEstado} />
          </div>

          <h2 className="text-lg font-bold text-sialeg-oscuro">Población atendida</h2>
          <div className="grid lg:grid-cols-2 2xl:grid-cols-3 gap-6">
            <Grafico titulo="Sexo" datos={d.sexo} />
            <Grafico titulo="Rango de edad" datos={sinOrden(d.edad)} vistas={['barras', 'dona', 'tabla']} />
            <Grafico titulo="Estrato socioeconómico" datos={d.estrato} vistas={['barras', 'dona', 'tabla']} />
            <Grafico titulo="Municipio de residencia" datos={d.municipios} vistas={['barras', 'tabla']} />
            <Grafico titulo="Nacionalidad" datos={d.nacionalidad} />
            <Grafico titulo="Nivel de estudios" datos={d.estudios} vistas={['barras', 'dona', 'tabla']} />
            <Grafico titulo="Ocupación" datos={d.ocupacion} vistas={['barras', 'dona', 'tabla']} />
            <Grafico titulo="Población en condición de vulnerabilidad" datos={d.vulnerabilidad} vistas={['barras', 'tabla']} className="lg:col-span-2" />
          </div>

          <h2 className="text-lg font-bold text-sialeg-oscuro">Carga de trabajo (casos en el periodo)</h2>
          <div className="grid lg:grid-cols-2 gap-6">
            <Grafico titulo="Casos por abogado practicante" datos={d.porPracticante} vistas={['barras', 'tabla']} />
            <Grafico titulo="Casos por abogado(a) asesor(a)" datos={d.porAsesor} vistas={['barras', 'tabla']} />
          </div>
          <Tarjeta titulo="Casos activos de cada abogado practicante por área" sinPadding><EstudiantesPorArea filas={d.practicanteArea} areas={cat?.areas ?? []} /></Tarjeta>
        </div>
      )}
    </div>
  )
}
