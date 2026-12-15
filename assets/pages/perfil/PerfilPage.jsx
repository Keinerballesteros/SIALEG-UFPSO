import { useEffect, useState } from 'react'
import { api } from '../../api/client'
import { useAuth } from '../../auth/AuthContext'
import logoUfpso from '../../images/logoufpso.png'
import { Horario, HorarioSelector } from '../../components/Horario'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import FirmaPad from '../../components/FirmaPad'
import { Boton } from '../../components/ui'

const ROJO = '#b3122a'   // rojo del título, como en tu diseño anterior

const ICONOS = {
  user: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
  documento: 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
  correo: 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
  codigo: 'M7 20l4-16m2 16l4-16M6 9h14M4 15h14',
  celular: 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 8V5z',
  carpeta: 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
}

function Icono({ d, className = 'w-4 h-4' }) {
  return (
    <svg className={className} fill="none" stroke="currentColor" viewBox="0 0 24 24">
      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d={d} />
    </svg>
  )
}

function Campo({ icono, etiqueta, valor }) {
  return (
    <div className="flex items-start gap-2">
      <Icono d={icono} className="w-4 h-4 mt-0.5 text-gray-400 shrink-0" />
      <div className="min-w-0">
        <p className="text-xs text-gray-500">{etiqueta}</p>
        <p className="text-sm font-semibold text-gray-800 break-words">{valor || '—'}</p>
      </div>
    </div>
  )
}

export default function PerfilPage() {
  const { puede, usuario } = useAuth()
  const [datos, setDatos] = useState(null)
  const [error, setError] = useState('')

  useEffect(() => {
    let cancelado = false
    api('/api/perfil')
      .then(d => { if (!cancelado) setDatos(d) })
      .catch(e => { if (!cancelado) setError(e.message) })
    return () => { cancelado = true }
  }, [])

  if (error) return <p className="text-red-700">{error}</p>
  if (!datos) return <p className="text-gray-500">Cargando perfil...</p>

  const mostrarCasos = puede('CASOS', 'ver')

  return (
    <div className="w-full space-y-6">
      {/* Tarjeta superior */}
      <section className="bg-white rounded-xl shadow-sm p-6 flex items-center justify-between gap-4">
        <div className="flex items-center gap-6 min-w-0">
          <div className="w-28 h-28 shrink-0 rounded-full bg-gray-200 grid place-items-center text-gray-500">
            <Icono d={ICONOS.user} className="w-12 h-12" />
          </div>
          <div className="min-w-0">
            <h1 className="text-2xl font-bold" style={{ color: ROJO }}>{datos.nombre}</h1>
            <p className="text-gray-600">{datos.cargo}</p>
          </div>
        </div>
        <img src={logoUfpso} alt="UFPSO" className="h-16 w-auto object-contain shrink-0" />
      </section>

      <h2 className="text-xl font-bold" style={{ color: ROJO }}>Información Personal</h2>

      <div className={`grid gap-6 ${mostrarCasos ? 'lg:grid-cols-[1fr_16rem]' : ''}`}>
        <section className="bg-white rounded-xl shadow-sm p-6 grid sm:grid-cols-2 gap-x-8 gap-y-6 content-start">
          <Campo icono={ICONOS.documento} etiqueta="Documento" valor={datos.documento} />
          <Campo icono={ICONOS.correo} etiqueta="Correo electrónico" valor={datos.email} />
          <Campo icono={ICONOS.codigo} etiqueta="Código" valor={datos.codigo} />
          <Campo icono={ICONOS.celular} etiqueta="Celular" valor={datos.celular} />
          {datos.semestre && <Campo icono={ICONOS.codigo} etiqueta="Semestre" valor={datos.semestre} />}
        </section>

        {mostrarCasos && (
          <aside className="bg-white rounded-xl shadow-sm p-6 flex flex-col items-center justify-center gap-4 text-center">
            <div className="w-12 h-12 rounded-full bg-blue-100 text-blue-600 grid place-items-center">
              <Icono d={ICONOS.carpeta} className="w-6 h-6" />
            </div>
            <p className="text-sm text-gray-700">Casos en trámite</p>
            {datos.casosEnTramite != null ? (
              <p className="text-3xl font-bold" style={{ color: ROJO }}>{datos.casosEnTramite}</p>
            ) : (
              <span className="block w-10 h-1 rounded" style={{ backgroundColor: ROJO }} />
            )}
          </aside>
        )}
      </div>

      {datos.horario && <MiHorario />}
      {/* La secretaría no firma documentos del consultorio */}
      {usuario?.acceso !== 'SEC' && <MiFirma />}
    </div>
  )
}

/** El estudiante escoge su turno semanal en el consultorio (uno solo) entre los que abrió la dirección */
function MiHorario() {
  const avisos = useAvisos()
  const [datos, setDatos] = useState(null)
  const [valor, setValor] = useState(null)
  const [editando, setEditando] = useState(false)
  const [guardando, setGuardando] = useState(false)
  const cargar = () => api('/api/perfil/horario').then(d => { setDatos(d); setValor(d.turno) }).catch(avisos.error)
  useEffect(() => { cargar() }, [])  // eslint-disable-line react-hooks/exhaustive-deps

  async function guardar() {
    setGuardando(true)
    try {
      const r = await api('/api/perfil/horario', { method: 'PUT', body: { turno: valor } })
      avisos.exito(r.mensaje)
      setEditando(false)
      await cargar()
    } catch (e) {
      avisos.error(e)
      // Otro estudiante pudo tomar el último cupo: se actualizan los disponibles sin perder lo elegido
      api('/api/perfil/horario').then(setDatos).catch(() => {})
    } finally { setGuardando(false) }
  }

  if (!datos) return null
  return (
    <section className="bg-white rounded-xl shadow-sm p-6">
      <div className="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
          <h2 className="text-xl font-bold" style={{ color: ROJO }}>Mi horario</h2>
          <p className="text-sm text-gray-600">{datos.abierto
            ? 'Escoge el turno en que asistirás al consultorio. Es un solo turno por semana.'
            : 'La inscripción de horarios está cerrada. Si necesitas cambiar tu turno, pídeselo a la directora.'}</p>
        </div>
        {!editando && datos.abierto && <Boton variante={datos.horario.length ? 'secundario' : 'primario'} tamano="sm" icono="pen" onClick={() => setEditando(true)}>{datos.horario.length ? 'Cambiar horario' : 'Escoger horario'}</Boton>}
      </div>
      {editando ? (
        <>
          <HorarioSelector turnos={datos.turnos} valor={valor} alCambiar={setValor} />
          <div className="flex justify-end gap-2 mt-4">
            <Boton variante="secundario" onClick={() => { setValor(datos.turno); setEditando(false) }}>Cancelar</Boton>
            <Boton icono="check" cargando={guardando} disabled={!valor || valor === datos.turno} onClick={guardar}>Guardar horario</Boton>
          </div>
        </>
      ) : <Horario franjas={datos.horario} vacio="Todavía no has escogido tu horario." className="text-sm" />}
    </section>
  )
}

/** Firma guardada: se reutiliza al firmar entrevistas, actuaciones y cierres */
function MiFirma() {
  const avisos = useAvisos()
  const confirmar = useConfirmar()
  const [firma, setFirma] = useState(undefined)
  const [nueva, setNueva] = useState(null)
  const [guardando, setGuardando] = useState(false)

  useEffect(() => { api('/api/perfil/firma').then(d => setFirma(d.firma)).catch(() => setFirma(null)) }, [])

  async function guardar() {
    setGuardando(true)
    try {
      const r = await api('/api/perfil/firma', { method: 'PUT', body: { firma: nueva } })
      avisos.exito(r.mensaje)
      setFirma(nueva)
      setNueva(null)
    } catch (e) { avisos.error(e) } finally { setGuardando(false) }
  }

  async function eliminar() {
    if (!await confirmar({ titulo: '¿Eliminar tu firma guardada?', mensaje: 'Los documentos que ya firmaste no cambian. Para volver a firmar tendrás que registrar otra.' })) return
    try {
      const r = await api('/api/perfil/firma', { method: 'DELETE' })
      avisos.exito(r.mensaje)
      setNueva(null)
      setFirma(null)
    } catch (e) { avisos.error(e) }
  }

  if (firma === undefined) return null
  return (
    <section className="bg-white rounded-xl shadow-sm p-6">
      <h2 className="text-xl font-bold mb-1" style={{ color: ROJO }}>Mi firma</h2>
      <p className="text-sm text-gray-600 mb-4">Registra tu firma una vez con el mouse o el dedo y úsala al aprobar entrevistas, actuaciones y cierres.</p>
      <div className="grid md:grid-cols-2 gap-6 items-start">
        <div className="border border-gray-100 rounded-lg p-4 text-center">
          <p className="text-xs text-gray-500 mb-2">Firma guardada</p>
          {firma ? <img src={firma} alt="Mi firma" className="h-24 mx-auto object-contain" /> : <p className="text-sm text-gray-400 py-8">Aún no tienes una firma guardada.</p>}
          {firma && <Boton variante="peligro" tamano="sm" icono="trash" className="mt-3" onClick={eliminar}>Eliminar</Boton>}
        </div>
        {/* Solo una firma a la vez: para registrar otra hay que eliminar la actual */}
        {firma ? (
          <div className="border-2 border-dashed border-gray-200 rounded-lg p-6 text-center text-sm text-gray-500 self-stretch flex items-center justify-center">
            <p>Ya tienes una firma registrada. Para registrar otra, primero elimina la actual.</p>
          </div>
        ) : (
          <div>
            <FirmaPad etiqueta="Nueva firma" valor={nueva} alCambiar={setNueva} alto={150} />
            {nueva && <Boton className="mt-3" icono="check" cargando={guardando} onClick={guardar}>Guardar firma</Boton>}
          </div>
        )}
      </div>
    </section>
  )
}
