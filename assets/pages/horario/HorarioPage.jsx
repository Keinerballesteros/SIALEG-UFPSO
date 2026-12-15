import { useMemo, useState } from 'react'
import { api } from '../../api/client'
import { useAuth } from '../../auth/AuthContext'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import { DIAS, HorarioSelector, rango, SemanaTurnos } from '../../components/Horario'
import { Alerta, Boton, Buscador, Cargando, Entrada, Icono, Insignia, Modal, Pestanas, Selector, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useDatos } from '../../hooks/useDatos'

const DURACIONES = [
  { id: '60', nombre: '1 hora' }, { id: '120', nombre: '2 horas' }, { id: '180', nombre: '3 horas' }, { id: '240', nombre: '4 horas' },
  { id: '30', nombre: '30 minutos' }, { id: '90', nombre: '1 hora y media' }, { id: '0', nombre: 'Un solo turno con todo el rango' },
]
const minutos = h => { const [a, b] = h.split(':').map(Number); return a * 60 + b }
const hhmm = m => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`

/** Directora: abre los turnos, abre o cierra la inscripción y mueve a los estudiantes de turno */
export default function HorarioPage() {
  const { puede } = useAuth()
  const avisos = useAvisos()
  const confirmar = useConfirmar()
  const { datos, cargando, error, recargar } = useDatos('/api/horario')
  const [vista, setVista] = useState('practicantes')
  const [q, setQ] = useState('')
  const [filtro, setFiltro] = useState('TODOS')
  const [abriendo, setAbriendo] = useState(false)
  const [editando, setEditando] = useState(null)
  const [moviendo, setMoviendo] = useState(null)
  const [cambiando, setCambiando] = useState(false)

  const turnos = datos?.turnos ?? []
  const practicantes = datos?.practicantes ?? []
  const turnoDe = id => turnos.find(t => t.id === id)
  const sinTurno = practicantes.filter(p => !p.turno).length
  const filas = useMemo(() => practicantes
    .filter(p => filtro === 'TODOS' || (filtro === 'SIN' ? !p.turno : p.turno))
    .filter(p => `${p.nombre} ${p.codigo}`.toLowerCase().includes(q.toLowerCase())), [practicantes, filtro, q])

  async function inscripcion(abierto) {
    if (abierto && !await confirmar({ titulo: '¿Abrir la inscripción de horarios?', mensaje: 'Los abogados practicantes podrán escoger o cambiar su turno en su perfil. Se les avisará por notificación.', aceptar: 'Abrir inscripción' })) return
    if (!abierto && !await confirmar({ titulo: '¿Cerrar la inscripción de horarios?', mensaje: 'Los turnos quedan como están; solo tú podrás mover a los estudiantes.', aceptar: 'Cerrar inscripción' })) return
    setCambiando(true)
    try { avisos.exito((await api('/api/horario/inscripcion', { method: 'PUT', body: { abierto } })).mensaje); recargar() } catch (e) { avisos.error(e) } finally { setCambiando(false) }
  }

  async function eliminar(t) {
    if (!await confirmar({ titulo: '¿Eliminar este turno?', detalle: `${DIAS.find(d => d[0] === t.dia)[1]} · ${rango(t.inicio, t.fin)}`, mensaje: 'Los estudiantes ya no podrán escogerlo.' })) return
    try { avisos.exito((await api(`/api/horario/turnos/${t.id}`, { method: 'DELETE' })).mensaje); recargar() } catch (e) { avisos.error(e) }
  }

  return (
    <div className="w-full space-y-6">
      <TituloPagina titulo="Horario" />
      {error && <Alerta tipo="error">{error}</Alerta>}
      {cargando && !datos ? <Cargando /> : datos && (
        <>
          <Tarjeta>
            <div className="flex flex-wrap items-center justify-between gap-4">
              <div className="flex items-start gap-3">
                <span className={`w-10 h-10 rounded-full grid place-items-center shrink-0 ${datos.abierto ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500'}`}><Icono nombre="clock" className="w-5 h-5" /></span>
                <div>
                  <p className="font-semibold text-gray-800 flex items-center gap-2">Inscripción de horarios <Insignia estado={datos.abierto ? 'APROBADO' : 'CANCELADA'} texto={datos.abierto ? 'Abierta' : 'Cerrada'} /></p>
                  <p className="text-sm text-gray-600">{datos.abierto ? 'Los abogados practicantes pueden escoger o cambiar su turno en su perfil.' : 'Los estudiantes no pueden cambiar su turno; tú sí puedes moverlos.'}</p>
                  <p className="text-xs text-gray-500 mt-1">{practicantes.length - sinTurno} de {practicantes.length} abogados practicantes activos tienen turno{sinTurno ? ` · ${sinTurno} sin turno` : ''}.</p>
                </div>
              </div>
              {puede('HORARIO', 'editar') && (
                <Boton variante={datos.abierto ? 'secundario' : 'primario'} icono={datos.abierto ? 'lock' : 'unlock'} cargando={cambiando} onClick={() => inscripcion(!datos.abierto)}>
                  {datos.abierto ? 'Cerrar inscripción' : 'Abrir inscripción'}
                </Boton>
              )}
            </div>
          </Tarjeta>

          <Pestanas activa={vista} alCambiar={setVista} pestanas={[{ id: 'practicantes', titulo: 'Abogados practicantes' }, { id: 'turnos', titulo: 'Turnos y cupos' }]} />

          {vista === 'practicantes' ? (
            <Tarjeta sinPadding>
              <div className="p-4 border-b border-gray-100 flex flex-wrap gap-3">
                <Buscador valor={q} alCambiar={setQ} placeholder="Buscar por nombre o código" className="flex-1 min-w-60" />
                <select aria-label="Filtrar" value={filtro} onChange={e => setFiltro(e.target.value)} className="rounded-lg border border-gray-300 px-3 py-2 text-sm bg-white">
                  <option value="TODOS">Todos</option><option value="CON">Con turno</option><option value="SIN">Sin turno</option>
                </select>
              </div>
              <Tabla
                filas={filas}
                vacio={<Vacio icono="users" titulo="No hay abogados practicantes" texto={q || filtro !== 'TODOS' ? 'Prueba con otro filtro.' : 'Se registran en el módulo Personal.'} />}
                columnas={[
                  { titulo: 'Abogado(a) practicante', render: p => (
                    <span><span className="font-semibold text-gray-800">{p.nombre}</span><br />
                      <span className="text-xs text-gray-500">{p.codigo}{p.semestre ? ` · ${p.semestre}.º semestre` : ''}</span>
                      {p.externo && <span className="block text-xs text-indigo-700">Práctica externa</span>}</span>) },
                  ...DIAS.map(([n, nombre]) => ({ titulo: nombre, className: 'text-center', render: p => {
                    const t = turnoDe(p.turno)
                    return t?.dia === n
                      ? <span className="inline-block rounded-lg bg-red-50 text-sialeg-oscuro font-semibold text-xs px-2 py-1 whitespace-nowrap">{rango(t.inicio, t.fin)}</span>
                      : <span className="text-gray-300">—</span>
                  } })),
                  { titulo: '', className: 'text-right', render: p => puede('HORARIO', 'editar') && (
                    <Boton variante={p.turno ? 'secundario' : 'primario'} tamano="sm" icono="pen" onClick={() => setMoviendo(p)}>{p.turno ? 'Mover' : 'Asignar'}</Boton>) },
                ]}
              />
            </Tarjeta>
          ) : (
            <Tarjeta titulo="Turnos de la semana" acciones={puede('HORARIO', 'agregar') && <Boton icono="plus" onClick={() => setAbriendo(true)}>Abrir turnos</Boton>}>
              <SemanaTurnos turnos={turnos} vacio="Sin turnos abiertos" render={t => {
                const nombres = practicantes.filter(p => p.turno === t.id)
                const lleno = t.ocupados >= t.cupo
                return (
                  <div className="rounded-lg border border-gray-200 p-2.5 text-xs">
                    <div className="flex items-start justify-between gap-1">
                      <span className="font-semibold text-gray-800">{rango(t.inicio, t.fin)}</span>
                      <span className="flex shrink-0 -mr-1 -mt-1">
                        {puede('HORARIO', 'editar') && <button type="button" onClick={() => setEditando(t)} aria-label={`Editar turno ${rango(t.inicio, t.fin)}`} className="p-1 rounded text-gray-400 hover:text-sialeg hover:bg-gray-50 cursor-pointer"><Icono nombre="pen" className="w-3.5 h-3.5" /></button>}
                        {puede('HORARIO', 'eliminar') && <button type="button" onClick={() => eliminar(t)} aria-label={`Eliminar turno ${rango(t.inicio, t.fin)}`} className="p-1 rounded text-gray-400 hover:text-sialeg hover:bg-gray-50 cursor-pointer"><Icono nombre="trash" className="w-3.5 h-3.5" /></button>}
                      </span>
                    </div>
                    <div className="mt-1.5 h-1.5 rounded-full bg-gray-100 overflow-hidden"><div className={`h-full rounded-full ${lleno ? 'bg-sialeg' : 'bg-green-600'}`} style={{ width: `${Math.min(100, t.ocupados / t.cupo * 100)}%` }} /></div>
                    <p className={`mt-1 ${lleno ? 'text-sialeg-oscuro font-semibold' : 'text-gray-500'}`}>{t.ocupados} de {t.cupo} {lleno ? '· lleno' : ''}</p>
                    {nombres.length > 0 && <ul className="mt-1.5 space-y-0.5 text-gray-600">{nombres.map(p => <li key={p.id} className="truncate" title={p.nombre}>· {p.nombre}</li>)}</ul>}
                  </div>
                )
              }} />
            </Tarjeta>
          )}
        </>
      )}
      {abriendo && <AbrirTurnos alCerrar={() => setAbriendo(false)} alGuardar={() => { setAbriendo(false); recargar() }} />}
      {editando && <EditarTurno t={editando} alCerrar={() => setEditando(null)} alGuardar={() => { setEditando(null); recargar() }} />}
      {moviendo && <MoverPracticante p={moviendo} turnos={turnos} alCerrar={() => setMoviendo(null)} alGuardar={() => { setMoviendo(null); recargar() }} />}
    </div>
  )
}

/** Abre turnos en bloques: días, rango de horas y duración de cada turno */
function AbrirTurnos({ alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const [f, setF] = useState({ dias: [1, 2, 3, 4, 5], desde: '08:00', hasta: '12:00', duracion: '120', cupo: '8' })
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  const set = (k, v) => setF({ ...f, [k]: v })
  const total = f.desde && f.hasta ? minutos(f.hasta) - minutos(f.desde) : 0
  const paso = Number(f.duracion) || total
  const bloques = total > 0 && paso > 0 && total % paso === 0 ? Array.from({ length: total / paso }, (_, i) => rango(hhmm(minutos(f.desde) + i * paso), hhmm(minutos(f.desde) + (i + 1) * paso))) : []

  async function guardar() {
    setEnviando(true); setError('')
    try {
      const r = await api('/api/horario/turnos', { method: 'POST', body: { ...f, duracion: Number(f.duracion), cupo: Number(f.cupo) } })
      avisos.exito(r.mensaje); alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }

  return (
    <Modal abierto titulo="Abrir turnos" alCerrar={alCerrar}
      pie={<><Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton><Boton icono="check" cargando={enviando} disabled={!f.dias.length || !bloques.length} onClick={guardar}>Abrir {bloques.length * f.dias.length || ''} turno{bloques.length * f.dias.length === 1 ? '' : 's'}</Boton></>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <fieldset>
          <legend className="text-sm font-medium text-gray-700 mb-1.5">Días</legend>
          <div className="flex flex-wrap gap-2">
            {DIAS.map(([n, nombre]) => {
              const sel = f.dias.includes(n)
              return <button key={n} type="button" aria-pressed={sel} onClick={() => set('dias', sel ? f.dias.filter(x => x !== n) : [...f.dias, n].sort())}
                className={`rounded-lg border px-3 py-1.5 text-sm cursor-pointer transition ${sel ? 'border-sialeg bg-red-50 text-sialeg-oscuro font-semibold' : 'border-gray-200 text-gray-600 hover:bg-gray-50'}`}>{nombre}</button>
            })}
          </div>
        </fieldset>
        <div className="grid sm:grid-cols-2 gap-4">
          <Entrada etiqueta="Desde" type="time" step={900} min="06:00" max="22:00" requerido valor={f.desde} alCambiar={v => set('desde', v)} />
          <Entrada etiqueta="Hasta" type="time" step={900} min="06:00" max="22:00" requerido valor={f.hasta} alCambiar={v => set('hasta', v)} />
          <Selector etiqueta="Duración de cada turno" requerido vacio={false} valor={f.duracion} alCambiar={v => set('duracion', v)} opciones={DURACIONES} />
          <Entrada etiqueta="Cupo por turno" type="number" min={1} max={99} requerido valor={f.cupo} alCambiar={v => set('cupo', v)} ayuda="Máximo de estudiantes en cada turno." />
        </div>
        {bloques.length > 0
          ? <Alerta tipo="info">Cada día escogido tendrá {bloques.length === 1 ? 'el turno' : `${bloques.length} turnos`}: {bloques.join(' · ')}</Alerta>
          : total > 0 ? <Alerta tipo="aviso">El rango no se divide en turnos exactos de esa duración. Ajusta la hora final o la duración.</Alerta>
          : <Alerta tipo="aviso">La hora final debe ser posterior a la inicial.</Alerta>}
      </div>
    </Modal>
  )
}

function EditarTurno({ t, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const [f, setF] = useState({ inicio: t.inicio, fin: t.fin, cupo: String(t.cupo) })
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  async function guardar() {
    setEnviando(true); setError('')
    try { avisos.exito((await api(`/api/horario/turnos/${t.id}`, { method: 'PUT', body: { ...f, cupo: Number(f.cupo) } })).mensaje); alGuardar() } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }
  return (
    <Modal abierto titulo={`Editar turno del ${DIAS.find(d => d[0] === t.dia)[1].toLowerCase()}`} alCerrar={alCerrar}
      pie={<><Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton><Boton icono="check" cargando={enviando} onClick={guardar}>Guardar</Boton></>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <div className="grid sm:grid-cols-3 gap-4">
          <Entrada etiqueta="Desde" type="time" step={900} requerido valor={f.inicio} alCambiar={v => setF({ ...f, inicio: v })} />
          <Entrada etiqueta="Hasta" type="time" step={900} requerido valor={f.fin} alCambiar={v => setF({ ...f, fin: v })} />
          <Entrada etiqueta="Cupo" type="number" min={Math.max(1, t.ocupados)} max={99} requerido valor={f.cupo} alCambiar={v => setF({ ...f, cupo: v })} />
        </div>
        {t.ocupados > 0 && <p className="text-xs text-gray-500">Tiene {t.ocupados} estudiante(s): el cupo no puede ser menor. Si cambias la hora, conservan el turno con la nueva hora.</p>}
      </div>
    </Modal>
  )
}

function MoverPracticante({ p, turnos, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const [valor, setValor] = useState(p.turno)
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  // Los cupos se muestran sin contar al estudiante que se está moviendo
  const lista = turnos.map(t => t.id === p.turno ? { ...t, ocupados: t.ocupados - 1 } : t)
  async function guardar(turno) {
    setEnviando(true); setError('')
    try { avisos.exito((await api(`/api/horario/practicantes/${p.id}`, { method: 'PUT', body: { turno } })).mensaje); alGuardar() } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }
  return (
    <Modal abierto ancho="max-w-4xl" titulo={`Turno de ${p.nombre}`} alCerrar={alCerrar}
      pie={<>
        {p.turno && <Boton variante="fantasma" icono="trash" className="mr-auto" disabled={enviando} onClick={() => guardar(null)}>Quitar turno</Boton>}
        <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
        <Boton icono="check" cargando={enviando} disabled={!valor || valor === p.turno} onClick={() => guardar(valor)}>Guardar y avisarle</Boton>
      </>}>
      {error && <Alerta tipo="error" className="mb-4">{error}</Alerta>}
      <p className="text-sm text-gray-600 mb-4">Escoge el nuevo turno. El abogado practicante recibirá una notificación con el cambio.</p>
      <HorarioSelector turnos={lista} valor={valor} alCambiar={setValor} tu={valor === p.turno ? 'Turno actual' : 'Nuevo turno'} />
    </Modal>
  )
}
