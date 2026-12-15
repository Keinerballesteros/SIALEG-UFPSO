import { useState } from 'react'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom'
import { api, abrirDocumento } from '../../api/client'
import { useAvisos } from '../../components/Avisos'
import BotonesDocumento from '../../components/Documentos'
import ElegirEstudiante from '../../components/ElegirEstudiante'
import { Horario } from '../../components/Horario'
import { Alerta, AreaTexto, Boton, Cargando, Dato, Insignia, Modal, Pestanas, Selector, SelectorConOtro, SiNo, Tarjeta, TituloPagina } from '../../components/ui'
import { useCatalogos, useDatos } from '../../hooks/useDatos'
import { diasPara, dinero, fecha, fechaHora } from '../../utils/formato'
import TabAlertas from './TabAlertas'
import { TabActuaciones, TabAnexos, TabAudiencias, TabCierre, TabConciliaciones, TabContraparte } from './Pestanas'

export default function CasoDetallePage() {
  const { rad } = useParams()
  // key: al pasar de un caso a otro (por ejemplo desde una notificación) no se mezclan los formularios
  return <Expediente key={rad} rad={rad} />
}

function Expediente({ rad }) {
  const navigate = useNavigate()
  const [params, setParams] = useSearchParams()
  const tab = params.get('tab') ?? 'resumen'
  const { datos: d, cargando, error, recargar } = useDatos(`/api/casos/${rad}`)
  const [modal, setModal] = useState('')

  if (error) return <Alerta tipo="error">{error}</Alerta>
  if (cargando && !d) return <Cargando />
  if (!d) return null

  const c = d.caso
  const alertasActivas = d.alertas.filter(a => a.estado === 'ACTIVA')
  const pendientes = d.actuaciones.filter(a => a.estado === 'PENDIENTE').length
  const audienciasProx = d.audiencias.filter(a => a.estado === 'PROGRAMADA').length
  const cierrePendiente = d.cierres.some(x => ['REVISION_ASESOR', 'REVISION_DIRECTOR'].includes(x.estado))
  const solicitudArea = d.cambiosArea.find(x => x.estado === 'PENDIENTE')
  const enTramite = c.estado === 'EN_TRAMITE'
  const esDirector = d.acciones.dirigir && enTramite
  const props = { d, rad, recargar }
  const cerrarModal = () => setModal('')
  const guardado = () => { setModal(''); recargar() }

  return (
    <div className="w-full">
      <TituloPagina titulo={`Caso ${c.radicado}`} subtitulo={`${d.solicitante.nombre} · ${c.area} · radicado el ${fecha(c.fechaRegistro)}`}>
        <Boton variante="secundario" icono="back" onClick={() => navigate('/casos')}>Casos</Boton>
        {d.acciones.gestionar && enTramite && !solicitudArea && <Boton variante="secundario" icono="swap" onClick={() => setModal('solicitarArea')}>Solicitar cambio de área</Boton>}
        {d.acciones.dirigir && d.acciones.activo && <Boton variante="secundario" icono="swap" onClick={() => setModal('transferir')}>Transferir a otro abogado practicante</Boton>}
        {esDirector && !solicitudArea && <Boton variante="secundario" icono="folder" onClick={() => setModal('area')}>Cambiar de área</Boton>}
      </TituloPagina>

      <div className="flex flex-wrap items-center gap-3 mb-4">
        <Insignia estado={c.estado} texto={c.estadoTexto} className="text-sm" />
        {(() => {
          const cierre = d.cierres.find(x => ['REVISION_ASESOR', 'REVISION_DIRECTOR'].includes(x.estado))?.estado
          const devueltos = d.actuaciones.filter(a => a.estado === 'DEVUELTA').length + d.procesos.filter(p => p.estado === 'DEVUELTO').length
          const turno = d.relacion === 'ASESOR' ? (cierre === 'REVISION_ASESOR' ? 'Cierre pendiente de tu revisión' : pendientes > 0 ? 'Pendiente de tu revisión' : null)
            : d.relacion === 'DIRECTOR' ? (d.acciones.aprobar && cierre === 'REVISION_DIRECTOR' ? 'Cierre pendiente de tu aprobación' : solicitudArea ? 'Cambio de área pendiente de tu respuesta' : null)
            : d.relacion === 'PRACTICANTE' && devueltos > 0 ? 'Pendiente de tu corrección' : null
          return turno && c.estado !== 'CERRADO' && <Insignia estado="TU_TURNO" texto={turno} className="text-sm" />
        })()}
        {d.asignacion && <span className="text-sm text-gray-600">
          {d.relacion !== 'PRACTICANTE' && <>Abogado(a) practicante: <b>{d.asignacion.practicante}</b></>}
          {!['ASESOR', 'PRACTICANTE'].includes(d.relacion) && ' · '}
          {d.relacion !== 'ASESOR' && <>Abogado(a) asesor(a): <b>{d.asignacion.asesor}</b></>}
        </span>}
      </div>
      {d.asignacion && d.relacion !== 'PRACTICANTE' && d.asignacion.horario?.length > 0 && (
        <details className="mb-4 text-sm"><summary className="cursor-pointer font-semibold text-sialeg-oscuro">Horario del abogado practicante</summary><Horario franjas={d.asignacion.horario} className="mt-2" /></details>
      )}
      {c.estado === 'SUSPENDIDO' && <Alerta tipo="error" className="mb-4"><b>Caso suspendido.</b> El abogado asesor dio un plazo mayor a 30 días. Volverá a estar en trámite cuando el abogado practicante registre {[...new Set(alertasActivas.filter(a => a.dias > 30).map(a => ({ PROCESO: 'el proceso judicial', ACTUACION: 'la actuación' }[a.tipo] ?? 'la actuación o el proceso')))].join(' y ')} que se le pidió.</Alerta>}
      {d.relacion === 'PRACTICANTE' && alertasActivas.map(a => (
        <Alerta key={a.id} tipo={diasPara(a.fechaLimite) < 0 ? 'error' : 'aviso'} className="mb-4">
          <p className="font-semibold">Tu abogado asesor te pide {a.tipo === 'PROCESO' ? 'presentar un proceso judicial' : a.tipo === 'ACTUACION' ? 'presentar una nueva actuación' : 'presentar una actuación o un proceso'} · plazo: {fecha(a.fechaLimite)}{diasPara(a.fechaLimite) < 0 ? ' (vencido)' : ` (faltan ${diasPara(a.fechaLimite)} días)`}</p>
          <p className="whitespace-pre-line">{a.mensaje}</p>
        </Alerta>
      ))}

      {solicitudArea && (
        <Alerta tipo="aviso" className="mb-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <p className="font-semibold">Solicitud de cambio de área: {solicitudArea.origen} → {solicitudArea.destino}</p>
              <p>{solicitudArea.solicitante ? `${solicitudArea.solicitante}, ` : ''}{fechaHora(solicitudArea.fecha)}. Razón: {solicitudArea.motivo}</p>
              {!esDirector && <p className="text-xs mt-1">Pendiente de la decisión de la dirección.</p>}
            </div>
            {esDirector && <Boton tamano="sm" icono="check" onClick={() => setModal('responderArea')}>Responder solicitud</Boton>}
          </div>
        </Alerta>
      )}

      <Pestanas
        activa={tab}
        alCambiar={t => setParams(t === 'resumen' ? {} : { tab: t }, { replace: true })}
        pestanas={[
          { id: 'resumen', titulo: 'Resumen' },
          { id: 'contraparte', titulo: 'Contraparte y proceso' },
          { id: 'actuaciones', titulo: 'Actuaciones', contador: pendientes },
          ...(['ASESOR', 'PRACTICANTE', 'DIRECTOR'].includes(d.relacion) ? [{ id: 'alertas', titulo: 'Alertas', contador: alertasActivas.length }] : []),
          { id: 'audiencias', titulo: 'Audiencias', contador: audienciasProx },
          { id: 'conciliaciones', titulo: 'Conciliaciones' },
          { id: 'anexos', titulo: `Anexos (${d.anexos.length})` },
          { id: 'historial', titulo: 'Historial' },
          { id: 'cierre', titulo: 'Cierre', contador: cierrePendiente ? 1 : 0 },
        ]}
      />

      {tab === 'resumen' && <Resumen {...props} />}
      {tab === 'contraparte' && <TabContraparte {...props} />}
      {tab === 'actuaciones' && <TabActuaciones {...props} />}
      {tab === 'alertas' && <TabAlertas {...props} />}
      {tab === 'audiencias' && <TabAudiencias {...props} />}
      {tab === 'conciliaciones' && <TabConciliaciones {...props} />}
      {tab === 'anexos' && <TabAnexos {...props} />}
      {tab === 'historial' && <Historial {...props} />}
      {tab === 'cierre' && <TabCierre {...props} />}

      {modal === 'transferir' && <TransferirModal d={d} rad={rad} alCerrar={cerrarModal} alGuardar={guardado} />}
      {modal === 'area' && <CambiarAreaModal d={d} rad={rad} alCerrar={cerrarModal} alGuardar={guardado} />}
      {modal === 'solicitarArea' && <SolicitarCambioAreaModal d={d} rad={rad} alCerrar={cerrarModal} alGuardar={guardado} />}
      {modal === 'responderArea' && solicitudArea && <ResponderCambioAreaModal solicitud={solicitudArea} alCerrar={cerrarModal} alGuardar={guardado} />}
    </div>
  )
}

/** El practicante pide pasar el caso a otra área explicando la razón */
function SolicitarCambioAreaModal({ d, rad, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const cat = useCatalogos()
  const [area, setArea] = useState('')
  const [motivo, setMotivo] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')

  async function enviar() {
    setEnviando(true); setError('')
    try {
      const r = await api(`/api/casos/${rad}/cambio-area/solicitud`, { method: 'POST', body: { area, motivo } })
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }

  return (
    <Modal abierto alCerrar={alCerrar} titulo="Solicitar cambio de área" pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="check" cargando={enviando} onClick={enviar}>Enviar solicitud a la dirección</Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <p className="text-sm text-gray-600">Área actual: <b>{d.caso.area}</b>. La dirección revisará tu solicitud y, si la aprueba, asignará un abogado asesor de la nueva área. Tú sigues a cargo del caso.</p>
        <Selector etiqueta="Nueva área" requerido valor={area} alCambiar={setArea} opciones={(cat?.areas ?? []).filter(a => a.id !== d.caso.areaId)} />
        <AreaTexto etiqueta="Razón del cambio de área" requerido max={1500} filas={4} valor={motivo} alCambiar={setMotivo}
          ayuda="Explica por qué el caso corresponde a otra área (por ejemplo: el asunto es de familia y no civil)." />
      </div>
    </Modal>
  )
}

/** La dirección aprueba (asignando un asesor de la nueva área) o rechaza la solicitud */
function ResponderCambioAreaModal({ solicitud, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const { datos: asig } = useDatos('/api/personal/asignables')
  const [decision, setDecision] = useState('SI')
  const [asesor, setAsesor] = useState('')
  const [observaciones, setObservaciones] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  const asesores = (asig?.asesores ?? []).filter(a => a.areas.includes(solicitud.destinoId))
    .map(a => ({ id: String(a.id), nombre: `${a.nombre} · ${a.casosActivos} caso(s)` }))

  async function enviar() {
    setEnviando(true); setError('')
    try {
      const r = await api(`/api/cambios-area/${solicitud.id}/respuesta`, { method: 'POST', body: { aprobar: decision === 'SI', asesor, observaciones } })
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }

  return (
    <Modal abierto alCerrar={alCerrar} titulo="Responder solicitud de cambio de área" pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton variante={decision === 'SI' ? 'exito' : 'primario'} icono={decision === 'SI' ? 'check' : 'x'} cargando={enviando} onClick={enviar}>
        {decision === 'SI' ? 'Aprobar y asignar asesor' : 'Rechazar solicitud'}
      </Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <div className="bg-gray-50 rounded-lg p-3 text-sm">
          <p><b>{solicitud.origen} → {solicitud.destino}</b></p>
          <p className="text-gray-600 mt-1">{solicitud.motivo}</p>
          {solicitud.solicitante && <p className="text-xs text-gray-500 mt-1">Solicitado por {solicitud.solicitante} · {fechaHora(solicitud.fecha)}</p>}
        </div>
        <SiNo etiqueta="¿Aprueba el cambio de área?" valor={decision} alCambiar={setDecision} className="max-w-xs" />
        {decision === 'SI' && (
          <Selector etiqueta={`Abogado(a) asesor(a) del área ${solicitud.destino}`} requerido valor={asesor} alCambiar={setAsesor} opciones={asesores}
            ayuda={asig && !asesores.length ? 'No hay abogados asesores activos en esa área: regístralo primero en Personal.' : 'El abogado practicante se mantiene en el caso.'} />
        )}
        <AreaTexto etiqueta={decision === 'SI' ? 'Observaciones (opcional)' : 'Razón del rechazo'} requerido={decision === 'NO'} max={1500} filas={3}
          valor={observaciones} alCambiar={setObservaciones} />
      </div>
    </Modal>
  )
}

function Resumen({ d, rad }) {
  const c = d.caso
  const avisos = useAvisos()
  const [cargandoExp, setCargandoExp] = useState(false)

  const expediente = async () => {
    setCargandoExp(true)
    try { await abrirDocumento(`/api/casos/${rad}/expediente`, `Expediente_${rad}.pdf`) } catch (e) { avisos.error(e) } finally { setCargandoExp(false) }
  }

  return (
    <div className="grid lg:grid-cols-[1fr_20rem] gap-6">
      <div className="space-y-6">
        <Tarjeta titulo="Hechos y pretensiones">
          <div className="space-y-4">
            <Dato etiqueta="Hechos" valor={c.hechos} />
            <Dato etiqueta="Pretensiones" valor={c.pretensiones} />
            <div className="grid sm:grid-cols-3 gap-4">
              <Dato etiqueta="Cuantía" valor={c.cuantia ? dinero(c.cuantia) : 'N/A'} />
              <Dato etiqueta="Requisito de procedibilidad" valor={c.requisitoProcedibilidad === 'SI' ? 'Sí' : 'No'} />
              <Dato etiqueta="¿Conciliable?" valor={c.conciliable === 'SI' ? 'Sí' : 'No'} />
            </div>
            <Dato etiqueta="Problema jurídico" valor={c.problemaJuridico} />
            <Dato etiqueta="Concepto del abogado practicante" valor={c.conceptoPracticante} />
          </div>
        </Tarjeta>
        <Tarjeta titulo="Usuario(a)">
          <div className="grid sm:grid-cols-3 gap-4">
            <Dato etiqueta="Nombre" valor={d.solicitante.nombre} />
            <Dato etiqueta="Documento" valor={`${d.solicitante.tipoDocumento} ${d.solicitante.documento}`} />
            <Dato etiqueta="Teléfono" valor={d.solicitante.celular} />
            <Dato etiqueta="Correo" valor={d.solicitante.email} />
            <Dato etiqueta="Dirección" valor={[d.solicitante.direccion, d.solicitante.municipio].filter(Boolean).join(', ')} />
            <Dato etiqueta="Contraparte" valor={d.contrapartes.map(x => x.nombre).join(', ') || 'N/A'} />
          </div>
        </Tarjeta>
      </div>

      <div className="space-y-6">
        <Tarjeta titulo="Documentos">
          <div className="space-y-4">
            <div>
              <p className="text-sm font-semibold text-gray-700 mb-2">Acta de derechos y entrevista</p>
              <BotonesDocumento url={`/api/entrevistas/${rad}/documento`} nombre={`Entrevista_${rad}`} etiqueta="Entrevista" />
            </div>
            <div>
              <p className="text-sm font-semibold text-gray-700 mb-2">Control de actuaciones</p>
              <BotonesDocumento url={`/api/casos/${rad}/actuaciones/documento`} nombre={`Control_actuaciones_${rad}`} etiqueta="Actuaciones" />
            </div>
            <div>
              <p className="text-sm font-semibold text-gray-700 mb-2">Expediente completo</p>
              <Boton variante="suave" tamano="sm" icono="folder" cargando={cargandoExp} onClick={expediente}>Expediente PDF</Boton>
            </div>
            <Link to={`/entrevistas/${rad}`} className="block text-sm text-sialeg-oscuro font-semibold hover:underline">Ver la entrevista y sus firmas →</Link>
          </div>
        </Tarjeta>

        <Tarjeta titulo="Área del caso">
          <div className="space-y-2 text-sm">
            <p>Área actual: <b>{c.area}</b></p>
            {d.cambiosArea.filter(x => x.estado === 'APROBADO').slice(0, 3).map(x => (
              <p key={x.id} className="text-gray-600">{fecha(x.fechaRespuesta ?? x.fecha)}: {x.origen} → {x.destino}</p>
            ))}
            <p className="text-xs text-gray-500">
              {d.acciones.gestionar ? 'Si el caso corresponde a otra área, usa «Solicitar cambio de área» (arriba).' : 'Los cambios de área los solicita el abogado practicante y los aprueba la dirección.'}
            </p>
          </div>
        </Tarjeta>
      </div>
    </div>
  )
}

function TransferirModal({ d, rad, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const { datos: asig } = useDatos('/api/personal/asignables')
  const [practicante, setPracticante] = useState('')
  const [asesor, setAsesor] = useState(String(d.asignacion?.asesorId ?? ''))
  const [tipo, setTipo] = useState('')
  const [tipoOtro, setTipoOtro] = useState('')
  const [observaciones, setObservaciones] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')

  async function enviar() {
    setEnviando(true); setError('')
    try {
      const r = await api(`/api/casos/${rad}/transferir`, { method: 'POST', body: { practicante, asesor, tipo, tipoOtro, observaciones } })
      avisos.exito(r.mensaje)
      abrirDocumento(`/api/transferencias/${r.acta}/documento`, `Acta_transferencia_${rad}.pdf`).catch(() => {})
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }
  const asesores = (asig?.asesores ?? []).filter(a => a.areas.includes(d.caso.areaId)).map(a => ({ id: String(a.id), nombre: a.nombre }))

  return (
    <Modal abierto ancho="max-w-3xl" alCerrar={alCerrar} titulo="Transferir el caso" pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="swap" cargando={enviando} onClick={enviar}>Transferir y generar acta</Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <p className="text-sm text-gray-600">Entrega: <b>{d.asignacion?.practicante}</b>. Se genera el acta de transferencia y se notifica a los involucrados.</p>
        <SelectorConOtro className="max-w-sm" etiqueta="Tipo de transferencia" requerido valor={tipo} alCambiar={setTipo} idOtro="OTRO" etiquetaOtro="¿Cuál tipo de transferencia?"
          opciones={[{ id: 'SUSTITUCION', nombre: 'Sustitución' }, { id: 'REASIGNACION', nombre: 'Reasignación' }, { id: 'OTRO', nombre: 'Otro' }]} valorOtro={tipoOtro} alCambiarOtro={setTipoOtro} />
        <ElegirEstudiante etiqueta="Abogado(a) practicante que recibe" practicantes={asig?.practicantes} valor={practicante} alCambiar={setPracticante} excluir={d.asignacion?.practicanteId} />
        <Selector etiqueta="Abogado(a) asesor(a)" valor={asesor} alCambiar={setAsesor} opciones={asesores} />
        <AreaTexto etiqueta="Observaciones (estado del caso, pendientes, documentos entregados)" requerido max={1500} filas={4} valor={observaciones} alCambiar={setObservaciones} />
      </div>
    </Modal>
  )
}

function CambiarAreaModal({ d, rad, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const cat = useCatalogos()
  const { datos: asig } = useDatos('/api/personal/asignables')
  const [area, setArea] = useState('')
  const [asesor, setAsesor] = useState('')
  const [motivo, setMotivo] = useState('')
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')

  async function enviar() {
    setEnviando(true); setError('')
    try {
      const r = await api(`/api/casos/${rad}/cambiar-area`, { method: 'POST', body: { area, asesor, motivo } })
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }
  const asesores = (asig?.asesores ?? []).filter(a => a.areas.includes(area)).map(a => ({ id: String(a.id), nombre: a.nombre }))

  return (
    <Modal abierto alCerrar={alCerrar} titulo="Cambiar el área del caso" pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="check" cargando={enviando} onClick={enviar}>Cambiar área</Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        <p className="text-sm text-gray-600">Área actual: <b>{d.caso.area}</b>. El abogado practicante se mantiene y se asigna un abogado asesor de la nueva área.</p>
        <Selector etiqueta="Nueva área" requerido valor={area} alCambiar={v => { setArea(v); setAsesor('') }} opciones={(cat?.areas ?? []).filter(a => a.id !== d.caso.areaId)} />
        <Selector etiqueta="Abogado(a) asesor(a) de la nueva área" requerido valor={asesor} alCambiar={setAsesor} opciones={asesores} disabled={!area} />
        <AreaTexto etiqueta="Motivo del cambio" requerido max={1500} filas={3} valor={motivo} alCambiar={setMotivo} />
      </div>
    </Modal>
  )
}

const ELIMINADO = {
  ACTUACION: 'actuación', AUDIENCIA: 'audiencia', CONCILIACION: 'conciliación', ANEXO: 'anexo', PROCESO: 'proceso judicial',
  CONTRAPARTE: 'contraparte', CONSULTA: 'consulta',
}

function Historial({ d }) {
  const avisos = useAvisos()
  const eventos = [
    { fecha: d.entrevista.fecha, titulo: 'Entrevista realizada', texto: `Por ${d.entrevista.practicante} · Área ${d.entrevista.area}` },
    ...d.entrevista.revisiones.map(r => ({ fecha: r.fecha, titulo: `${r.rol === 'ASESOR' ? 'Abogado(a) asesor(a)' : 'Dirección'}: ${r.vobo === 'SI' ? 'aprobó y firmó el acta' : 'devolvió el acta'}`, texto: [r.nombre, r.observaciones].filter(Boolean).join(' · ') })),
    ...d.asignaciones.map(a => ({ fecha: a.fecha, titulo: { ASIGNACION: 'Caso asignado', TRANSFERENCIA: 'Caso transferido', CAMBIO_AREA: 'Reasignado por cambio de área' }[a.motivo] ?? a.motivo, texto: `Abogado(a) practicante: ${a.practicante} · Abogado(a) asesor(a): ${a.asesor}${a.activa ? ' (actual)' : ''}` })),
    ...d.cambiosArea.flatMap(x => [
      ...(x.solicitante ? [{ fecha: x.fecha, titulo: `Solicitud de cambio de área: ${x.origen} → ${x.destino}`, texto: `${x.solicitante}: ${x.motivo}` }] : []),
      ...(x.estado === 'APROBADO' ? [{ fecha: x.fechaRespuesta ?? x.fecha, titulo: `Cambio de área aprobado: ${x.origen} → ${x.destino}`, texto: [x.solicitante ? null : x.motivo, x.asesor && `Abogado(a) asesor(a): ${x.asesor}`, x.observaciones].filter(Boolean).join(' · ') }] : []),
      ...(x.estado === 'RECHAZADO' ? [{ fecha: x.fechaRespuesta, titulo: 'Cambio de área rechazado por la dirección', texto: x.observaciones }] : []),
    ]),
    ...d.transferencias.map(t => ({ fecha: t.fecha, titulo: `Acta de transferencia: ${t.origen} → ${t.destino}`, texto: [t.tipo, t.observaciones].filter(Boolean).join(' · '), doc: t.id })),
    ...d.cierres.map(x => ({ fecha: x.fecha, titulo: 'Solicitud de cierre', texto: x.justificacion })),
    ...(d.caso.fechaCierre ? [{ fecha: d.caso.fechaCierre, titulo: 'Caso cerrado', texto: 'La dirección aprobó el cierre.' }] : []),
    // Archivos anexados que siguen en el expediente
    ...d.anexos.map(a => ({
      fecha: a.fecha,
      titulo: `Archivo anexado · ${a.subidoPor ?? 'Usuario no disponible'}`,
      texto: [a.descripcion, a.descripcion !== a.nombre && a.nombre, a.audienciaId ? 'Audiencia' : a.conciliacionId ? 'Conciliación' : a.actuacionId ? 'Actuación' : a.cierreId ? 'Cierre' : a.procesoId && `Proceso ${a.proceso}`].filter(Boolean).join(' · '),
      anexo: a,
    })),
    // Eliminaciones y restauraciones: quedan con fecha, hora y quién lo hizo
    ...d.eliminaciones.map(x => ({
      fecha: x.fecha,
      titulo: x.tipo === 'RESTAURACION' ? `Restauración · ${x.usuario}` : `Eliminación (${ELIMINADO[x.tipo] ?? x.tipo.toLowerCase()}) · ${x.usuario}`,
      texto: x.descripcion,
      eliminacion: x.tipo !== 'RESTAURACION',
    })),
  ].sort((a, b) => (a.fecha < b.fecha ? 1 : -1))

  return (
    <Tarjeta titulo="Historial del caso">
      <ol className="relative border-l-2 border-red-100 ml-3 space-y-5">
        {eventos.map((e, i) => (
          <li key={i} className="ml-5">
            <span className={`absolute -left-[9px] w-4 h-4 rounded-full border-2 border-white ${e.eliminacion ? 'bg-gray-500' : e.anexo ? 'bg-green-600' : 'bg-sialeg'}`} />
            <p className="text-xs text-gray-500">{fechaHora(e.fecha)}</p>
            <p className="font-semibold text-gray-800">{e.titulo}</p>
            {e.texto && <p className="text-sm text-gray-600">{e.texto}</p>}
            {e.anexo && <button className="text-sm font-semibold text-sialeg-oscuro hover:underline cursor-pointer" onClick={() => abrirDocumento(`/api/anexos/${e.anexo.id}?ver=1`, e.anexo.nombre).catch(avisos.error)}>Ver archivo</button>}
            {e.doc && <button className="text-sm font-semibold text-sialeg-oscuro hover:underline cursor-pointer" onClick={() => abrirDocumento(`/api/transferencias/${e.doc}/documento`, 'Acta_transferencia.pdf').catch(avisos.error)}>Ver acta de transferencia</button>}
          </li>
        ))}
      </ol>
    </Tarjeta>
  )
}
