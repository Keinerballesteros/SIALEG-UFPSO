import { useMemo, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { api, abrirDocumento } from '../../api/client'
import { useAvisos } from '../../components/Avisos'
import BotonesDocumento from '../../components/Documentos'
import ElegirEstudiante from '../../components/ElegirEstudiante'
import PanelRevision from '../../components/PanelRevision'
import { Alerta, Boton, Cargando, Dato, Icono, Insignia, Selector, SiNo, Tarjeta, TituloPagina } from '../../components/ui'
import { nombreDe, useCatalogos, useDatos } from '../../hooks/useDatos'
import { bytes, dinero, fecha, fechaHora } from '../../utils/formato'

export default function EntrevistaDetallePage() {
  const { rad } = useParams()
  const navigate = useNavigate()
  const avisos = useAvisos()
  const cat = useCatalogos()
  const { datos: d, cargando, error, recargar } = useDatos(`/api/entrevistas/${rad}`)

  if (error) return <Alerta tipo="error">{error}</Alerta>
  if (cargando && !d) return <Cargando />
  if (!d || !cat) return null

  const s = d.solicitante
  const e = d.entrevista
  const enviar = async (url, payload) => {
    const r = await api(url, { method: 'POST', body: payload })
    avisos.exito(r.mensaje)
    recargar()
  }

  return (
    <div className="w-full space-y-6">
      <TituloPagina titulo={`Entrevista ${d.radicado}`} subtitulo={`${fechaHora(d.fecha)} · Abogado(a) practicante: ${d.practicante}`}>
        <Boton variante="secundario" icono="back" onClick={() => navigate('/entrevistas')}>Volver</Boton>
        {d.acciones.editar && <Boton icono="pen" onClick={() => navigate(`/entrevistas/${rad}/editar`)}>{['BORRADOR', 'DEVUELTO'].includes(d.estado) ? 'Editar y enviar' : 'Editar'}</Boton>}
        {d.acciones.verCaso && <Boton variante="suave" icono="folder" onClick={() => navigate(`/casos/${rad}`)}>Ver caso</Boton>}
      </TituloPagina>

      <div className="flex flex-wrap items-center gap-3">
        {(() => {
          const ac = d.acciones
          const turno = ac.aprobarDirector ? 'Pendiente de tu revisión' : ac.revisarAsesor ? 'Pendiente de tu revisión y firma' : ac.asignar ? 'Pendiente de que la asignes'
            : ac.editar && d.estado === 'BORRADOR' ? 'Pendiente de que la envíes' : ac.editar && d.estado === 'DEVUELTO' ? 'Pendiente de tu corrección' : null
          return <Insignia estado={turno ? 'TU_TURNO' : d.estado} texto={turno ?? d.estadoTexto} className="text-sm" />
        })()}
        <BotonesDocumento url={`/api/entrevistas/${rad}/documento`} nombre={`Entrevista_${rad}`} etiqueta="Acta y entrevista" />
      </div>

      {d.acciones.revisarAsesor && (
        <PanelRevision borrador={`entrevista:${rad}:asesor`} titulo="Revisión del abogado asesor" alEnviar={p => enviar(`/api/entrevistas/${rad}/revision-asesor`, p)} textoAprobar="Aprobar y firmar el acta" />
      )}
      {d.asignacion && <Alerta tipo="info">{d.relacion === 'ASESOR' ? <>Abogado(a) practicante: <b>{d.asignacion.practicante}</b>.</>
        : d.relacion === 'PRACTICANTE' ? <>Abogado(a) asesor(a): <b>{d.asignacion.asesor}</b>.</>
        : <>Caso asignado a <b>{d.asignacion.practicante}</b> con el abogado(a) asesor(a) <b>{d.asignacion.asesor}</b>.</>}</Alerta>}
      {d.acciones.editar && !['BORRADOR', 'DEVUELTO'].includes(d.estado) && <Alerta tipo="info">Puedes editar la entrevista hasta que el abogado asesor le dé su visto bueno.</Alerta>}
      {d.acciones.asignar && <Asignar d={d} alEnviar={p => enviar(`/api/entrevistas/${rad}/asignar`, p)} />}
      {d.acciones.aprobarDirector && <AprobacionDirector d={d} alEnviar={p => enviar(`/api/entrevistas/${rad}/revision-director`, p)} />}

      {d.revisiones.length > 0 && (
        <Tarjeta titulo="Revisiones">
          <ul className="space-y-3">
            {d.revisiones.map((r, i) => (
              <li key={i} className="flex gap-3">
                <span className={`mt-0.5 w-8 h-8 rounded-full grid place-items-center shrink-0 ${r.vobo === 'SI' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700'}`}>
                  <Icono nombre={r.vobo === 'SI' ? 'check' : 'back'} className="w-4 h-4" />
                </span>
                <div>
                  <p className="text-sm font-semibold text-gray-800">{r.rol === 'ASESOR' ? 'Abogado(a) asesor(a)' : 'Dirección'}: {r.nombre} — {r.vobo === 'SI' ? 'aprobó y firmó' : 'devolvió'}</p>
                  <p className="text-xs text-gray-500">{fechaHora(r.fecha)}</p>
                  {r.observaciones && <p className="text-sm text-gray-700 mt-1">{r.observaciones}</p>}
                </div>
              </li>
            ))}
          </ul>
        </Tarjeta>
      )}

      <Tarjeta titulo="I. Datos del usuario">
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <Dato etiqueta="Nombre" valor={[s.nombre1, s.nombre2, s.apellido1, s.apellido2].filter(Boolean).join(' ')} />
          <Dato etiqueta="Documento" valor={`${s.tipoDocumento} ${s.nrodi}`} />
          <Dato etiqueta="Fecha de nacimiento" valor={fecha(s.fechaNacimiento)} />
          <Dato etiqueta="Nacionalidad" valor={s.nacionalidad === 'OTR' && s.paisOtro ? s.paisOtro : nombreDe(cat.paises, s.nacionalidad)} />
          <Dato etiqueta="Teléfono" valor={s.celular} />
          <Dato etiqueta="Correo" valor={s.email} />
          <Dato etiqueta="Dirección" valor={`${s.direccion ?? ''} · ${nombreDe(cat.municipios, s.municipio)}`} />
          <Dato etiqueta="Estrato / SISBÉN" valor={`${nombreDe(cat.estratos, s.condicionSocial)} · ${s.grupoSisben ?? 'N/A'}`} />
          <Dato etiqueta="Ocupación" valor={s.ocupacion === 'OTR' && s.ocupacionOtra ? `Otra: ${s.ocupacionOtra}` : nombreDe(cat.ocupaciones, s.ocupacion)} />
          <Dato etiqueta="Estudios" valor={nombreDe(cat.nivelesAcademicos, s.nivelAcademico)} />
          <Dato etiqueta="Discapacidad" valor={s.discapacidades.map(x => nombreDe(cat.discapacidades, x)).join(', ') || 'No'} />
          <Dato etiqueta="Poblaciones" valor={s.poblaciones.map(x => nombreDe(cat.poblaciones, x)).join(', ') || 'N/A'} />
        </div>
      </Tarjeta>

      <Tarjeta titulo="Entrevista">
        <div className="space-y-4">
          <div className="grid sm:grid-cols-3 gap-4">
            <Dato etiqueta="Área" valor={nombreDe(cat.areas, e.area)} />
            <Dato etiqueta="Caso VBG" valor={e.esVbg ? 'Sí' : 'No'} />
            <Dato etiqueta="Cuantía" valor={e.cuantia ? dinero(e.cuantia) : 'N/A'} />
          </div>
          <Dato etiqueta="Hechos" valor={e.hechos} />
          <Dato etiqueta="Pretensiones" valor={e.pretensiones} />
          <Dato etiqueta="Problema jurídico" valor={e.problemaJuridico} />
          <Dato etiqueta="Concepto del abogado practicante" valor={e.concepto} />
          <div className="grid sm:grid-cols-3 gap-4">
            <Dato etiqueta="¿La ley exige requisito de procedibilidad?" valor={e.requisitoProcedibilidad === 'SI' ? 'Sí' : e.requisitoProcedibilidad === 'NO' ? 'No' : '—'} />
            <Dato etiqueta="¿Es posible conciliar?" valor={e.conciliable === 'SI' ? 'Sí' : e.conciliable === 'NO' ? 'No' : '—'} />
            <Dato etiqueta="Orientación" valor={e.orientacion || 'N/A'} />
          </div>
          <Dato etiqueta="Contraparte" valor={d.contrapartes.map(c => c.tipo === 'PERSONA' ? `${c.nombre1} ${c.apellido1} (persona)` : `${c.nombre} (entidad)`).join('\n') || 'N/A'} />
          <Dato etiqueta="Pruebas y documentos" valor={e.pruebas || 'N/A'} />
          {d.anexos.length > 0 && (
            <div>
              <p className="text-xs text-gray-500 mb-1">Anexos</p>
              <div className="flex flex-wrap gap-2">
                {d.anexos.map(a => (
                  <button key={a.id} onClick={() => abrirDocumento(`/api/anexos/${a.id}?ver=1`, a.nombre).catch(avisos.error)}
                    className="inline-flex items-center gap-2 text-sm bg-gray-50 hover:bg-gray-100 rounded-lg px-3 py-1.5 cursor-pointer">
                    <Icono nombre="clip" className="w-4 h-4 text-gray-400" />{a.nombre} <span className="text-xs text-gray-500">{bytes(a.tamano)}</span>
                  </button>
                ))}
              </div>
            </div>
          )}
          <div className="grid sm:grid-cols-2 gap-4">
            {[['Firma del usuario(a)', d.firmaSolicitante], ['Firma del abogado practicante', d.firmaPracticante]].map(([t, f]) => (
              <div key={t} className="border border-gray-100 rounded-lg p-3 text-center">
                <p className="text-xs text-gray-500 mb-1">{t}</p>
                {f ? <img src={f} alt={t} className="h-20 mx-auto object-contain" /> : <p className="text-sm text-gray-400 py-6">Sin firma</p>}
              </div>
            ))}
          </div>
        </div>
      </Tarjeta>
    </div>
  )
}

/** Practicante (con su horario y sus casos por área) y asesor del área del caso */
function CamposAsignacion({ d, valor, alCambiar }) {
  const { datos: asignables } = useDatos('/api/personal/asignables')
  const area = d.entrevista.area
  const asesores = useMemo(() => (asignables?.asesores ?? []).filter(a => a.areas.includes(area)).map(a => ({
    id: String(a.id), nombre: `${a.nombre} · ${a.casosActivos} caso(s)`,
  })), [asignables, area])
  const mismo = asignables?.practicantes.find(p => String(p.id) === valor.practicante)?.nombre === d.practicante
  return (
    <div className="space-y-4">
      <ElegirEstudiante practicantes={asignables?.practicantes} valor={valor.practicante} alCambiar={v => alCambiar({ ...valor, practicante: v })}
        nota={p => p.nombre === d.practicante ? 'hizo la entrevista' : ''} />
      {mismo && <Alerta tipo="aviso">Seleccionaste al mismo abogado practicante que realizó la entrevista. Normalmente el caso se asigna a otro abogado practicante.</Alerta>}
      <Selector className="max-w-lg" etiqueta="Abogado(a) asesor(a) del área" requerido valor={valor.asesor} alCambiar={v => alCambiar({ ...valor, asesor: v })} opciones={asesores}
        ayuda={asignables && !asesores.length ? 'No hay abogados asesores activos para esta área: regístralo en Personal.' : undefined} />
    </div>
  )
}

/** El director(a) revisa y firma; ahí mismo asigna practicante y asesor, o lo deja para la coordinación */
function AprobacionDirector({ d, alEnviar }) {
  const [asignar, setAsignar] = useState('SI')
  const [valor, setValor] = useState({ practicante: '', asesor: '' })
  return (
    <PanelRevision
      borrador={`entrevista:${d.radicado}:direccion`}
      titulo="Revisión de la dirección y asignación del caso"
      textoAprobar={asignar === 'SI' ? 'Aprobar, firmar y asignar' : 'Aprobar y firmar'}
      alEnviar={p => alEnviar({ ...p, asignarAhora: asignar === 'SI', ...valor })}
      extra={vobo => vobo === 'SI' && (
        <div className="space-y-4">
          <SiNo className="max-w-sm" etiqueta="¿Asignar ahora el abogado practicante y el abogado asesor?" valor={asignar} alCambiar={setAsignar} />
          {asignar === 'SI' ? <CamposAsignacion d={d} valor={valor} alCambiar={setValor} />
            : <p className="text-sm text-gray-600">Quedará pendiente para que la coordinación o la dirección lo asignen.</p>}
        </div>
      )}
    />
  )
}

/** Asignación de una entrevista ya aprobada (dirección o coordinación) */
function Asignar({ d, alEnviar }) {
  const [valor, setValor] = useState({ practicante: '', asesor: '' })
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  const enviar = async () => {
    setEnviando(true); setError('')
    try { await alEnviar(valor) } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }
  return (
    <div className="border-2 border-sialeg/30 bg-red-50/30 rounded-xl p-4 space-y-4">
      <h3 className="font-bold text-sialeg-oscuro">Asignar el caso</h3>
      {error && <Alerta tipo="error">{error}</Alerta>}
      <CamposAsignacion d={d} valor={valor} alCambiar={setValor} />
      <div className="flex justify-end"><Boton icono="check" cargando={enviando} onClick={enviar}>Asignar abogado practicante y abogado asesor</Boton></div>
    </div>
  )
}
