import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../auth/AuthContext'
import { Buscador, Cargando, Icono, Insignia, Pestanas, Selector, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useCatalogos, useDatos } from '../../hooks/useDatos'
import { useRetardo } from '../../hooks/useRetardo'
import { diasPara, fecha, fechaHora } from '../../utils/formato'
import { turnoCaso } from '../../utils/turno'

const ESTADOS = [['EN_TRAMITE', 'En trámite'], ['SUSPENDIDO', 'Suspendidos'], ['SOLICITUD_CIERRE', 'Solicitud de cierre'], ['CERRADO', 'Cerrados'], ['', 'Todos']]

export default function CasosPage() {
  const { usuario } = useAuth()
  const navigate = useNavigate()
  const cat = useCatalogos()
  const [estado, setEstado] = useState('EN_TRAMITE')
  const [area, setArea] = useState('')
  const [q, setQ] = useState('')
  const busqueda = useRetardo(q.trim())
  const filtroArea = estado === 'CAMBIO_AREA'
  const { datos, cargando } = useDatos(`/api/casos?estado=${filtroArea ? '' : estado}&cambioArea=${filtroArea ? 1 : ''}&area=${area}&q=${encodeURIComponent(busqueda)}`)
  const pestanas = [
    ...ESTADOS.map(([id, titulo]) => ({ id, titulo })),
    ...(['COO', 'CRD'].includes(usuario.acceso) ? [{ id: 'CAMBIO_AREA', titulo: 'Cambios de área por aprobar' }] : []),
  ]

  return (
    <div className="w-full">
      <TituloPagina titulo="Casos" />
      <Pestanas pestanas={pestanas} activa={estado} alCambiar={setEstado} />
      <Tarjeta sinPadding>
        <form className="p-4 border-b border-gray-100 flex flex-wrap gap-3" onSubmit={e => e.preventDefault()}>
          <Buscador className="flex-1 min-w-64" valor={q} alCambiar={setQ} buscando={cargando && Boolean(datos)} placeholder="Radicado interno, radicado del proceso, solicitante o documento" />
          {cat && <Selector className="w-48" valor={area} alCambiar={setArea} opciones={cat.areas} vacio="Todas las áreas" />}
        </form>
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            clave="radicado"
            filas={datos ?? []}
            alClic={f => navigate(`/casos/${f.radicado}`)}
            vacio={<Vacio icono="folder" titulo="No hay casos en esta vista" texto="Los casos se crean cuando la dirección aprueba una entrevista y la asigna a un abogado practicante." />}
            columnas={[
              { titulo: 'Radicado', render: f => <span className="font-semibold text-sialeg-oscuro whitespace-nowrap">{f.radicado}</span> },
              { titulo: 'Solicitante', render: f => <span><span className="font-semibold text-gray-800">{f.solicitante}</span><br /><span className="text-xs text-gray-500">{f.documento}</span></span> },
              { titulo: 'Área', campo: 'area' },
              usuario.acceso === 'ASE' ? { titulo: 'Abogado(a) practicante', render: f => f.practicante ?? '—' }
                : usuario.acceso === 'PRA' ? { titulo: 'Abogado(a) asesor(a)', campo: 'asesor' }
                : { titulo: 'Abogado(a) practicante / abogado(a) asesor(a)', render: f => <span>{f.practicante ?? '—'}<br /><span className="text-xs text-gray-500">{f.asesor}</span></span> },
              {
                titulo: 'Pendientes', render: f => (
                  <div className="space-y-1 text-xs">
                    {Number(f.pendientes) > 0 && <p className="text-amber-700 font-semibold">{f.pendientes} actuación(es) {usuario.acceso === 'ASE' ? 'por tu firma' : 'sin firma'}</p>}
                    {f.proximaAudiencia && (
                      <p className={`flex items-center gap-1 font-semibold ${diasPara(f.proximaAudiencia) <= 3 ? 'text-sialeg' : 'text-blue-700'}`}>
                        <Icono nombre="gavel" className="w-3.5 h-3.5" /> {fechaHora(f.proximaAudiencia)}
                      </p>
                    )}
                    {!Number(f.pendientes) && !f.proximaAudiencia && <span className="text-gray-400">—</span>}
                  </div>
                ),
              },
              { titulo: 'Radicación', render: f => <span className="whitespace-nowrap">{fecha(f.fecha)}</span> },
              {
                titulo: 'Estado', render: f => (
                  <div className="flex flex-col items-start gap-1">
                    <Insignia estado={f.estado} texto={f.estadoTexto} />
                    {f.cambioAreaPendiente && <Insignia estado="PENDIENTE" texto={`Pide pasar a ${f.cambioAreaPendiente}`} />}
                    {turnoCaso(f, usuario.acceso) && <Insignia estado="TU_TURNO" texto={turnoCaso(f, usuario.acceso)} />}
                  </div>
                ),
              },
            ]}
          />
        )}
      </Tarjeta>
    </div>
  )
}
