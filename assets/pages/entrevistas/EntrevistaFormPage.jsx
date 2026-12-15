import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api, formulario } from '../../api/client'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import ContrapartesForm, { limpiarContrapartes } from '../../components/ContrapartesForm'
import FirmaPad from '../../components/FirmaPad'
import SolicitanteForm, { SOLICITANTE_VACIO } from '../../components/SolicitanteForm'
import SubirArchivos from '../../components/SubirArchivos'
import { Alerta, AreaTexto, Boton, Cargando, EntradaDinero, Icono, Selector, SiNo, Tarjeta, TituloPagina } from '../../components/ui'
import { hayBorrador, quitarBorrador, ponerBorrador, useBorrador } from '../../hooks/useBorrador'
import { useCatalogos } from '../../hooks/useDatos'
import { bytes } from '../../utils/formato'
import { limpiar } from '../consultas/ConsultasPage'

const PASOS = ['Datos del usuario', 'Entrevista', 'Hechos y concepto', 'Contraparte', 'Pruebas y anexos', 'Autorizaciones y firmas']

const PREGUNTAS_VBG = [
  ['hechos', 'Relate los hechos motivo de consulta', 2000],
  ['fechaHecho', '¿Cuándo ocurrió el hecho más reciente? (fecha aproximada)', 100],
  ['primeraVez', '¿Es la primera vez que sufre este tipo de violencia?', 500],
  ['frecuencia', '¿Con qué frecuencia ocurre?', 500],
  ['contactoAgresor', '¿El agresor sigue teniendo contacto con usted o acceso a su vivienda o lugar de empleo?', 500],
  ['identidadAgresor', '¿Conoce la identidad del agresor? Datos de identidad y contacto (si la víctima desea proporcionarlos)', 1000],
  ['relacionAgresor', '¿Cuál es su relación con el agresor? (pareja, expareja, familiar, jefe, compañero de trabajo, desconocido, otro)', 500],
  ['viveConAgresor', '¿Vive o ha vivido con el agresor?', 500],
  ['antecedentes', '¿El agresor tiene antecedentes de violencia?', 1000],
  ['denuncia', '¿Ha denunciado previamente esta situación? (policía, fiscalía, defensoría, comisaría, etc.)', 1000],
  ['acompanamiento', '¿Está recibiendo acompañamiento psicológico o legal?', 500],
  ['atencionMedica', '¿Requiere atención médica inmediata?', 500],
  ['redApoyo', '¿Cuenta con una red de apoyo (familia, amistades, organizaciones)? Especifique cuál', 500],
]

const VACIO = {
  area: '', esVbg: false, vbg: {}, orientacion: '', hechos: '', pretensiones: '', cuantia: '', problemaJuridico: '', concepto: '',
  requisitoProcedibilidad: '', conciliable: '', procedenteAtencion: 'SI', pruebas: '',
  autorizaciones: { datos: '', universidad: '', comunicacion: '', infoCaso: '' },
}

/** Estado completo del formulario (es lo que se conserva al cambiar de vista) */
const formularioVacio = () => ({
  paso: 0, solicitante: { ...SOLICITANTE_VACIO }, e: { ...VACIO, vbg: {}, autorizaciones: { ...VACIO.autorizaciones } }, contrapartes: [],
  firmaSolicitante: null, firmaPracticante: null, archivos: [], descripciones: [],
})

export default function EntrevistaFormPage() {
  const { rad } = useParams()
  const [version, setVersion] = useState(0)
  // key: la entrevista nueva y cada entrevista en edición tienen su propio formulario
  return <Formulario key={`${rad ?? 'nueva'}:${version}`} rad={rad} alDescartar={() => setVersion(v => v + 1)} />
}

function Formulario({ rad, alDescartar }) {
  const navigate = useNavigate()
  const avisos = useAvisos()
  const confirmar = useConfirmar()
  const cat = useCatalogos()
  const clave = `entrevista:${rad ?? 'nueva'}`
  const [recuperado, setRecuperado] = useState(() => hayBorrador(clave))
  const [form, setForm, borrador] = useBorrador(clave, formularioVacio)
  // Un borrador que viene de una consulta solo trae el solicitante y los hechos: se completa con lo demás
  const base = formularioVacio()
  const { paso, solicitante, contrapartes, firmaSolicitante, firmaPracticante, archivos, descripciones } = { ...base, ...form }
  const e = { ...base.e, ...form.e }
  const campo = k => v => setForm(f => ({ ...f, [k]: typeof v === 'function' ? v(f[k] ?? base[k]) : v }))
  const setSolicitante = campo('solicitante'), setContrapartes = campo('contrapartes'), setArchivos = campo('archivos')
  const setFirmaSolicitante = campo('firmaSolicitante'), setFirmaPracticante = campo('firmaPracticante'), setDescripciones = campo('descripciones')
  const setE = campo('e')
  // Cambiar de paso no es escribir: no crea un borrador por sí solo
  const setPaso = v => (hayBorrador(clave) ? setForm : borrador.cargar)(f => ({ ...f, paso: typeof v === 'function' ? v(f.paso ?? 0) : v }))
  const [cargado, setCargado] = useState(!rad)
  const [anexos, setAnexos] = useState([])
  const [revisiones, setRevisiones] = useState([])
  const [servidor, setServidor] = useState({ estado: '', areaFija: false })
  const enRevision = Boolean(servidor.estado) && !['BORRADOR', 'DEVUELTO'].includes(servidor.estado)
  const [guardando, setGuardando] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    if (!rad) return
    api(`/api/entrevistas/${rad}`).then(d => {
      if (!d.acciones.editar) { quitarBorrador(clave); navigate(`/entrevistas/${rad}`, { replace: true }); return }
      const en = d.entrevista
      // Si hay cambios sin guardar se conservan; si no, se muestra lo que está en el servidor
      if (!hayBorrador(clave)) borrador.cargar({ ...formularioVacio(), solicitante: limpiar(d.solicitante), e: {
        ...VACIO, ...Object.fromEntries(Object.entries(en).map(([k, v]) => [k, v ?? ''])),
        esVbg: en.esVbg, vbg: Object.fromEntries(Object.entries(en.vbg ?? {}).map(([k, v]) => [k, v ?? ''])),
        autorizaciones: Object.fromEntries(Object.entries(en.autorizaciones).map(([k, v]) => [k, v ?? ''])),
      }, contrapartes: limpiarContrapartes(d.contrapartes), firmaSolicitante: d.firmaSolicitante, firmaPracticante: d.firmaPracticante })
      setAnexos(d.anexos)
      setRevisiones(d.revisiones)
      setServidor({ estado: d.estado, areaFija: d.acciones.areaFija })
      setCargado(true)
    }).catch(err => { avisos.error(err); navigate('/entrevistas') })
  }, [rad])  // eslint-disable-line react-hooks/exhaustive-deps

  const set = (k, v) => setE(x => ({ ...VACIO, ...x, [k]: v }))
  const setVbg = (k, v) => setE(x => ({ ...VACIO, ...x, vbg: { ...x.vbg, [k]: v } }))
  const setAut = (k, v) => setE(x => ({ ...VACIO, ...x, autorizaciones: { ...VACIO.autorizaciones, ...x.autorizaciones, [k]: v } }))

  async function guardar(enviar) {
    setGuardando(true)
    setError('')
    try {
      const cuerpo = { solicitante, entrevista: e, contrapartes, firmaSolicitante, firmaPracticante, enviar }
      const r = await api(rad ? `/api/entrevistas/${rad}` : '/api/entrevistas', { method: rad ? 'PUT' : 'POST', body: cuerpo })
      // La entrevista ya quedó en el servidor: el borrador se olvida antes de subir los archivos
      quitarBorrador(clave)
      if (archivos.length) {
        try {
          await api(`/api/casos/${r.radicado}/anexos`, { method: 'POST', form: formulario({ tipo: 'EVIDENCIA', descripciones }, archivos) })
        } catch (err) {
          // No se repite la entrevista: solo quedan pendientes los archivos
          avisos.error(`La entrevista ${r.radicado} se guardó, pero los archivos no se pudieron subir: ${err.message}`)
          if (!enviar) {
            ponerBorrador(`entrevista:${r.radicado}`, { ...form, paso: 4 })
            if (rad) alDescartar(); else navigate(`/entrevistas/${r.radicado}/editar`, { replace: true })
            return
          }
        }
      }
      quitarBorrador(clave)
      avisos.exito(enviar ? `Entrevista ${r.radicado} enviada a revisión.` : r.mensaje)
      navigate(`/entrevistas/${r.radicado}`)
    } catch (err) {
      setError(err.message)
      window.scrollTo({ top: 0, behavior: 'smooth' })
    } finally {
      setGuardando(false)
    }
  }

  async function descartar() {
    if (!await confirmar({ titulo: '¿Descartar lo que escribiste?', mensaje: rad ? 'Se volverá a mostrar lo último que se guardó en el sistema.' : 'El formulario quedará vacío.', aceptar: 'Sí, descartar' })) return
    quitarBorrador(clave)
    alDescartar()
  }

  if (!cargado || !cat) return <Cargando />
  const devolucion = servidor.estado === 'DEVUELTO' ? revisiones.find(r => r.vobo === 'NO') : null

  return (
    <div className="w-full">
      <TituloPagina titulo={rad ? `Entrevista ${rad}` : 'Nueva entrevista'} subtitulo="Consultorio Jurídico y Centro de Conciliación UFPSO · Entrevista al usuario">
        <Boton variante="secundario" icono="back" onClick={() => navigate(rad ? `/entrevistas/${rad}` : '/entrevistas')}>Volver</Boton>
      </TituloPagina>

      {devolucion && (
        <Alerta tipo="aviso" className="mb-4">
          <b>Devuelta por {devolucion.rol === 'ASESOR' ? 'el abogado asesor' : 'la dirección'} ({devolucion.nombre}):</b> {devolucion.observaciones}
        </Alerta>
      )}
      {enRevision && <Alerta tipo="info" className="mb-4">La entrevista está en revisión. Puedes corregirla hasta que el abogado asesor le dé su visto bueno; al guardar sigue en la misma etapa.</Alerta>}
      {recuperado && (
        <Alerta tipo="info" className="mb-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <span>Recuperamos lo que estabas escribiendo. Todavía no está guardado en el sistema.</span>
            <span className="flex gap-2">
              <Boton variante="secundario" tamano="sm" onClick={() => setRecuperado(false)}>Continuar</Boton>
              <Boton variante="peligro" tamano="sm" icono="trash" onClick={descartar}>{rad ? 'Descartar cambios' : 'Empezar de cero'}</Boton>
            </span>
          </div>
        </Alerta>
      )}
      {error && <Alerta tipo="error" className="mb-4">{error}</Alerta>}

      {/* Pasos */}
      <ol className="flex gap-2 overflow-x-auto scroll-fino mb-5 pb-1">
        {PASOS.map((p, i) => (
          <li key={p}>
            <button type="button" onClick={() => setPaso(i)}
              className={`flex items-center gap-2 whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-semibold cursor-pointer transition ${i === paso ? 'bg-sialeg text-white' : i < paso ? 'bg-red-50 text-sialeg-oscuro' : 'bg-white text-gray-500 border border-gray-200'}`}>
              <span className={`w-5 h-5 rounded-full grid place-items-center text-xs ${i === paso ? 'bg-white text-sialeg' : 'bg-gray-100 text-gray-600'}`}>{i + 1}</span>
              {p}
            </button>
          </li>
        ))}
      </ol>

      <Tarjeta>
        {paso === 0 && (
          <>
            <h2 className="font-bold text-gray-800 mb-4">I. Perfil socioeconómico y datos del usuario</h2>
            <SolicitanteForm valor={solicitante} alCambiar={setSolicitante} completo />
          </>
        )}

        {paso === 1 && (
          <div className="space-y-5">
            <div className="grid sm:grid-cols-2 gap-4">
              <Selector etiqueta="Área del derecho" requerido disabled={servidor.areaFija} ayuda={servidor.areaFija ? 'El caso ya tiene asesor: el área se cambia cuando esté en trámite.' : undefined} valor={e.area} alCambiar={v => set('area', v)} opciones={cat.areas} />
              <label className="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 cursor-pointer self-end">
                <input type="checkbox" className="accent-[#e2001a] w-5 h-5" checked={e.esVbg} onChange={ev => set('esVbg', ev.target.checked)} />
                <span><span className="block font-semibold text-gray-800">Caso de violencia basada en género (VBG)</span>
                  <span className="block text-xs text-gray-500">Habilita la sección II de la entrevista</span></span>
              </label>
            </div>
            {e.esVbg ? (
              <div className="border border-purple-200 bg-purple-50/40 rounded-xl p-4 space-y-4">
                <h3 className="font-bold text-purple-900">II. Entrevista para casos de violencia de género (VBG)</h3>
                <p className="text-xs text-purple-800">Espacio exclusivo para casos de VBG. Las preguntas que no apliquen pueden quedar vacías (N/A).</p>
                {PREGUNTAS_VBG.map(([k, texto, max]) => (
                  <AreaTexto key={k} etiqueta={texto} max={max} filas={k === 'hechos' ? 4 : 2} valor={e.vbg[k]} alCambiar={v => setVbg(k, v)} />
                ))}
              </div>
            ) : (
              <p className="text-sm text-gray-500 bg-gray-50 rounded-lg px-4 py-3">II. Entrevista para casos de violencia de género: N/A</p>
            )}
            <AreaTexto etiqueta="III. Orientación dada por el abogado practicante" max={2000} filas={3} valor={e.orientacion} alCambiar={v => set('orientacion', v)} ayuda="Puede quedar vacío (N/A)." />
          </div>
        )}

        {paso === 2 && (
          <div className="space-y-5">
            <h2 className="font-bold text-gray-800">IV. Hechos, pretensiones y cuantía del caso</h2>
            <AreaTexto etiqueta="Hechos" requerido max={4000} filas={7} valor={e.hechos} alCambiar={v => set('hechos', v)}
              ayuda="Circunstancias de tiempo, modo y lugar. Indique si hay menores o personas con discapacidad involucradas." />
            <AreaTexto etiqueta="Pretensiones" requerido max={4000} filas={3} valor={e.pretensiones} alCambiar={v => set('pretensiones', v)} />
            <EntradaDinero etiqueta="Cuantía (si aplica)" className="max-w-xs" valor={e.cuantia} alCambiar={v => set('cuantia', v)} />
            <AreaTexto etiqueta="V. Problema jurídico" requerido max={4000} filas={3} valor={e.problemaJuridico} alCambiar={v => set('problemaJuridico', v)} />
            <AreaTexto etiqueta="VI. Concepto del abogado practicante" requerido max={4000} filas={4} valor={e.concepto} alCambiar={v => set('concepto', v)} />
            <div>
              <h3 className="font-bold text-gray-800 mb-3">VII. Requisito de procedibilidad</h3>
              <div className="grid sm:grid-cols-2 gap-4 max-w-2xl">
                <SiNo etiqueta="1. ¿La ley exige este requisito?" requerido valor={e.requisitoProcedibilidad} alCambiar={v => set('requisitoProcedibilidad', v)} />
                <SiNo etiqueta="2. ¿Es posible conciliar el caso?" requerido valor={e.conciliable} alCambiar={v => set('conciliable', v)} />
              </div>
            </div>
          </div>
        )}

        {paso === 3 && (
          <>
            <h2 className="font-bold text-gray-800 mb-1">Contraparte</h2>
            <p className="text-sm text-gray-500 mb-4">El usuario puede demandar a una persona específica o a una entidad. Si no aplica, déjalo vacío.</p>
            <ContrapartesForm valor={contrapartes} alCambiar={setContrapartes} />
          </>
        )}

        {paso === 4 && (
          <div className="space-y-5">
            <AreaTexto etiqueta="VIII. Pruebas, anexos y/o documentos aportados y requeridos" max={2000} filas={6} valor={e.pruebas} alCambiar={v => set('pruebas', v)}
              ayuda="Escribe un documento por línea (cédula, SISBÉN, derecho de petición, fotos...)." />
            <SubirArchivos etiqueta="Adjuntar evidencias (se guardan como anexos del caso)" archivos={archivos} alCambiar={setArchivos}
              descripciones={descripciones} alCambiarDescripciones={setDescripciones} />
            {anexos.length > 0 && (
              <div>
                <p className="text-sm font-medium text-gray-700 mb-1">Anexos ya cargados</p>
                <ul className="space-y-1">
                  {anexos.map(a => (
                    <li key={a.id} className="flex items-center gap-2 text-sm bg-gray-50 rounded-lg px-3 py-1.5">
                      <Icono nombre="clip" className="w-4 h-4 text-gray-400" />
                      <span className="flex-1 min-w-0 truncate"><span className="font-medium text-gray-800">{a.descripcion}</span>{a.descripcion !== a.nombre && <span className="text-xs text-gray-500"> · {a.nombre}</span>}</span>
                      <span className="text-xs text-gray-500">{bytes(a.tamano)}</span>
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        )}

        {paso === 5 && (
          <div className="space-y-6">
            <div className="bg-gray-50 rounded-xl p-4 text-sm text-gray-700 space-y-2">
              <p className="font-bold text-gray-800">Acta de derechos y obligaciones y tratamiento de datos personales</p>
              <p>Lee al usuario(a) sus obligaciones (información veraz, aportar documentos en 5 días hábiles, asumir gastos del trámite, asistir a las citas,
                trato respetuoso...) y las causales de archivo. El documento completo se genera en PDF y Word con el encabezado institucional.</p>
            </div>
            <div className="grid sm:grid-cols-2 gap-4">
              <SiNo requerido etiqueta="Autoriza el tratamiento de sus datos personales (Ley 1581 de 2012)" valor={e.autorizaciones.datos} alCambiar={v => setAut('datos', v)} />
              <SiNo requerido etiqueta="Autoriza a la Universidad a almacenar la información en sus bases de datos" valor={e.autorizaciones.universidad} alCambiar={v => setAut('universidad', v)} />
              <SiNo requerido etiqueta="Autoriza recibir información por correo, mensajes de texto y/o voz" valor={e.autorizaciones.comunicacion} alCambiar={v => setAut('comunicacion', v)} />
              <SiNo requerido etiqueta="Autoriza recibir información de su caso por cualquier medio" valor={e.autorizaciones.infoCaso} alCambiar={v => setAut('infoCaso', v)} />
            </div>
            <div className="grid lg:grid-cols-2 gap-6">
              <FirmaPad etiqueta="Firma del usuario(a)" valor={firmaSolicitante} alCambiar={setFirmaSolicitante} />
              <FirmaPad etiqueta="Firma del abogado(a) practicante" valor={firmaPracticante} alCambiar={setFirmaPracticante} permitirGuardada />
            </div>
            {!enRevision && <Alerta tipo="info">Al enviar, la entrevista pasa a la dirección, que la revisa y asigna el abogado practicante y el abogado asesor; después la revisa y firma el abogado asesor.</Alerta>}
          </div>
        )}
      </Tarjeta>

      <div className="flex flex-wrap items-center justify-between gap-3 mt-5">
        <Boton variante="secundario" icono="back" disabled={paso === 0} onClick={() => setPaso(p => p - 1)}>Anterior</Boton>
        <div className="flex flex-wrap gap-2">
          <Boton variante={enRevision ? 'primario' : 'secundario'} icono="doc" cargando={guardando} onClick={() => guardar(false)}>{enRevision ? 'Guardar cambios' : 'Guardar borrador'}</Boton>
          {paso < PASOS.length - 1
            ? <Boton variante={enRevision ? 'secundario' : 'primario'} onClick={() => { setPaso(p => p + 1); window.scrollTo({ top: 0 }) }}>Siguiente</Boton>
            : !enRevision && <Boton icono="check" cargando={guardando} onClick={() => guardar(true)}>Enviar a revisión</Boton>}
        </div>
      </div>
    </div>
  )
}
