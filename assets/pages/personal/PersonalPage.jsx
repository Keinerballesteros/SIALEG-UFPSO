import { useMemo, useState } from 'react'
import { api } from '../../api/client'
import { useAuth } from '../../auth/AuthContext'
import { useAvisos } from '../../components/Avisos'
import { Horario } from '../../components/Horario'
import { Alerta, Boton, Buscador, Cargando, Entrada, Insignia, Modal, Pestanas, Selector, SiNo, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { nombreDe, useCatalogos, useDatos } from '../../hooks/useDatos'
import { fecha, hoyISO } from '../../utils/formato'

const CARGOS = [
  { id: 'PRA', nombre: 'Abogado(a) practicante' }, { id: 'ASE', nombre: 'Abogado(a) asesor(a)' }, { id: 'SEC', nombre: 'Secretaria' },
  { id: 'COO', nombre: 'Director(a)' }, { id: 'CRD', nombre: 'Coordinador(a)' }, { id: 'ADM', nombre: 'Administrativo' },
  { id: 'COV', nombre: 'Coordinador(a) de convenio' },
]
const VACIO = { acceso: 'PRA', codigo: '', tipoDocumento: 'CC', documento: '', nombre1: '', nombre2: '', apellido1: '', apellido2: '', email: '', celular: '', semestre: '', areas: [], externo: false, lugarExterno: '', fechaFin: '' }

export default function PersonalPage() {
  const { puede, usuario } = useAuth()
  const avisos = useAvisos()
  const cat = useCatalogos()
  const { datos, cargando, recargar } = useDatos('/api/personal')
  const [filtro, setFiltro] = useState('PRA')
  const [q, setQ] = useState('')
  const [form, setForm] = useState(null)
  const [activar, setActivar] = useState(null)

  const filas = useMemo(() => (datos ?? []).filter(p => (filtro === 'TODOS' || p.acceso === filtro)
    && `${p.nombre} ${p.codigo} ${p.documento}`.toLowerCase().includes(q.toLowerCase())), [datos, filtro, q])

  async function cambiarEstado(p, fechaFin) {
    // Para volver a activar a un estudiante se pide su nueva fecha de salida
    if (!p.activo && p.acceso === 'PRA' && !fechaFin) return setActivar(p)
    try {
      const r = await api(`/api/personal/${p.codigo}/estado`, { method: 'POST', body: { activo: !p.activo, fechaFin } })
      avisos.exito(r.mensaje)
      setActivar(null)
      recargar()
    } catch (e) { avisos.error(e) }
  }

  return (
    <div className="w-full">
      <TituloPagina titulo="Personal del consultorio" subtitulo="Abogados practicantes, abogados asesores, secretaría, coordinación y dirección. Los abogados practicantes se registran con el código de estudiante que les asigna la universidad.">
        {puede('PERSONAL', 'agregar') && <Boton icono="plus" onClick={() => setForm({ ...VACIO })}>Registrar persona</Boton>}
      </TituloPagina>
      <Pestanas activa={filtro} alCambiar={setFiltro} pestanas={[...CARGOS.map(c => ({ id: c.id, titulo: c.nombre })), { id: 'TODOS', titulo: 'Todos' }]} />
      <Tarjeta sinPadding>
        <div className="p-4 border-b border-gray-100"><Buscador valor={q} alCambiar={setQ} placeholder="Buscar por nombre, código o documento" /></div>
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            clave="codigo"
            filas={filas}
            vacio={<Vacio icono="users" titulo="Sin personas en esta vista" />}
            columnas={[
              { titulo: 'Código', render: p => <span className="font-mono font-semibold">{p.codigo}</span> },
              { titulo: 'Nombre', render: p => <span><span className="font-semibold text-gray-800">{p.nombre}</span><br /><span className="text-xs text-gray-500">{p.tipoDocumento} {p.documento}</span></span> },
              { titulo: 'Cargo', render: p => <span>{p.cargo}{p.semestre ? <span className="text-xs text-gray-500"> · sem. {p.semestre}</span> : ''}</span> },
              ...(['ASE', 'TODOS'].includes(filtro) ? [{ titulo: 'Área', render: p => p.areas.map(a => nombreDe(cat?.areas, a)).join(', ') || '—' }] : []),
              ...(['PRA', 'TODOS'].includes(filtro) ? [{ titulo: 'Horario', render: p => p.acceso === 'PRA' ? <span><Horario franjas={p.horario} />{p.externo && <span className="block text-xs text-indigo-700 mt-1">Práctica externa: {p.lugarExterno}</span>}</span> : '—' }] : []),
              { titulo: 'Contacto', render: p => <span>{p.email}<br /><span className="text-xs text-gray-500">{p.celular}</span></span> },
              { titulo: 'Casos activos', render: p => p.casosActivos ?? '—', className: 'text-center' },
              { titulo: 'Estado', render: p => (
                <span>
                  <Insignia estado={p.activo ? 'APROBADO' : 'CANCELADA'} texto={p.activo ? 'Activo' : 'Inactivo'} />
                  {p.acceso === 'PRA' && p.fechaFin && <span className="block text-xs text-gray-500 mt-1 whitespace-nowrap">{p.activo ? 'Hasta' : 'Salió el'} {fecha(p.fechaFin)}</span>}
                </span>
              ) },
              {
                titulo: '', render: p => (
                  <div className="flex gap-1 justify-end">
                    {puede('PERSONAL', 'editar') && <Boton variante="fantasma" tamano="sm" icono="pen" aria-label="Editar" onClick={() => setForm({ ...VACIO, ...Object.fromEntries(Object.entries(p).map(([k, v]) => [k, v ?? ''])), areas: p.areas, externo: p.externo, fechaFin: p.fechaFin?.slice(0, 10) ?? '', editar: p.codigo })} />}
                    {puede('PERSONAL', 'editar') && (p.codigo === usuario.codigo
                      ? <span className="text-xs text-gray-400 px-2" title="No puedes desactivar tu propio usuario">Tu usuario</span>
                      : <Boton variante="secundario" tamano="sm" onClick={() => cambiarEstado(p)}>{p.activo ? 'Desactivar' : 'Activar'}</Boton>)}
                  </div>
                ),
              },
            ]}
          />
        )}
      </Tarjeta>
      {activar && <ActivarModal persona={activar} alCerrar={() => setActivar(null)} alActivar={f => cambiarEstado(activar, f)} />}
      {form && cat && <PersonaModal inicial={form} cat={cat} alCerrar={() => setForm(null)} alGuardar={() => { setForm(null); recargar() }} />}
    </div>
  )
}

function PersonaModal({ inicial, cat, alCerrar, alGuardar }) {
  const avisos = useAvisos()
  const [f, setF] = useState(inicial)
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')
  const set = (k, v) => setF({ ...f, [k]: v })
  const editar = Boolean(f.editar)

  async function guardar() {
    setEnviando(true); setError('')
    try {
      const r = await api(editar ? `/api/personal/${f.editar}` : '/api/personal', { method: editar ? 'PUT' : 'POST', body: f })
      avisos.exito(r.mensaje)
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }

  return (
    <Modal abierto ancho="max-w-3xl" titulo={editar ? `Editar · código ${f.editar}` : 'Registrar persona'} alCerrar={alCerrar} pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="check" cargando={enviando} onClick={guardar}>Guardar</Boton>
    </>}>
      <div className="space-y-4">
        {error && <Alerta tipo="error">{error}</Alerta>}
        {!editar && (
          <Alerta tipo="info">
            {f.acceso === 'PRA'
              ? 'Escribe el código que la universidad le asignó al estudiante al inicio del semestre (identificador único de 7 dígitos).'
              : 'El código del personal administrativo se genera automáticamente (7 dígitos).'} El ingreso al sistema es con el número de documento.
          </Alerta>
        )}
        <div className="grid sm:grid-cols-2 gap-4">
          <Selector etiqueta="Cargo" requerido valor={f.acceso} alCambiar={v => set('acceso', v)} opciones={CARGOS} vacio={false} disabled={editar} />
          {f.acceso === 'PRA' && !editar && (
            <Entrada etiqueta="Código de estudiante" requerido inputMode="numeric" placeholder="Ej.: 0345679" valor={f.codigo}
              alCambiar={v => set('codigo', v.replace(/\D/g, '').slice(0, 7))} ayuda="Asignado por la universidad" />
          )}
          <div className="grid grid-cols-[8rem_1fr] gap-2">
            <Selector etiqueta="Tipo" valor={f.tipoDocumento} alCambiar={v => set('tipoDocumento', v)} opciones={cat.tiposDocumento} vacio={false} />
            <Entrada etiqueta="Documento" requerido valor={f.documento} alCambiar={v => set('documento', v.replace(/\D/g, ''))} maxLength={10} disabled={editar} />
          </div>
          <Entrada etiqueta="Primer nombre" requerido valor={f.nombre1} alCambiar={v => set('nombre1', v)} maxLength={50} />
          <Entrada etiqueta="Segundo nombre" valor={f.nombre2} alCambiar={v => set('nombre2', v)} maxLength={50} />
          <Entrada etiqueta="Primer apellido" requerido valor={f.apellido1} alCambiar={v => set('apellido1', v)} maxLength={50} />
          <Entrada etiqueta="Segundo apellido" valor={f.apellido2} alCambiar={v => set('apellido2', v)} maxLength={50} />
          <Entrada etiqueta="Correo institucional" requerido type="email" valor={f.email} alCambiar={v => set('email', v)} ayuda="Aquí llegan las notificaciones del sistema" />
          <Entrada etiqueta="Celular" valor={f.celular} alCambiar={v => set('celular', v)} maxLength={15} />
          {f.acceso === 'PRA' && <Entrada etiqueta="Semestre" requerido valor={f.semestre} alCambiar={v => set('semestre', v.replace(/\D/g, '').slice(0, 2))} />}
        </div>
        {f.acceso === 'ASE' && <Selector className="max-w-sm" etiqueta="Área del derecho en la que se especializa" requerido valor={f.areas[0] ?? ''} alCambiar={v => set('areas', v ? [v] : [])} opciones={cat.areas} ayuda="Cada abogado asesor atiende una única área." />}
        {f.acceso === 'PRA' && (
          <>
            <div className="grid sm:grid-cols-2 gap-4">
              <SiNo etiqueta="¿Realiza la práctica en otro lugar fuera del consultorio?" valor={f.externo ? 'SI' : 'NO'} alCambiar={v => set('externo', v === 'SI')} />
              {f.externo && <Entrada etiqueta="Lugar donde realiza la práctica" requerido valor={f.lugarExterno} alCambiar={v => set('lugarExterno', v)} maxLength={300} />}
            </div>
            <Entrada className="max-w-xs" etiqueta="Fecha de salida" requerido type="date" min={f.activo === false ? undefined : hoyISO()} valor={f.fechaFin} alCambiar={v => set('fechaFin', v)}
              ayuda="Último día en el consultorio. Al día siguiente su usuario se inactiva solo." />
            <p className="text-xs text-gray-500">El horario lo escoge cada abogado practicante en su perfil.</p>
          </>
        )}
      </div>
    </Modal>
  )
}

/** Al volver a activar a un estudiante se registra hasta cuándo estará */
function ActivarModal({ persona, alCerrar, alActivar }) {
  const [salida, setSalida] = useState('')
  const [enviando, setEnviando] = useState(false)
  const activar = async () => { setEnviando(true); await alActivar(salida); setEnviando(false) }
  return (
    <Modal abierto titulo={`Activar a ${persona.nombre}`} alCerrar={alCerrar} pie={<>
      <Boton variante="secundario" onClick={alCerrar}>Cancelar</Boton>
      <Boton icono="check" cargando={enviando} disabled={!salida} onClick={activar}>Activar</Boton>
    </>}>
      <Entrada etiqueta="Nueva fecha de salida" requerido type="date" min={hoyISO()} valor={salida} alCambiar={setSalida}
        ayuda="Último día en el consultorio. Al día siguiente su usuario se inactiva solo." />
    </Modal>
  )
}
