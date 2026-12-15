import { useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { leerFranja, rango } from '../../components/Horario'
import { Alerta, Boton, Cargando, Icono, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useDatos } from '../../hooks/useDatos'
import { diasPara, fecha, fechaHora, hoyISO } from '../../utils/formato'

const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo']
const MESES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

/** Apariencia de cada evento: [color, icono, estado en texto] */
function estilo(e) {
  if (e.tipo === 'PLAZO') {
    if (e.estado === 'CUMPLIDA') return ['bg-green-100 text-green-900 border-green-300', 'check', 'Entregado']
    if (diasPara(e.fecha) < 0) return ['bg-red-100 text-red-900 border-red-300', 'alerta', 'Plazo vencido']
    return ['bg-amber-100 text-amber-900 border-amber-300', 'clock', 'Plazo de entrega']
  }
  if (e.estado === 'REALIZADA') return ['bg-gray-100 text-gray-700 border-gray-300', 'check', 'Realizada']
  if (e.estado === 'APLAZADA') return ['bg-gray-100 text-gray-700 border-gray-300', 'clock', 'Aplazada']
  if (diasPara(e.fecha) < 0) return ['bg-red-100 text-red-900 border-red-300', 'alerta', 'Falta registrar el resultado']
  return ['bg-blue-100 text-blue-900 border-blue-300', 'gavel', 'Audiencia']
}

/** Icono y color de cada tarea pendiente */
const PENDIENTE = {
  CORREGIR: ['pen', 'text-amber-600'], REVISAR: ['clipboard', 'text-blue-700'], ASIGNAR: ['users', 'text-indigo-700'],
  PLAZO_VENCIDO: ['alerta', 'text-sialeg'], RESULTADO: ['alerta', 'text-sialeg'],
}
const SUBTITULOS = {
  PRACTICANTE: 'Tus tareas de cada día, audiencias y plazos para entregar actuaciones o resultados de tus casos.',
  ASESOR: 'Lo que tienes por revisar o firmar, y las audiencias y plazos de los abogados practicantes de tus casos.',
  DIRECCION: 'Lo que tienes por aprobar, asignar o responder, y las audiencias y plazos de todo el consultorio.',
}
const VISIBLES = 8

/** Calendario: tareas de cada día y plazos. Cada rol ve lo suyo y, si tiene equipo a cargo, lo de sus abogados practicantes */
export default function CalendarioPage() {
  const navigate = useNavigate()
  const hoy = hoyISO()
  const [mes, setMes] = useState(hoy.slice(0, 7))
  const [dia, setDia] = useState(hoy)
  const { datos, cargando, error } = useDatos(`/api/calendario?mes=${mes}`)
  const [todos, setTodos] = useState(false)
  const equipo = datos && datos.vista !== 'PRACTICANTE'
  const pendientes = datos?.pendientes ?? []
  const [anio, m] = mes.split('-').map(Number)

  // Cuadrícula de lunes a domingo con los días que completan la primera y la última semana
  const celdas = useMemo(() => {
    const primero = new Date(anio, m - 1, 1)
    const antes = (primero.getDay() + 6) % 7
    const total = Math.ceil((antes + new Date(anio, m, 0).getDate()) / 7) * 7
    return Array.from({ length: total }, (_, i) => iso(new Date(anio, m - 1, 1 - antes + i)))
  }, [anio, m])
  const porDia = useMemo(() => {
    const r = {}
    for (const e of datos?.eventos ?? []) (r[e.fecha.slice(0, 10)] ??= []).push(e)
    return r
  }, [datos])

  const mover = n => {
    const d = new Date(anio, m - 1 + n, 1)
    setMes(iso(d).slice(0, 7))
    setDia(iso(d).slice(0, 7) === hoy.slice(0, 7) ? hoy : iso(d))
  }
  const turnos = f => {
    const [a, b, c] = f.split('-').map(Number)
    const n = new Date(a, b - 1, c).getDay()
    return (datos?.horario ?? []).map(leerFranja).filter(t => t.dia === n).map(t => rango(t.inicio, t.fin))
  }
  const [da, dm, dd] = dia.split('-').map(Number)
  const nombreDia = DIAS[(new Date(da, dm - 1, dd).getDay() + 6) % 7]
  const eventosDia = porDia[dia] ?? []
  const turnosDia = turnos(dia)

  return (
    <div className="w-full space-y-6">
      <TituloPagina titulo="Calendario" subtitulo={SUBTITULOS[datos?.vista] ?? SUBTITULOS.PRACTICANTE} />
      {error && <Alerta tipo="error">{error}</Alerta>}

      {pendientes.length > 0 && (
        <Tarjeta titulo={`Por hacer (${pendientes.length})`}>
          <ul className="grid lg:grid-cols-2 gap-3">
            {(todos ? pendientes : pendientes.slice(0, VISIBLES)).map((p, i) => {
              const [icono, color] = PENDIENTE[p.tipo] ?? PENDIENTE.PLAZO_VENCIDO
              return (
                <li key={i}>
                  <button type="button" onClick={() => navigate(p.url)} className="w-full text-left border border-gray-200 rounded-lg px-4 py-3 hover:bg-gray-50 cursor-pointer flex gap-3">
                    <span className={color}><Icono nombre={icono} /></span>
                    <span className="min-w-0">
                      <span className="block font-semibold text-gray-800">{p.titulo}</span>
                      {p.detalle && <span className="block text-sm text-gray-600 line-clamp-2">{p.detalle}</span>}
                      <span className="block text-xs text-gray-500">{[p.estudiante, p.caso && `Caso ${p.caso}`, p.fecha && fecha(p.fecha)].filter(Boolean).join(' · ')}</span>
                    </span>
                  </button>
                </li>
              )
            })}
          </ul>
          {pendientes.length > VISIBLES && (
            <div className="mt-3 text-center">
              <Boton variante="fantasma" tamano="sm" onClick={() => setTodos(!todos)}>{todos ? 'Ver menos' : `Ver los ${pendientes.length}`}</Boton>
            </div>
          )}
        </Tarjeta>
      )}

      <div className="grid xl:grid-cols-[1fr_22rem] gap-6 items-start">
        <section className="bg-white rounded-xl shadow-sm p-4 sm:p-5">
          <div className="flex flex-wrap items-center justify-between gap-3 mb-4">
            <h2 className="text-xl font-bold text-gray-800" aria-live="polite">{MESES[m - 1]} {anio}</h2>
            <div className="flex gap-2">
              <Boton variante="secundario" tamano="sm" onClick={() => mover(-1)} aria-label="Mes anterior">‹</Boton>
              <Boton variante="secundario" tamano="sm" onClick={() => { setMes(hoy.slice(0, 7)); setDia(hoy) }}>Hoy</Boton>
              <Boton variante="secundario" tamano="sm" onClick={() => mover(1)} aria-label="Mes siguiente">›</Boton>
            </div>
          </div>
          {!datos && cargando ? <Cargando /> : (
            <div className={`grid grid-cols-7 gap-1 transition-opacity ${cargando ? 'opacity-60' : ''}`}>
              {DIAS.map(d => <div key={d} className="text-center text-xs font-semibold text-gray-500 pb-1"><span className="sm:hidden">{d[0]}</span><span className="hidden sm:inline">{d.slice(0, 3)}</span></div>)}
              {celdas.map(f => {
                const lista = porDia[f] ?? []
                const delMes = f.startsWith(mes)
                const elegido = f === dia
                return (
                  <button key={f} type="button" onClick={() => setDia(f)} aria-pressed={elegido} aria-label={`${fecha(f)}${lista.length ? `, ${lista.length} tarea(s)` : ''}`}
                    className={`min-h-16 sm:min-h-24 rounded-lg border p-1 sm:p-1.5 text-left align-top flex flex-col gap-1 cursor-pointer transition overflow-hidden ${elegido ? 'border-sialeg ring-1 ring-sialeg' : 'border-gray-100 hover:border-gray-300'} ${delMes ? 'bg-white' : 'bg-gray-50'}`}>
                    <span className="flex items-center justify-between">
                      <span className={`text-xs font-bold w-6 h-6 grid place-items-center rounded-full ${f === hoy ? 'bg-sialeg text-white' : delMes ? 'text-gray-700' : 'text-gray-400'}`}>{Number(f.slice(8))}</span>
                      {turnos(f).length > 0 && <span className="text-gray-400" title={`Turno: ${turnos(f).join(', ')}`}><Icono nombre="user" className="w-3.5 h-3.5" /></span>}
                    </span>
                    {lista.slice(0, 3).map(e => {
                      const [color, icono] = estilo(e)
                      return (
                        <span key={e.id} className={`flex items-center gap-1 rounded border px-1 py-0.5 text-[11px] leading-tight w-full ${color}`}>
                          <Icono nombre={icono} className="w-3 h-3" /><span className="truncate hidden sm:inline">{equipo && e.estudiante ? e.estudiante.split(' ')[0] + ': ' : ''}{e.titulo}</span>
                        </span>
                      )
                    })}
                    {lista.length > 3 && <span className="text-[11px] text-gray-500">+{lista.length - 3} más</span>}
                  </button>
                )
              })}
            </div>
          )}
          <div className="flex flex-wrap gap-x-4 gap-y-1 mt-4 text-xs text-gray-600">
            {[['bg-blue-100 border-blue-300', 'Audiencia'], ['bg-amber-100 border-amber-300', 'Plazo de entrega'], ['bg-red-100 border-red-300', 'Vencido o sin resultado'], ['bg-green-100 border-green-300', 'Entregado']].map(([c, t]) => (
              <span key={t} className="inline-flex items-center gap-1.5"><span className={`w-3 h-3 rounded border ${c}`} />{t}</span>
            ))}
            {!equipo && <span className="inline-flex items-center gap-1.5"><Icono nombre="user" className="w-3.5 h-3.5 text-gray-400" />Tu turno en el consultorio</span>}
          </div>
        </section>

        <Tarjeta titulo={`${nombreDia}, ${fecha(dia)}`}>
          {turnosDia.length > 0 && <p className="text-sm text-gray-700 bg-gray-50 rounded-lg px-3 py-2 mb-3"><b>Tu turno:</b> {turnosDia.join(' · ')}</p>}
          {eventosDia.length === 0 ? <Vacio icono="calendar" titulo="Sin tareas este día" /> : (
            <ul className="space-y-3">
              {eventosDia.map(e => {
                const [color, icono, texto] = estilo(e)
                return (
                  <li key={e.id} className={`border rounded-lg p-3 ${color}`}>
                    <p className="text-xs font-semibold flex items-center gap-1.5"><Icono nombre={icono} className="w-4 h-4" />{texto}</p>
                    <p className="font-semibold mt-1">{e.titulo}</p>
                    {e.estudiante && <p className="text-sm">Abogado(a) practicante: {e.estudiante}</p>}
                    {e.conHora && <p className="text-sm">{fechaHora(e.fecha)}</p>}
                    {e.detalle && <p className="text-sm whitespace-pre-line break-words">{e.detalle}</p>}
                    <button type="button" onClick={() => navigate(e.url)} className="text-sm font-semibold underline underline-offset-2 mt-2 cursor-pointer">Ir al caso {e.caso}</button>
                  </li>
                )
              })}
            </ul>
          )}
        </Tarjeta>
      </div>
    </div>
  )
}
