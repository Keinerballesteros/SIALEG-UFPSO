import { useMemo, useState } from 'react'
import { useAuth } from '../../auth/AuthContext'
import { Horario } from '../../components/Horario'
import { Buscador, Cargando, Insignia, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useDatos } from '../../hooks/useDatos'
import { fecha } from '../../utils/formato'

/** Administrativo: todos los estudiantes. Asesor: solo los que instruye */
export function EstudiantesPage() {
  const { usuario } = useAuth()
  const esAsesor = usuario.acceso === 'ASE'
  const { datos, cargando } = useDatos('/api/estudiantes')
  const [q, setQ] = useState('')
  const filas = useMemo(() => (datos ?? []).filter(e => `${e.nombre} ${e.codigo} ${e.documento}`.toLowerCase().includes(q.toLowerCase())), [datos, q])
  return (
    <div className="w-full">
      <TituloPagina titulo="Abogados practicantes" subtitulo={esAsesor ? 'Abogados practicantes que acompañas' : 'Abogados practicantes del consultorio jurídico, su periodo en el consultorio y su carga de casos.'} />
      <Tarjeta sinPadding>
        <div className="p-4 border-b border-gray-100"><Buscador valor={q} alCambiar={setQ} placeholder="Buscar por nombre, código o documento" /></div>
        {cargando && !datos ? <Cargando /> : (
          <Tabla clave="codigo" filas={filas} vacio={<Vacio icono="users" titulo="Sin abogados practicantes" texto={esAsesor ? 'Aquí verás a los abogados practicantes cuando la dirección te asigne casos.' : undefined} />} columnas={[
            { titulo: 'Código', render: e => <span className="font-mono font-semibold">{e.codigo}</span> },
            { titulo: 'Nombre', render: e => <span><span className="font-semibold text-gray-800">{e.nombre}</span><br /><span className="text-xs text-gray-500">{e.email}</span></span> },
            { titulo: 'Horario', render: e => <span><Horario franjas={e.horario} />{e.externo && <span className="block text-xs text-indigo-700 mt-1">Práctica externa: {e.lugarExterno}</span>}</span> },
            { titulo: 'Semestre', campo: 'semestre', className: 'text-center' },
            { titulo: 'Periodo', render: e => e.fechaInicio ? `${fecha(e.fechaInicio)}${e.fechaFin ? ` – ${fecha(e.fechaFin)}` : ''}` : '—' },
            { titulo: 'Consultas', campo: 'consultas', className: 'text-center' },
            { titulo: 'Entrevistas', campo: 'entrevistas', className: 'text-center' },
            { titulo: 'Casos activos', campo: 'casosActivos', className: 'text-center' },
            { titulo: 'Casos cerrados', campo: 'casosCerrados', className: 'text-center' },
            { titulo: 'Actuaciones', campo: 'actuaciones', className: 'text-center' },
            { titulo: 'Estado', render: e => <Insignia estado={e.activo ? 'APROBADO' : 'CANCELADA'} texto={e.activo ? 'Activo' : 'Inactivo'} /> },
          ]} />
        )}
      </Tarjeta>
    </div>
  )
}

/** Vista del administrativo: asesores (profesores) por área */
export function ProfesoresPage() {
  const { datos, cargando } = useDatos('/api/profesores')
  return (
    <div className="w-full">
      <TituloPagina titulo="Abogados asesores" subtitulo="Abogados asesores del consultorio por área del derecho." />
      <Tarjeta sinPadding>
        {cargando && !datos ? <Cargando /> : (
          <Tabla clave="codigo" filas={datos ?? []} columnas={[
            { titulo: 'Código', render: p => <span className="font-mono font-semibold">{p.codigo}</span> },
            { titulo: 'Nombre', render: p => <span><span className="font-semibold text-gray-800">{p.nombre}</span><br /><span className="text-xs text-gray-500">{p.email}</span></span> },
            { titulo: 'Área', campo: 'areas' },
            { titulo: 'Casos activos', campo: 'casosActivos', className: 'text-center' },
            { titulo: 'Entrevistas revisadas', campo: 'entrevistasRevisadas', className: 'text-center' },
            { titulo: 'Actuaciones firmadas', campo: 'actuacionesRevisadas', className: 'text-center' },
            { titulo: 'Estado', render: p => <Insignia estado={p.activo ? 'APROBADO' : 'CANCELADA'} texto={p.activo ? 'Activo' : 'Inactivo'} /> },
          ]} />
        )}
      </Tarjeta>
    </div>
  )
}
