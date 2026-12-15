import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../auth/AuthContext'
import { Boton, Buscador, Cargando, Insignia, Pestanas, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useDatos } from '../../hooks/useDatos'
import { useRetardo } from '../../hooks/useRetardo'
import { fechaHora } from '../../utils/formato'
import { turnoEntrevista } from '../../utils/turno'

const FILTROS = {
  PRA: [['', 'Todas'], ['BORRADOR', 'Borradores'], ['DEVUELTO', 'Devueltas'], ['REVISION_DIRECTOR', 'En revisión de dirección'], ['POR_ASIGNAR', 'Por asignar'], ['REVISION_ASESOR', 'En revisión del abogado asesor'], ['APROBADAS', 'Aprobadas']],
  ASE: [['REVISION_ASESOR', 'Pendientes de mi firma'], ['', 'Todas las asignadas']],
  CRD: [['POR_ASIGNAR', 'Pendientes de asignación'], ['REVISION_DIRECTOR', 'En revisión de dirección'], ['REVISION_ASESOR', 'En revisión del abogado asesor'], ['DEVUELTO', 'Devueltas'], ['', 'Todas']],
  COO: [['REVISION_DIRECTOR', 'Pendientes de aprobación'], ['POR_ASIGNAR', 'Pendientes de asignación'], ['REVISION_ASESOR', 'En revisión del abogado asesor'], ['DEVUELTO', 'Devueltas'], ['', 'Todas']],
}

export default function EntrevistasPage() {
  const { usuario, puede } = useAuth()
  const navigate = useNavigate()
  const filtros = FILTROS[usuario.acceso] ?? FILTROS.COO
  const [estado, setEstado] = useState(filtros[0][0])
  const [q, setQ] = useState('')
  const busqueda = useRetardo(q.trim())
  const { datos, cargando } = useDatos(`/api/entrevistas?estado=${estado}&q=${encodeURIComponent(busqueda)}`)

  return (
    <div className="w-full">
      <TituloPagina titulo="Entrevistas">
        {puede('ENTREVISTAS', 'agregar') && <Boton icono="plus" onClick={() => navigate('/entrevistas/nueva')}>Nueva entrevista</Boton>}
      </TituloPagina>
      <Pestanas pestanas={filtros.map(([id, titulo]) => ({ id, titulo }))} activa={estado} alCambiar={setEstado} />
      <Tarjeta sinPadding>
        <form className="p-4 border-b border-gray-100" onSubmit={e => e.preventDefault()}>
          <Buscador valor={q} alCambiar={setQ} buscando={cargando && Boolean(datos)} placeholder="Buscar por radicado, solicitante o documento" />
        </form>
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            clave="radicado"
            filas={datos ?? []}
            alClic={f => navigate(`/entrevistas/${f.radicado}`)}
            vacio={<Vacio icono="clipboard" titulo="No hay entrevistas en esta vista" />}
            columnas={[
              { titulo: 'Radicado', render: f => <span className="font-semibold text-sialeg-oscuro whitespace-nowrap">{f.radicado}</span> },
              { titulo: 'Fecha', render: f => <span className="whitespace-nowrap">{fechaHora(f.fecha)}</span> },
              { titulo: 'Solicitante', render: f => <span><span className="font-semibold text-gray-800">{f.solicitante}</span><br /><span className="text-xs text-gray-500">{f.documento}</span></span> },
              { titulo: 'Área', render: f => <span>{f.area}{f.esVbg === 'SI' && <span className="ml-2 text-xs font-bold text-purple-700">VBG</span>}</span> },
              { titulo: 'Abogado(a) practicante', campo: 'practicante' },
              { titulo: 'Estado', render: f => {
                const turno = turnoEntrevista(f.estado, usuario.acceso)
                return <Insignia estado={turno ? 'TU_TURNO' : f.estado} texto={turno ?? f.estadoTexto} />
              } },
            ]}
          />
        )}
      </Tarjeta>
    </div>
  )
}
