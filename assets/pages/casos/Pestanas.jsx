import { useEffect, useState } from 'react'
import { api, abrirDocumento, formulario } from '../../api/client'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import ContrapartesForm, { limpiarContrapartes } from '../../components/ContrapartesForm'
import BotonesDocumento from '../../components/Documentos'
import FirmaPad from '../../components/FirmaPad'
import PanelRevision from '../../components/PanelRevision'
import SubirArchivos from '../../components/SubirArchivos'
import { Alerta, AreaTexto, Boton, Dato, Entrada, Icono, Insignia, Modal, Selector, SelectorConOtro, SiNo, Tabla, Tarjeta, Vacio } from '../../components/ui'
import { useBorrador } from '../../hooks/useBorrador'
import { nombreDe, useCatalogos } from '../../hooks/useDatos'
import { aInputFechaHora, bytes, diasPara, fecha, fechaHora, hoyISO } from '../../utils/formato'

/** Envía un formulario y muestra el resultado. El error queda en «error» y también se avisa en pantalla */
export function useEnvio(recargar) {
  const avisos = useAvisos()
  const confirmar = useConfirmar()
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  const enviar = async (url, opciones, alTerminar) => {
    setEnviando(true); setError('')
    try {
      const r = await api(url, opciones)
      avisos.exito(r?.mensaje ?? 'Guardado.')
      alTerminar?.(r)
      recargar()
      return r
    } catch (e) {
      setError(e.message)
      avisos.error(e)
    } finally {
      setEnviando(false)
    }
  }
  /** Pregunta con la ventana de SIALEG y, si se acepta, elimina */
  const eliminar = async (url, pregunta) => {
    if (await confirmar(pregunta)) return enviar(url, { method: 'DELETE' })
  }
  return { enviar, eliminar, enviando, error, setError }
}

/** Texto según quién mira el caso: { PRACTICANTE, ASESOR, DIRECTOR, otro } */
export const segunRol = (d, t) => t[d.relacion] ?? t.otro

export const nombreProceso = p => p.radicado ?? 'Sin radicado'
const procesosOpc = d => d.procesos.map(p => ({ id: p.id, nombre: `${nombreProceso(p)} · ${p.tipo}` }))

function SoloLectura({ d }) {
  if (d.acciones.abierto) return null
  return <Alerta tipo="info" className="mb-4">El caso está {d.caso.estado === 'CERRADO' ? 'cerrado' : 'en solicitud de cierre'}: el expediente es de solo lectura.</Alerta>
}

// ======================= Contraparte y proceso judicial =======================
export function TabContraparte({ d, rad, recargar }) {
  const cat = useCatalogos()
  const puedeEditar = (d.acciones.gestionar || d.relacion === 'DIRECTOR') && d.acciones.activo
  const [editando, setEditando] = useState(false)
  const [lista, setLista] = useState([])
  const procVacio = { radicado: '', despacho: '', despachoOtro: '', tipo: '', tipoOtro: '', fechaInicio: hoyISO() }
  const [proc, setProc, bProc] = useBorrador(`caso:${rad}:proceso`, procVacio)
  const [archivosProc, setArchivosProc, bArchivosProc] = useBorrador(`caso:${rad}:proceso:archivos`, [])
  const [adjuntarA, setAdjuntarA] = useState(null)
  const [editarProc, setEditarProc] = useState(null)
  const { enviar, enviando, error } = useEnvio(recargar)
  const env2 = useEnvio(recargar)
  const avisos = useAvisos()
  const archivosDe = id => d.anexos.filter(a => String(a.procesoId) === String(id))

  const abrirEdicion = async () => {
    const e = await api(`/api/entrevistas/${rad}`).catch(() => null)
    setLista(limpiarContrapartes(e?.contrapartes ?? []))
    setEditando(true)
  }

  return (
    <div className="space-y-6">
      <SoloLectura d={d} />
      <Tarjeta titulo="Contraparte" acciones={puedeEditar && <Boton variante="secundario" tamano="sm" icono="pen" onClick={abrirEdicion}>Editar</Boton>}>
        {d.contrapartes.length === 0 ? <p className="text-sm text-gray-500">Sin contraparte (N/A).</p> : (
          <div className="grid md:grid-cols-2 gap-4">
            {d.contrapartes.map(c => (
              <div key={c.id} className="border border-gray-100 rounded-lg p-4">
                <p className="font-semibold text-gray-800 flex items-center gap-2"><Icono nombre={c.tipo === 'PERSONA' ? 'user' : 'folder'} className="w-4 h-4 text-sialeg" />{c.nombre}</p>
                <p className="text-xs text-gray-500 mb-2">{c.tipo === 'PERSONA' ? 'Persona' : 'Entidad'}{c.documento ? ` · ${c.tipoDocumento} ${c.documento}` : ''}</p>
                <div className="text-sm text-gray-700 space-y-0.5">
                  {c.direccion && <p>{c.direccion}</p>}
                  {c.celular && <p>Tel. {c.celular}</p>}
                  {c.email && <p>{c.email}</p>}
                  {c.representantes.map(r => <p key={r.id} className="text-xs text-gray-500">{r.tipo}: {r.nombre}</p>)}
                </div>
              </div>
            ))}
          </div>
        )}
      </Tarjeta>

      <Tarjeta titulo="Proceso judicial">
        {d.procesos.length === 0 ? <p className="text-sm text-gray-500 mb-4">{d.relacion === 'PRACTICANTE' && puedeEditar ? 'Aún no hay proceso judicial radicado (N/A). Si el caso llega a un despacho, regístralo abajo.' : 'Sin proceso judicial radicado (N/A).'}</p> : (
          <Tabla clave="id" filas={d.procesos} columnas={[
            { titulo: 'Radicado', render: p => p.radicado ? <span className="font-semibold">{p.radicado}</span> : <span className="text-gray-400 italic">Sin radicado</span> },
            { titulo: 'Tipo', campo: 'tipo' },
            { titulo: 'Despacho judicial', campo: 'despacho' },
            { titulo: 'Inicio', render: p => fecha(p.fechaInicio) },
            {
              titulo: 'Archivos', render: p => (
                <div className="flex flex-wrap gap-1.5">
                  {archivosDe(p.id).map(x => <BotonAnexo key={x.id} a={x} avisos={avisos} />)}
                  {puedeEditar && <Boton variante="fantasma" tamano="sm" icono="upload" onClick={() => setAdjuntarA(p)}>Adjuntar</Boton>}
                  {!puedeEditar && archivosDe(p.id).length === 0 && <span className="text-gray-400">—</span>}
                </div>
              ),
            },
            ...(puedeEditar ? [{ titulo: '', render: p => p.bloqueado ? <span className="inline-flex items-center gap-1 text-xs text-gray-500 whitespace-nowrap" title="El abogado asesor ya firmó una actuación de este proceso: no se puede modificar."><Icono nombre="lock" className="w-3.5 h-3.5" />Con actuación firmada</span> : <span className="flex gap-1"><Boton variante="fantasma" tamano="sm" icono="pen" aria-label="Editar proceso" onClick={() => setEditarProc({ id: p.id, radicado: p.radicado ?? '', tipo: p.tipoId, tipoOtro: p.tipoOtro ?? '', despacho: p.despachoId ?? 'OTRO', despachoOtro: p.despachoOtro ?? '', fechaInicio: p.fechaInicio.slice(0, 10) })} /><Boton variante="fantasma" tamano="sm" icono="trash" aria-label="Eliminar proceso" onClick={() => env2.eliminar(`/api/casos/${rad}/procesos/${p.id}`, { titulo: '¿Eliminar este proceso judicial?', detalle: `${nombreProceso(p)} · ${p.tipo}`, mensaje: 'Sus archivos pasarán a la papelera. Quedará registrado en el historial del caso con la fecha, la hora y tu nombre.' })} /></span> }] : []),
          ]} />
        )}
        {env2.error && <Alerta tipo="error" className="mt-3">{env2.error}</Alerta>}
        {puedeEditar && cat && (
          <div className="mt-4 border-t border-gray-100 pt-4">
            <p className="font-semibold text-gray-800 mb-3">Registrar proceso judicial</p>
            {error && <Alerta tipo="error" className="mb-3">{error}</Alerta>}
            <CamposProceso cat={cat} valor={proc} alCambiar={setProc} className="lg:grid-cols-4" />
            <div className="mt-3">
              <SubirArchivos etiqueta="Archivos del proceso (demanda, tutela, auto admisorio...) — opcional" archivos={archivosProc} alCambiar={setArchivosProc} />
            </div>
            <Boton className="mt-3" icono="plus" cargando={enviando}
              onClick={() => enviar(`/api/casos/${rad}/procesos`, { method: 'POST', form: formulario(proc, archivosProc) }, () => { bProc.limpiar(); bArchivosProc.limpiar() })}>
              Registrar proceso
            </Boton>
          </div>
        )}
      </Tarjeta>

      {editarProc && cat && (
        <Modal abierto titulo="Editar proceso judicial" alCerrar={() => setEditarProc(null)} pie={<>
          <Boton variante="secundario" onClick={() => setEditarProc(null)}>Cancelar</Boton>
          <Boton icono="check" cargando={env2.enviando} onClick={() => env2.enviar(`/api/casos/${rad}/procesos/${editarProc.id}`, { method: 'PUT', body: editarProc }, () => setEditarProc(null))}>Guardar cambios</Boton>
        </>}>
          {env2.error && <Alerta tipo="error" className="mb-3">{env2.error}</Alerta>}
          <CamposProceso cat={cat} valor={editarProc} alCambiar={setEditarProc} />
        </Modal>
      )}
      {adjuntarA && <SubirAnexoModal rad={rad} titulo={`Archivos del proceso (${nombreProceso(adjuntarA)})`} vinculo={{ proceso: adjuntarA.id }} tipo="DEMANDA" alCerrar={() => setAdjuntarA(null)} recargar={recargar} />}

      {editando && (
        <Modal abierto ancho="max-w-5xl" titulo="Editar contraparte" alCerrar={() => setEditando(false)} pie={<>
          <Boton variante="secundario" onClick={() => setEditando(false)}>Cancelar</Boton>
          <Boton icono="check" cargando={enviando} onClick={() => enviar(`/api/casos/${rad}/contrapartes`, { method: 'PUT', body: { contrapartes: lista } }, () => setEditando(false))}>Guardar</Boton>
        </>}>
          {error && <Alerta tipo="error" className="mb-3">{error}</Alerta>}
          <ContrapartesForm valor={lista} alCambiar={setLista} />
        </Modal>
      )}
    </div>
  )
}

function CamposProceso({ cat, valor, alCambiar, className = '' }) {
  const set = (k, v) => alCambiar({ ...valor, [k]: v })
  return (
    <div className={`grid sm:grid-cols-2 gap-3 items-start ${className}`}>
      <Entrada etiqueta="Radicado del proceso (opcional)" valor={valor.radicado} alCambiar={v => set('radicado', v.toUpperCase())} maxLength={50}
        placeholder="Como aparece en el despacho" ayuda="Si aún no lo tienes, déjalo vacío y agrégalo después." />
      <SelectorConOtro etiqueta="Tipo de proceso" requerido valor={valor.tipo} alCambiar={v => set('tipo', v)} opciones={cat.tiposProceso}
        valorOtro={valor.tipoOtro} alCambiarOtro={v => set('tipoOtro', v)} etiquetaOtro="¿Cuál tipo de proceso?" />
      <SelectorConOtro etiqueta="Despacho judicial" requerido valor={valor.despacho} alCambiar={v => set('despacho', v)}
        opciones={cat.despachos.map(x => ({ id: x.id, nombre: x.nombre }))} idOtro="OTRO" textoOtro="Otro despacho (escribirlo)"
        valorOtro={valor.despachoOtro} alCambiarOtro={v => set('despachoOtro', v)} etiquetaOtro="Nombre del despacho, fiscalía o entidad" maxOtro={500} />
      <Entrada etiqueta="Fecha de inicio" requerido type="date" valor={valor.fechaInicio} alCambiar={v => set('fechaInicio', v)} />
    </div>
  )
}

/** Enlaces a los archivos del proceso judicial para que el asesor los revise ahí mismo */
function ArchivosProceso({ archivos, avisos, titulo = 'Archivos del proceso judicial', detalle }) {
  return (
    <div>
      <p className="text-sm font-medium text-gray-700 mb-1">{titulo}</p>
      {detalle && <p className="text-sm text-gray-600 -mt-0.5 mb-1.5">{detalle}</p>}
      {archivos.length === 0 ? <p className="text-sm text-gray-500">No hay archivos adjuntos.</p> : <div className="flex flex-wrap gap-2">{archivos.map(x => <BotonAnexo key={x.id} a={x} avisos={avisos} />)}</div>}
    </div>
  )
}

// ======================= Actuaciones =======================
export function TabActuaciones({ d, rad, recargar }) {
  const [nueva, setNueva, bNueva] = useBorrador(`caso:${rad}:actuacion`, { fecha: hoyISO(), descripcion: '', proceso: '', infoUsuario: '' })
  const [corregir, setCorregir] = useState(null)
  const [archivosCorr, setArchivosCorr] = useState([])
  const [archivos, setArchivos, bArchivos] = useBorrador(`caso:${rad}:actuacion:archivos`, [])
  const [revisando, setRevisando] = useState(null)
  const { enviar, eliminar, enviando, error } = useEnvio(recargar)
  const avisos = useAvisos()
  const esAsesor = d.relacion === 'ASESOR'
  const anexosDe = id => d.anexos.filter(a => String(a.actuacionId) === String(id))

  const registrar = () => enviar(`/api/casos/${rad}/actuaciones`, { method: 'POST', form: formulario(nueva, archivos) }, () => {
    bNueva.limpiar(); bArchivos.limpiar()
  })

  return (
    <div className="space-y-6">
      <SoloLectura d={d} />
      <Tarjeta titulo="Control de actuaciones" acciones={<BotonesDocumento url={`/api/casos/${rad}/actuaciones/documento`} nombre={`Control_actuaciones_${rad}`} etiqueta="Control" />}>
        {d.actuaciones.length === 0 ? <Vacio icono="clipboard" titulo="Sin actuaciones" texto={d.acciones.gestionar ? 'Registra abajo cada gestión que hagas en el caso. Tu abogado(a) asesor(a) la revisará y la firmará.' : segunRol(d, { ASESOR: 'El abogado practicante aún no ha registrado actuaciones. Cada una que registre te llegará para tu concepto y firma.', otro: 'El abogado practicante aún no ha registrado actuaciones en este caso.' })} /> : (
          <ol className="space-y-3">
            {d.actuaciones.map(a => (
              <li key={a.id} className="border border-gray-100 rounded-xl p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                  <div className="min-w-0">
                    <p className="text-xs text-gray-500">{fecha(a.fecha)} · {a.practicante}{a.proceso ? ` · Proceso ${a.proceso}` : ''}</p>
                    <p className="text-gray-800 whitespace-pre-line">{a.descripcion}</p>
                    {a.infoUsuario && <p className="mt-2 text-sm bg-blue-50 text-blue-900 rounded-lg px-3 py-2"><b>Para el usuario{a.estado === 'APROBADA' ? '' : ' (se publica al aprobar)'}:</b> {a.infoUsuario}</p>}
                  </div>
                  <Insignia estado={a.estado} />
                </div>
                {anexosDe(a.id).length > 0 && (
                  <div className="flex flex-wrap gap-2 mt-2">
                    {anexosDe(a.id).map(x => <BotonAnexo key={x.id} a={x} avisos={avisos} />)}
                  </div>
                )}
                {a.concepto && (
                  <div className={`mt-3 rounded-lg px-3 py-2 text-sm ${a.vobo === 'SI' ? 'bg-green-50 text-green-900' : 'bg-orange-50 text-orange-900'}`}>
                    <b>{a.conceptoPropio ? `Tu concepto (${fecha(a.fechaRevision)})` : `Concepto del abogado asesor (${a.asesor}, ${fecha(a.fechaRevision)})`}:</b> {a.concepto}
                  </div>
                )}
                <div className="flex flex-wrap gap-2 mt-3">
                  {esAsesor && a.estado === 'PENDIENTE' && d.acciones.abierto && <Boton tamano="sm" icono="pen" onClick={() => setRevisando(a)}>Emitir concepto y firmar</Boton>}
                  {d.acciones.gestionar && a.estado !== 'APROBADA' && (
                    <Boton variante={a.estado === 'DEVUELTA' ? 'primario' : 'secundario'} tamano="sm" icono="pen" onClick={() => { setArchivosCorr([]); setCorregir({ id: a.id, fecha: a.fecha.slice(0, 10), descripcion: a.descripcion, proceso: a.procesoId ?? '', infoUsuario: a.infoUsuario ?? '' }) }}>{a.estado === 'DEVUELTA' ? 'Corregir y reenviar' : 'Editar'}</Boton>
                  )}
                  {d.acciones.gestionar && a.estado !== 'APROBADA' && (
                    <Boton variante="fantasma" tamano="sm" icono="trash" onClick={() => eliminar(`/api/actuaciones/${a.id}`, { titulo: '¿Eliminar esta actuación?', detalle: a.descripcion.slice(0, 140), mensaje: 'Sus soportes pasarán a la papelera. Quedará registrado en el historial del caso con la fecha, la hora y tu nombre.' })}>Eliminar</Boton>
                  )}
                </div>
              </li>
            ))}
          </ol>
        )}
      </Tarjeta>

      {d.acciones.gestionar && (
        <Tarjeta titulo="Registrar actuación">
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <CamposActuacion d={d} valor={nueva} alCambiar={setNueva} />
            <SubirArchivos etiqueta="Soportes (opcional)" archivos={archivos} alCambiar={setArchivos} />
            <Boton icono="plus" cargando={enviando} onClick={registrar}>Registrar actuación</Boton>
          </div>
        </Tarjeta>
      )}

      {corregir && (
        <Modal abierto titulo="Corregir actuación" alCerrar={() => setCorregir(null)} pie={<>
          <Boton variante="secundario" onClick={() => setCorregir(null)}>Cancelar</Boton>
          <Boton icono="check" cargando={enviando} onClick={() => enviar(`/api/actuaciones/${corregir.id}/editar`, { method: 'POST', form: formulario(corregir, archivosCorr) }, () => setCorregir(null))}>Guardar y enviar al abogado asesor</Boton>
        </>}>
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <CamposActuacion d={d} valor={corregir} alCambiar={setCorregir} />
            <SubirArchivos etiqueta="Agregar soportes (opcional)" archivos={archivosCorr} alCambiar={setArchivosCorr} />
          </div>
        </Modal>
      )}

      {revisando && (
        <Modal abierto titulo="Concepto del abogado asesor del área" alCerrar={() => setRevisando(null)}>
          <div className="space-y-4">
            <div className="bg-gray-50 rounded-lg p-3 text-sm whitespace-pre-line"><p className="text-xs text-gray-500">{fecha(revisando.fecha)}</p>{revisando.descripcion}</div>
            {revisando.infoUsuario && <div className="bg-blue-50 text-blue-900 rounded-lg p-3 text-sm"><p className="font-semibold">Texto que verá el usuario al aprobar</p><p className="whitespace-pre-line">{revisando.infoUsuario}</p></div>}
            <ArchivosProceso titulo="Soportes de la actuación" archivos={anexosDe(revisando.id)} avisos={avisos} />
            {d.procesos.filter(p => !revisando.procesoId || String(p.id) === String(revisando.procesoId)).map(p => (
              <ArchivosProceso key={p.id} titulo={`Proceso judicial ${nombreProceso(p)} · ${p.tipo}`} detalle={p.despacho && `Despacho judicial: ${p.despacho}`} archivos={d.anexos.filter(x => String(x.procesoId) === String(p.id))} avisos={avisos} />
            ))}
            <PanelRevision borrador={`actuacion:${revisando.id}`} etiquetaTexto="Concepto del abogado asesor" campo="concepto" conceptoObligatorio textoAprobar="Firmar actuación"
              alEnviar={async p => { const r = await api(`/api/actuaciones/${revisando.id}/revision`, { method: 'POST', body: p }); avisos.exito(r.mensaje); setRevisando(null); recargar() }} />
          </div>
        </Modal>
      )}
    </div>
  )
}

function CamposActuacion({ d, valor, alCambiar }) {
  const set = (k, v) => alCambiar({ ...valor, [k]: v })
  return (
    <>
      <div className="grid sm:grid-cols-3 gap-4">
        <Entrada etiqueta="Fecha" requerido type="date" max={hoyISO()} valor={valor.fecha} alCambiar={v => set('fecha', v)} />
        {d.procesos.length > 0 && <Selector className="sm:col-span-2" etiqueta="Proceso judicial (opcional)" valor={valor.proceso} alCambiar={v => set('proceso', v)} opciones={procesosOpc(d)} vacio="Sin proceso" />}
      </div>
      <AreaTexto etiqueta="Actuación del abogado practicante" requerido max={1500} filas={3} valor={valor.descripcion} alCambiar={v => set('descripcion', v)}
        ayuda="Ej.: radicación de derecho de petición, presentación de tutela, asesoría al usuario, solicitud de documentos..." />
      <AreaTexto etiqueta="Información para el usuario" requerido max={1000} filas={3} valor={valor.infoUsuario} alCambiar={v => set('infoUsuario', v)}
        ayuda="Lo que se hará en su proceso, en palabras sencillas. El usuario lo verá en la consulta pública cuando el abogado asesor apruebe la actuación: no escribas datos sensibles, direcciones ni radicados." />
    </>
  )
}

function BotonAnexo({ a, avisos }) {
  return (
    <button onClick={() => abrirDocumento(`/api/anexos/${a.id}?ver=1`, a.nombre).catch(avisos.error)}
      className="inline-flex items-center gap-1.5 text-xs bg-gray-50 hover:bg-gray-100 rounded-lg px-2.5 py-1 cursor-pointer">
      <Icono nombre="clip" className="w-3.5 h-3.5 text-gray-400" /> {a.nombre}
    </button>
  )
}

// ======================= Audiencias =======================
export function TabAudiencias({ d, rad, recargar }) {
  const cat = useCatalogos()
  const avisos = useAvisos()
  const vacia = { tipo: '', tipoOtro: '', fecha: '', lugar: '', descripcion: '', proceso: '' }
  const [nueva, setNueva, bNueva] = useBorrador(`caso:${rad}:audiencia`, vacia)
  const [editar, setEditar] = useState(null)
  const [acta, setActa] = useState(null)
  const { enviar, eliminar, enviando, error } = useEnvio(recargar)

  return (
    <div className="space-y-6">
      <SoloLectura d={d} />
      <Tarjeta titulo="Audiencias">
        {d.audiencias.length === 0 ? <Vacio icono="gavel" titulo="Sin audiencias" texto={d.acciones.gestionar ? 'Programa abajo las audiencias del caso: el sistema avisa por correo y en la app 3 días y 1 día antes.' : 'No hay audiencias programadas en este caso.'} /> : (
          <ul className="space-y-3">
            {d.audiencias.map(a => {
              const dias = diasPara(a.fecha)
              const anexos = d.anexos.filter(x => String(x.audienciaId) === String(a.id))
              return (
                <li key={a.id} className="border border-gray-100 rounded-xl p-4">
                  <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                      <p className="font-semibold text-gray-800">{a.tipo}</p>
                      <p className="text-sm text-gray-600">{fechaHora(a.fecha)}{a.lugar ? ` · ${a.lugar}` : ''}</p>
                      {a.estado === 'PROGRAMADA' && dias !== null && (
                        <p className={`text-xs font-semibold mt-1 ${dias < 0 ? 'text-orange-700' : dias <= 3 ? 'text-sialeg' : 'text-blue-700'}`}>
                          {dias < 0 ? (d.acciones.gestionar ? 'Ya pasó: registra el resultado y adjunta el acta' : 'Ya pasó: el abogado practicante aún no registra el resultado ni el acta') : dias === 0 ? 'Es hoy' : dias === 1 ? 'Es mañana' : `Faltan ${dias} días`}
                        </p>
                      )}
                    </div>
                    <Insignia estado={a.estado} />
                  </div>
                  <p className="text-sm text-gray-700 mt-2">{a.descripcion}</p>
                  {a.resultado && <p className="text-sm bg-green-50 text-green-900 rounded-lg px-3 py-2 mt-2"><b>Resultado:</b> {a.resultado}</p>}
                  {anexos.length > 0 && <div className="flex flex-wrap gap-2 mt-2">{anexos.map(x => <BotonAnexo key={x.id} a={x} avisos={avisos} />)}</div>}
                  {d.acciones.gestionar && (
                    <div className="flex flex-wrap gap-2 mt-3">
                      <Boton variante="secundario" tamano="sm" icono="pen" onClick={() => setEditar({ ...a, fecha: aInputFechaHora(a.fecha), resultado: a.resultado ?? '' })}>Actualizar / resultado</Boton>
                      <Boton variante="secundario" tamano="sm" icono="upload" onClick={() => setActa(a)}>Adjuntar acta o grabación</Boton>
                      {anexos.length === 0 && <Boton variante="fantasma" tamano="sm" icono="trash" onClick={() => eliminar(`/api/audiencias/${a.id}`, { titulo: '¿Eliminar esta audiencia?', detalle: `${a.tipo} · ${fechaHora(a.fecha)}`, mensaje: 'Quedará registrado en el historial del caso con la fecha, la hora y tu nombre.' })}>Eliminar</Boton>}
                    </div>
                  )}
                </li>
              )
            })}
          </ul>
        )}
      </Tarjeta>

      {d.acciones.gestionar && cat && (
        <Tarjeta titulo="Programar audiencia">
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
              <SelectorConOtro etiqueta="Tipo de audiencia" requerido valor={nueva.tipo} alCambiar={v => setNueva({ ...nueva, tipo: v })} opciones={cat.tiposAudiencia}
                valorOtro={nueva.tipoOtro} alCambiarOtro={v => setNueva({ ...nueva, tipoOtro: v })} etiquetaOtro="¿Cuál audiencia o diligencia?" maxOtro={200} />
              <Entrada etiqueta="Fecha y hora" requerido type="datetime-local" valor={nueva.fecha} alCambiar={v => setNueva({ ...nueva, fecha: v })} />
              {d.procesos.length > 0 && <Selector etiqueta="Proceso (opcional)" valor={nueva.proceso} alCambiar={v => setNueva({ ...nueva, proceso: v })} opciones={procesosOpc(d)} vacio="Sin proceso" />}
              <Entrada className="sm:col-span-2 lg:col-span-3" etiqueta="Lugar o enlace de la audiencia virtual" valor={nueva.lugar} alCambiar={v => setNueva({ ...nueva, lugar: v })} maxLength={300} />
            </div>
            <AreaTexto etiqueta="Descripción" requerido max={500} filas={2} valor={nueva.descripcion} alCambiar={v => setNueva({ ...nueva, descripcion: v })} />
            <Boton icono="calendar" cargando={enviando} onClick={() => enviar(`/api/casos/${rad}/audiencias`, { method: 'POST', body: nueva }, () => bNueva.limpiar())}>Programar y notificar</Boton>
          </div>
        </Tarjeta>
      )}

      {editar && cat && (
        <Modal abierto titulo="Actualizar audiencia" alCerrar={() => setEditar(null)} pie={<>
          <Boton variante="secundario" onClick={() => setEditar(null)}>Cancelar</Boton>
          <Boton icono="check" cargando={enviando} onClick={() => enviar(`/api/audiencias/${editar.id}`, { method: 'PUT', body: { estado: editar.estado, fecha: editar.fecha, tipo: editar.tipoId, tipoOtro: editar.tipoOtro, lugar: editar.lugar, descripcion: editar.descripcion, proceso: editar.proceso, resultado: editar.resultado } }, () => setEditar(null))}>Guardar</Boton>
        </>}>
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <Selector etiqueta="Estado" valor={editar.estado} alCambiar={v => setEditar({ ...editar, estado: v })} vacio={false}
              opciones={[{ id: 'PROGRAMADA', nombre: 'Programada' }, { id: 'REALIZADA', nombre: 'Realizada' }, { id: 'APLAZADA', nombre: 'Aplazada' }, { id: 'CANCELADA', nombre: 'Cancelada' }]} />
            <Entrada etiqueta="Fecha y hora (si se reprograma, se vuelve a notificar)" type="datetime-local" valor={editar.fecha} alCambiar={v => setEditar({ ...editar, fecha: v })} />
            <Entrada etiqueta="Lugar o enlace" valor={editar.lugar ?? ''} alCambiar={v => setEditar({ ...editar, lugar: v })} />
            <AreaTexto etiqueta="Resultado de la audiencia" requerido={editar.estado === 'REALIZADA'} max={1500} filas={3} valor={editar.resultado} alCambiar={v => setEditar({ ...editar, resultado: v })} />
          </div>
        </Modal>
      )}
      {acta && <SubirAnexoModal rad={rad} titulo={`Acta de la audiencia del ${fecha(acta.fecha)}`} vinculo={{ audiencia: acta.id }} tipo="ACTA_AUDIENCIA" alCerrar={() => setActa(null)} recargar={recargar} />}
    </div>
  )
}

// ======================= Conciliaciones =======================
export function TabConciliaciones({ d, rad, recargar }) {
  const avisos = useAvisos()
  const vacia = { fecha: '', descripcion: '', resultado: '' }
  const [nueva, setNueva, bNueva] = useBorrador(`caso:${rad}:conciliacion`, vacia)
  const [archivos, setArchivos, bArchivos] = useBorrador(`caso:${rad}:conciliacion:archivos`, [])
  const { enviar, eliminar, enviando, error } = useEnvio(recargar)
  const RES = [{ id: 'ACUERDO_TOTAL', nombre: 'Acuerdo total' }, { id: 'ACUERDO_PARCIAL', nombre: 'Acuerdo parcial' }, { id: 'SIN_ACUERDO', nombre: 'Sin acuerdo' }, { id: 'INASISTENCIA', nombre: 'Inasistencia de una de las partes' }, { id: 'INASISTENCIA_AMBAS', nombre: 'No asisten las dos partes' }]

  return (
    <div className="space-y-6">
      <SoloLectura d={d} />
      {d.caso.conciliable === 'SI' && d.conciliaciones.length === 0 && <Alerta tipo="aviso">El caso es conciliable: para poder cerrarlo debe registrarse al menos una conciliación.</Alerta>}
      <Tarjeta titulo="Conciliaciones">
        {d.conciliaciones.length === 0 ? <Vacio icono="handshake" titulo="Sin conciliaciones" texto={d.acciones.gestionar ? 'Registra abajo cada conciliación y su resultado.' : 'No se han registrado conciliaciones en este caso.'} /> : (
          <ul className="space-y-3">
            {d.conciliaciones.map(c => {
              const anexos = d.anexos.filter(x => String(x.conciliacionId) === String(c.id))
              return (
                <li key={c.id} className="border border-gray-100 rounded-xl p-4">
                  <div className="flex flex-wrap justify-between gap-2">
                    <p className="text-sm text-gray-600">{fechaHora(c.fecha)} · {c.practicante}</p>
                    <Insignia estado={c.resultado} />
                  </div>
                  <p className="text-gray-800 mt-1">{c.descripcion}</p>
                  {anexos.length > 0 && <div className="flex flex-wrap gap-2 mt-2">{anexos.map(x => <BotonAnexo key={x.id} a={x} avisos={avisos} />)}</div>}
                  {d.acciones.gestionar && <Boton className="mt-2" variante="fantasma" tamano="sm" icono="trash" onClick={() => eliminar(`/api/conciliaciones/${c.id}`, { titulo: '¿Eliminar esta conciliación?', detalle: fechaHora(c.fecha), mensaje: 'Su constancia pasará a la papelera. Quedará registrado en el historial del caso con la fecha, la hora y tu nombre.' })}>Eliminar</Boton>}
                </li>
              )
            })}
          </ul>
        )}
      </Tarjeta>
      {d.acciones.gestionar && (
        <Tarjeta titulo="Registrar conciliación">
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <div className="grid sm:grid-cols-2 gap-4">
              <Entrada etiqueta="Fecha y hora" requerido type="datetime-local" valor={nueva.fecha} alCambiar={v => setNueva({ ...nueva, fecha: v })} />
              <Selector etiqueta="Resultado" requerido valor={nueva.resultado} alCambiar={v => setNueva({ ...nueva, resultado: v })} opciones={RES} />
            </div>
            <AreaTexto etiqueta="Descripción / acuerdos" requerido max={1500} filas={3} valor={nueva.descripcion} alCambiar={v => setNueva({ ...nueva, descripcion: v })} />
            <SubirArchivos etiqueta="Acta o constancia de conciliación" archivos={archivos} alCambiar={setArchivos} />
            <Boton icono="plus" cargando={enviando} onClick={() => enviar(`/api/casos/${rad}/conciliaciones`, { method: 'POST', form: formulario(nueva, archivos) }, () => { bNueva.limpiar(); bArchivos.limpiar() })}>Registrar conciliación</Boton>
          </div>
        </Tarjeta>
      )}
    </div>
  )
}

// ======================= Anexos =======================
function SubirAnexoModal({ rad, titulo, vinculo = {}, tipo: tipoInicial = 'EVIDENCIA', alCerrar, recargar }) {
  const cat = useCatalogos()
  const [tipo, setTipo] = useState(tipoInicial)
  const [descripciones, setDescripciones] = useState([])
  const [archivos, setArchivos] = useState([])
  const { enviar, enviando, error } = useEnvio(recargar)
  return (
    <Modal abierto titulo={titulo} alCerrar={alCerrar} pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="upload" cargando={enviando} disabled={!archivos.length}
        onClick={() => enviar(`/api/casos/${rad}/anexos`, { method: 'POST', form: formulario({ tipo, descripciones, ...vinculo }, archivos) }, alCerrar)}>Subir</Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        {cat && <Selector etiqueta="Tipo de anexo" valor={tipo} alCambiar={setTipo} opciones={cat.tiposAnexo} vacio={false} />}
        <SubirArchivos archivos={archivos} alCambiar={setArchivos} descripciones={descripciones} alCambiarDescripciones={setDescripciones} />
      </div>
    </Modal>
  )
}

export function TabAnexos({ d, rad, recargar }) {
  const cat = useCatalogos()
  const avisos = useAvisos()
  const [subir, setSubir] = useState(false)
  const { enviar, eliminar } = useEnvio(recargar)
  const puedeSubir = d.relacion === 'PRACTICANTE' && d.caso.estado !== 'CERRADO'
  // Restaura el practicante del caso (mientras esté abierto) o la dirección
  const puedeRestaurar = d.relacion === 'DIRECTOR' || puedeSubir
  const icono = m => (m.startsWith('image/') ? 'eye' : m.startsWith('audio/') || m.startsWith('video/') ? 'clock' : 'doc')

  return (
    <div className="space-y-6">
    <Tarjeta titulo="Anexos y evidencias" acciones={puedeSubir && <Boton tamano="sm" icono="upload" onClick={() => setSubir(true)}>Subir anexos</Boton>} sinPadding>
      <Tabla
        filas={d.anexos}
        vacio={<Vacio icono="clip" titulo="Sin anexos" texto={puedeSubir ? 'Sube aquí documentos, fotos, audios o videos que sirvan como evidencia del caso.' : 'El expediente aún no tiene anexos.'} />}
        columnas={[
          { titulo: 'Anexo', render: a => <span className="flex items-center gap-2"><Icono nombre={icono(a.mime)} className="w-4 h-4 text-gray-400" /><span><span className="font-semibold text-gray-800">{a.descripcion}</span><br /><span className="text-xs text-gray-500">{a.nombre}</span></span></span> },
          { titulo: 'Tipo', render: a => nombreDe(cat?.tiposAnexo, a.tipo) },
          { titulo: 'Vinculado a', render: a => a.audienciaId ? 'Audiencia' : a.conciliacionId ? 'Conciliación' : a.actuacionId ? 'Actuación' : a.cierreId ? 'Cierre' : a.procesoId ? `Proceso ${a.proceso}` : 'Expediente' },
          { titulo: 'Tamaño', render: a => bytes(a.tamano) },
          { titulo: 'Fecha', render: a => fecha(a.fecha) },
          {
            titulo: '', render: a => (
              <div className="flex gap-1 justify-end">
                <Boton variante="fantasma" tamano="sm" icono="eye" aria-label="Ver" onClick={() => abrirDocumento(`/api/anexos/${a.id}?ver=1`, a.nombre).catch(avisos.error)} />
                <Boton variante="fantasma" tamano="sm" icono="download" aria-label="Descargar" onClick={() => abrirDocumento(`/api/anexos/${a.id}`, a.nombre).catch(avisos.error)} />
                {puedeSubir && <Boton variante="fantasma" tamano="sm" icono="trash" aria-label="Eliminar" onClick={() => eliminar(`/api/anexos/${a.id}`, { titulo: '¿Enviar este archivo a la papelera?', detalle: a.descripcion, mensaje: 'Podrás restaurarlo desde la papelera si fue un error. Quedará registrado en el historial del caso con la fecha, la hora y tu nombre.', aceptar: 'Sí, enviar a la papelera' })} />}
              </div>
            ),
          },
        ]}
      />
      {subir && <SubirAnexoModal rad={rad} titulo="Subir anexos al expediente" alCerrar={() => setSubir(false)} recargar={recargar} />}
    </Tarjeta>

    {d.papelera.length > 0 && (
      <Tarjeta titulo={`Papelera (${d.papelera.length})`} sinPadding>
        <p className="px-5 pt-4 text-sm text-gray-600">
          Los anexos eliminados no se borran: quedan aquí como respaldo. Si alguno se eliminó por equivocación, restáuralo.
        </p>
        <Tabla
          filas={d.papelera}
          columnas={[
            { titulo: 'Anexo', render: a => <span className="flex items-center gap-2 text-gray-500"><Icono nombre={icono(a.mime)} className="w-4 h-4" /><span><span className="font-semibold line-through decoration-gray-300">{a.descripcion}</span><br /><span className="text-xs">{a.nombre}</span></span></span> },
            { titulo: 'Tamaño', render: a => bytes(a.tamano) },
            { titulo: 'Eliminado', render: a => <span className="whitespace-nowrap">{fechaHora(a.fechaEliminacion)}<br /><span className="text-xs text-gray-500">{a.eliminadoPor}</span></span> },
            {
              titulo: '', render: a => (
                <div className="flex gap-1 justify-end">
                  <Boton variante="fantasma" tamano="sm" icono="eye" aria-label="Ver" onClick={() => abrirDocumento(`/api/anexos/${a.id}?ver=1`, a.nombre).catch(avisos.error)} />
                  {puedeRestaurar && <Boton variante="secundario" tamano="sm" icono="back" onClick={() => enviar(`/api/anexos/${a.id}/restaurar`, { method: 'POST' })}>Restaurar</Boton>}
                </div>
              ),
            },
          ]}
        />
      </Tarjeta>
    )}
    </div>
  )
}

// ======================= Cierre =======================
export function TabCierre({ d, rad, recargar }) {
  const [faltantes, setFaltantes] = useState(null)
  const avisos = useAvisos()
  const vacia = { justificacion: '', medioNotificacion: '', fechaAviso: hoyISO(), devolucionDocumentos: '', fechaDevolucion: '', documentosDevueltos: '', razonesNoDevolucion: '', constanciaUsuario: '' }
  const [f, setF, bF] = useBorrador(`caso:${rad}:cierre`, vacia)
  const [firmaUsuario, setFirmaUsuario, bFirma] = useBorrador(`caso:${rad}:cierre:firma`, null)
  const [archivos, setArchivos, bArchivos] = useBorrador(`caso:${rad}:cierre:archivos`, [])
  const { enviar, enviando, error } = useEnvio(recargar)
  const set = (k, v) => setF({ ...f, [k]: v })
  const puedeSolicitar = d.acciones.gestionar && d.caso.estado === 'EN_TRAMITE'
  const enRevision = d.cierres.find(x => ['REVISION_ASESOR', 'REVISION_DIRECTOR'].includes(x.estado))

  useEffect(() => {
    if (puedeSolicitar) api(`/api/casos/${rad}/cierre/requisitos`).then(r => setFaltantes(r.faltantes)).catch(() => setFaltantes([]))
  }, [rad, d])

  const revisar = (url, p) => api(url, { method: 'POST', body: p }).then(r => { avisos.exito(r.mensaje); recargar() })

  return (
    <div className="space-y-6">
      {d.caso.estado === 'CERRADO' && <Alerta tipo="exito">El caso fue cerrado el {fecha(d.caso.fechaCierre)} con la aprobación de la dirección.</Alerta>}

      {d.cierres.length > 0 && (
        <Tarjeta titulo="Solicitudes de cierre">
          <ul className="space-y-4">
            {d.cierres.map(c => (
              <li key={c.id} className="border border-gray-100 rounded-xl p-4 space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <p className="text-sm text-gray-600">Solicitada el {fechaHora(c.fecha)} · Notificación: {c.medioNotificacion} ({fecha(c.fechaAviso)})</p>
                  <div className="flex items-center gap-2"><Insignia estado={c.estado} /><BotonesDocumento url={`/api/cierres/${c.id}/documento`} nombre={`Cierre_${rad}`} etiqueta="Plantilla" /></div>
                </div>
                <Dato etiqueta="Justificación jurídica" valor={c.justificacion} />
                <div className="grid sm:grid-cols-2 gap-3 text-sm">
                  {c.voboAsesor && <p className={c.voboAsesor === 'SI' ? 'text-green-800' : 'text-orange-800'}><b>Abogado(a) asesor(a):</b> {c.voboAsesor === 'SI' ? 'aprobó' : 'devolvió'} ({fecha(c.fechaAsesor)}){c.obsAsesor ? ` — ${c.obsAsesor}` : ''}</p>}
                  {c.voboDirector && <p className={c.voboDirector === 'SI' ? 'text-green-800' : 'text-orange-800'}><b>Dirección:</b> {c.voboDirector === 'SI' ? 'aprobó' : 'devolvió'} ({fecha(c.fechaDirector)}){c.obsDirector ? ` — ${c.obsDirector}` : ''}</p>}
                </div>
                {c.estado === 'REVISION_ASESOR' && d.relacion === 'ASESOR' && (
                  <PanelRevision borrador={`cierre:${c.id}:asesor`} titulo="Revisión del abogado asesor" textoAprobar="Aprobar cierre y firmar" alEnviar={p => revisar(`/api/cierres/${c.id}/revision-asesor`, p)} />
                )}
                {c.estado === 'REVISION_DIRECTOR' && d.acciones.aprobar && (
                  <PanelRevision borrador={`cierre:${c.id}:direccion`} titulo="Aprobación de la dirección" textoAprobar="Aprobar, firmar y cerrar el caso" alEnviar={p => revisar(`/api/cierres/${c.id}/revision-director`, p)} />
                )}
              </li>
            ))}
          </ul>
        </Tarjeta>
      )}

      {d.caso.estado === 'SUSPENDIDO' && <Alerta tipo="aviso">El caso está suspendido: el cierre se puede solicitar cuando vuelva a estar en trámite.</Alerta>}
      {puedeSolicitar && !enRevision && (
        <Tarjeta titulo="Solicitud de cierre del caso">
          <div className="space-y-5">
            {faltantes?.length > 0 && (
              <Alerta tipo="aviso">
                <p className="font-semibold mb-1">Antes de solicitar el cierre:</p>
                <ul className="list-disc ml-5">{faltantes.map(x => <li key={x}>{x}</li>)}</ul>
              </Alerta>
            )}
            {error && <Alerta tipo="error">{error}</Alerta>}
            <AreaTexto etiqueta="II. Justificación del cierre del caso o proceso (justificar jurídicamente)" requerido max={1500} filas={4} valor={f.justificacion} alCambiar={v => set('justificacion', v)} />
            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <Entrada etiqueta="Medio de notificación al usuario" requerido placeholder="WhatsApp, llamada, correo..." valor={f.medioNotificacion} alCambiar={v => set('medioNotificacion', v)} maxLength={100} />
              <Entrada etiqueta="Fecha del aviso" requerido type="date" valor={f.fechaAviso} alCambiar={v => set('fechaAviso', v)} />
              <SiNo etiqueta="¿Hizo devolución de documentos?" requerido valor={f.devolucionDocumentos} alCambiar={v => set('devolucionDocumentos', v)} />
              {f.devolucionDocumentos === 'SI' && <Entrada etiqueta="Fecha de devolución" requerido type="date" valor={f.fechaDevolucion} alCambiar={v => set('fechaDevolucion', v)} />}
            </div>
            {f.devolucionDocumentos === 'SI' && <AreaTexto etiqueta="IV. Documentos devueltos (uno por línea; dejar fotocopia en el expediente)" requerido max={1000} valor={f.documentosDevueltos} alCambiar={v => set('documentosDevueltos', v)} />}
            {f.devolucionDocumentos === 'NO' && <AreaTexto etiqueta="Razones por las que no se devolvieron documentos" requerido max={1000} filas={2} valor={f.razonesNoDevolucion} alCambiar={v => set('razonesNoDevolucion', v)} />}
            <div className="grid lg:grid-cols-2 gap-6">
              <FirmaPad etiqueta="V. Firma del usuario(a) (si está presente)" valor={firmaUsuario} alCambiar={setFirmaUsuario} />
              <div className="space-y-4">
                <AreaTexto etiqueta="Constancia si el usuario no firma" requerido={!firmaUsuario} max={300} filas={2} valor={f.constanciaUsuario} alCambiar={v => set('constanciaUsuario', v)} ayuda="Ej.: Notificación por WhatsApp. Adjunta la prueba." />
                <SubirArchivos etiqueta="Prueba de la notificación del cierre" archivos={archivos} alCambiar={setArchivos} />
              </div>
            </div>
            <Boton icono="check" cargando={enviando} disabled={faltantes?.length > 0}
              onClick={() => enviar(`/api/casos/${rad}/cierre`, { method: 'POST', form: formulario({ ...f, firmaUsuario }, archivos) }, () => { bF.limpiar(); bArchivos.limpiar(); bFirma.limpiar() })}>
              Enviar solicitud de cierre al abogado asesor
            </Boton>
          </div>
        </Tarjeta>
      )}

      {!puedeSolicitar && d.cierres.length === 0 && <Tarjeta><Vacio icono="lock" titulo="Sin solicitudes de cierre" texto={segunRol(d, { PRACTICANTE: 'Aún no has solicitado el cierre de este caso.', ASESOR: 'El abogado practicante aún no ha solicitado el cierre. Cuando lo haga, te llegará para tu visto bueno.', DIRECTOR: d.acciones.aprobar ? 'Aún no hay solicitud de cierre. Te llegará para tu aprobación después del visto bueno del abogado asesor.' : 'Aún no se ha solicitado el cierre de este caso.', otro: 'Aún no se ha solicitado el cierre de este caso.' })} /></Tarjeta>}
    </div>
  )
}
