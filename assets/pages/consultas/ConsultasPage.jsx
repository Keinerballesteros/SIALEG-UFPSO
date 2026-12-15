import { useState } from 'react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import { api } from '../../api/client'
import { useAuth } from '../../auth/AuthContext'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import PanelRevision from '../../components/PanelRevision'
import SolicitanteForm, { SOLICITANTE_VACIO } from '../../components/SolicitanteForm'
import { Alerta, AreaTexto, Boton, Buscador, Cargando, Dato, Insignia, Modal, Pestanas, Selector, SiNo, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { hayBorrador, ponerBorrador, quitarBorrador, useBorrador } from '../../hooks/useBorrador'
import { useCatalogos, useDatos } from '../../hooks/useDatos'
import { useRetardo } from '../../hooks/useRetardo'
import { fechaHora } from '../../utils/formato'
import { turnoConsulta } from '../../utils/turno'

/**
 * Consultas: el practicante atiende al usuario; si el asunto no se puede atender (o solo requiere orientación)
 * queda registrado aquí. Si se puede atender, se continúa con la entrevista.
 * El director(a) revisa cada consulta y, si hace falta, la asigna a un asesor para que la revise y la firme.
 */
const FILTROS = {
  PRA: [['', 'Todas'], ['DEVUELTA', 'Devueltas'], ['REVISION_DIRECTOR', 'En revisión de dirección'], ['REVISION_ASESOR', 'En revisión del abogado asesor'], ['APROBADA', 'Aprobadas']],
  ASE: [['REVISION_ASESOR', 'Pendientes de mi firma'], ['', 'Todas las asignadas']],
  COO: [['REVISION_DIRECTOR', 'Pendientes de revisión'], ['REVISION_ASESOR', 'En revisión del abogado asesor'], ['DEVUELTA', 'Devueltas'], ['APROBADA', 'Aprobadas'], ['', 'Todas']],
}
export const TEXTO_CONSULTA = { REVISION_DIRECTOR: 'Revisión de dirección', REVISION_ASESOR: 'Revisión del abogado asesor', APROBADA: 'Aprobada', DEVUELTA: 'Devuelta' }

export default function ConsultasPage() {
  const { puede, usuario } = useAuth()
  const [q, setQ] = useState('')
  const busqueda = useRetardo(q.trim())
  const [params, setParams] = useSearchParams()
  const [nueva, setNueva] = useState(false)
  const editando = nueva ? 'nueva' : params.get('id')     // las notificaciones abren /consultas?id=...
  const setEditando = v => { setNueva(v === 'nueva'); setParams(v && v !== 'nueva' ? { id: v } : {}, { replace: true }) }
  const filtros = FILTROS[usuario.acceso] ?? FILTROS.COO
  const [estado, setEstado] = useState(filtros[0][0])
  const { datos, cargando, recargar } = useDatos(`/api/consultas?estado=${estado}&q=${encodeURIComponent(busqueda)}`)

  return (
    <div className="w-full">
      <TituloPagina titulo="Consultas">
        {puede('CONSULTAS', 'agregar') && <Boton icono="plus" onClick={() => setEditando('nueva')}>Nueva consulta</Boton>}
      </TituloPagina>
      <Pestanas pestanas={filtros.map(([id, titulo]) => ({ id, titulo }))} activa={estado} alCambiar={setEstado} />
      <Tarjeta sinPadding>
        <form className="p-4 border-b border-gray-100" onSubmit={e => e.preventDefault()}>
          <Buscador valor={q} alCambiar={setQ} buscando={cargando && Boolean(datos)} placeholder="Buscar por solicitante, documento o descripción" />
        </form>
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            filas={datos ?? []}
            alClic={f => setEditando(String(f.id))}
            vacio={<Vacio icono="chat" titulo="No hay consultas registradas" />}
            columnas={[
              { titulo: 'Fecha', render: f => <span className="whitespace-nowrap">{fechaHora(f.fecha)}</span> },
              { titulo: 'Solicitante', render: f => <span><span className="font-semibold text-gray-800">{f.solicitante}</span><br /><span className="text-xs text-gray-500">{f.documento} · {f.celular}</span></span> },
              { titulo: 'Área', campo: 'area' },
              { titulo: 'Consulta', render: f => <span className="line-clamp-2 max-w-md">{f.descripcion}</span> },
              { titulo: 'Atendió', campo: 'practicante' },
              { titulo: 'Abogado(a) asesor(a)', campo: 'asesor' },
              { titulo: 'Estado', render: f => <EstadoInsignia estado={f.estado} turno={turnoConsulta(f.estado, usuario.acceso)} /> },
            ]}
          />
        )}
      </Tarjeta>
      {editando && <ConsultaModal key={editando} id={editando === 'nueva' ? null : editando} alCerrar={() => setEditando(null)} alGuardar={() => { setEditando(null); recargar() }} />}
    </div>
  )
}

function ConsultaModal({ id, alCerrar, alGuardar }) {
  const { puede } = useAuth()
  const avisos = useAvisos()
  const navigate = useNavigate()
  const cat = useCatalogos()
  const { datos, error: errorCarga } = useDatos(id ? `/api/consultas/${id}` : null)
  const ac = datos?.acciones ?? {}
  const editable = !id || ac.editar
  const confirmar = useConfirmar()
  const clave = `consulta:${id ?? 'nueva'}`
  const [form, setForm, borrador] = useBorrador(clave, null)
  const [guardando, setGuardando] = useState(false)
  const [error, setError] = useState('')

  const actual = form ?? (id
    ? datos && { solicitante: limpiar(datos.solicitante), descripcion: datos.descripcion, orientacion: datos.orientacion ?? '', motivo: datos.motivo ?? '', area: datos.area ?? '' }
    : { solicitante: { ...SOLICITANTE_VACIO }, descripcion: '', orientacion: '', motivo: '', area: '' })
  const set = (k, v) => setForm({ ...actual, [k]: v })

  async function guardar() {
    setGuardando(true)
    setError('')
    try {
      const r = await api(id ? `/api/consultas/${id}` : '/api/consultas', { method: id ? 'PUT' : 'POST', body: actual })
      borrador.limpiar()
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) {
      setError(e.message)
    } finally {
      setGuardando(false)
    }
  }

  async function eliminar() {
    if (!await confirmar({ titulo: '¿Eliminar esta consulta?', mensaje: 'Quedará registrada con la fecha, la hora y tu nombre en el historial del solicitante.' })) return
    try {
      const r = await api(`/api/consultas/${id}`, { method: 'DELETE' })
      borrador.limpiar()
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) { setError(e.message) }
  }

  const revisar = async (url, p) => {
    const r = await api(url, { method: 'POST', body: p })
    avisos.exito(r.mensaje)
    alGuardar()
  }

  // Pasa lo escrito a una entrevista nueva
  async function aEntrevista() {
    if (hayBorrador('entrevista:nueva') && !await confirmar({
      titulo: 'Tienes una entrevista sin guardar', mensaje: 'Si continúas se reemplazará por los datos de esta consulta.', aceptar: 'Reemplazar', icono: 'clipboard',
    })) return
    ponerBorrador('entrevista:nueva', { solicitante: actual.solicitante, e: { hechos: actual.descripcion } })
    quitarBorrador(clave)
    navigate('/entrevistas/nueva')
  }

  return (
    <Modal abierto alCerrar={alCerrar} titulo={id ? 'Consulta' : 'Nueva consulta'} ancho="max-w-5xl"
      pie={actual && <>
        {id && ac.eliminar && <Boton variante="peligro" icono="trash" onClick={eliminar} className="mr-auto">Eliminar</Boton>}
        {!id && puede('ENTREVISTAS', 'agregar') && (
          <Boton variante="secundario" icono="clipboard" onClick={aEntrevista}>
            El caso sí se puede atender: hacer entrevista
          </Boton>
        )}
        <Boton variante="secundario" onClick={() => { borrador.limpiar(); alCerrar() }}>{editable ? 'Cancelar' : 'Cerrar'}</Boton>
        {editable && <Boton icono="check" cargando={guardando} onClick={guardar}>{datos?.estado === 'DEVUELTA' ? 'Corregir y enviar a revisión' : 'Guardar consulta'}</Boton>}
      </>}>
      {errorCarga && <Alerta tipo="error">{errorCarga}</Alerta>}
      {!actual || !cat ? !errorCarga && <Cargando /> : (
        <div className="space-y-5">
          {error && <Alerta tipo="error">{error}</Alerta>}
          {datos && <EstadoConsulta d={datos} />}
          {ac.revisarDirector && <RevisionDirector d={datos} alEnviar={p => revisar(`/api/consultas/${id}/revision-director`, p)} />}
          {ac.revisarAsesor && <PanelRevision borrador={`consulta:${id}:asesor`} titulo="Revisión del abogado asesor" textoAprobar="Aprobar y firmar la consulta" alEnviar={p => revisar(`/api/consultas/${id}/revision-asesor`, p)} />}
          <fieldset disabled={!editable} className="space-y-5 min-w-0">
          <SolicitanteForm valor={actual.solicitante} alCambiar={v => set('solicitante', v)} />
          <fieldset className="border border-gray-200 rounded-xl p-4 space-y-4">
            <legend className="px-2 text-sm font-bold text-sialeg-oscuro uppercase tracking-wide">Consulta</legend>
            <Selector etiqueta="Área del derecho" valor={actual.area} alCambiar={v => set('area', v)} opciones={cat.areas} className="max-w-sm" />
            <AreaTexto etiqueta="Descripción de la consulta" requerido max={1500} filas={4} valor={actual.descripcion} alCambiar={v => set('descripcion', v)} />
            <AreaTexto etiqueta="Orientación dada por el abogado practicante" max={1500} filas={3} valor={actual.orientacion} alCambiar={v => set('orientacion', v)} />
            <AreaTexto etiqueta="¿Por qué no se atiende como caso?" max={500} filas={2} valor={actual.motivo} alCambiar={v => set('motivo', v)}
              ayuda={editable ? 'Ej.: supera la cuantía, no es competencia del consultorio, solo requería orientación...' : undefined} />
          </fieldset>
          </fieldset>
        </div>
      )}
    </Modal>
  )
}

/** Estado de la consulta; si le toca actuar al usuario lo dice explícitamente */
function EstadoInsignia({ estado, turno, className }) {
  return <Insignia estado={turno ? 'TU_TURNO' : estado} texto={turno ?? TEXTO_CONSULTA[estado]} className={className} />
}

/** En qué va la consulta, quién la revisó y qué dijo */
function EstadoConsulta({ d }) {
  const ac = d.acciones ?? {}
  const turno = ac.revisarDirector || ac.revisarAsesor ? (ac.revisarAsesor ? 'Pendiente de tu revisión y firma' : 'Pendiente de tu revisión')
    : ac.editar && d.estado === 'DEVUELTA' ? 'Pendiente de tu corrección' : null
  return (
    <div className="border border-gray-200 rounded-xl p-4 space-y-3">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <p className="text-sm text-gray-600">Atendida por <b>{d.practicante}</b> · {fechaHora(d.fecha)}</p>
        <EstadoInsignia estado={d.estado} turno={turno} />
      </div>
      {d.estado === 'DEVUELTA' && <Alerta tipo="aviso"><b>Devuelta por {d.devueltaPor === 'ASESOR' ? `el abogado asesor (${d.asesor})` : 'la dirección'}:</b> {d.devueltaPor === 'ASESOR' ? d.observacionesAsesor : d.observacionesDirector}</Alerta>}
      {(d.fechaDirector || d.asesor) && (
        <div className="grid sm:grid-cols-2 gap-4">
          {d.fechaDirector && <Dato etiqueta="Dirección" valor={[d.director, fechaHora(d.fechaDirector), d.observacionesDirector].filter(Boolean).join('\n')} />}
          {d.asesor && <Dato etiqueta="Abogado(a) asesor(a)" valor={[d.asesor, d.fechaAsesor && fechaHora(d.fechaAsesor), d.observacionesAsesor].filter(Boolean).join('\n')} />}
        </div>
      )}
      {d.firmaAsesor && <img src={d.firmaAsesor} alt="Firma del abogado asesor" className="h-16 object-contain" />}
    </div>
  )
}

/** El director(a) aprueba o devuelve, y decide si la revisa un asesor */
function RevisionDirector({ d, alEnviar }) {
  const { datos: asig } = useDatos('/api/personal/asignables')
  const [requiereAsesor, setRequiere] = useState('')
  const [asesor, setAsesor] = useState('')
  const cat = useCatalogos()
  const asesores = (asig?.asesores ?? []).map(a => ({ id: String(a.id), propia: a.areas.includes(d.area), nombre: `${a.nombre} · ${a.areas.map(x => cat?.areas.find(y => y.id === x)?.nombre ?? x).join(', ') || 'sin área'}` }))
    .sort((a, b) => Number(b.propia) - Number(a.propia))
  return (
    <PanelRevision borrador={`consulta:${d.id}:direccion`} sinFirma titulo="Revisión de la dirección" textoAprobar={requiereAsesor === 'SI' ? 'Revisar y asignar al abogado asesor' : 'Aprobar consulta'}
      alEnviar={p => alEnviar({ ...p, requiereAsesor, asesor })}
      extra={vobo => vobo === 'SI' && (
        <div className="grid sm:grid-cols-2 gap-4">
          <SiNo requerido etiqueta="¿Necesita la revisión de un abogado asesor?" valor={requiereAsesor} alCambiar={setRequiere} />
          {requiereAsesor === 'SI' && <Selector etiqueta="Abogado(a) asesor(a) que la revisa y firma" requerido valor={asesor} alCambiar={setAsesor} opciones={asesores} />}
        </div>
      )} />
  )
}

export function limpiar(s) {
  return { ...SOLICITANTE_VACIO, ...Object.fromEntries(Object.entries(s).map(([k, v]) => [k, v ?? ''])), discapacidades: s.discapacidades ?? [], poblaciones: s.poblaciones ?? [] }
}
