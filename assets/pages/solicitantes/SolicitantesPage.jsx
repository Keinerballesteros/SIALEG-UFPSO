import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useDatos } from '../../hooks/useDatos'
import { useRetardo } from '../../hooks/useRetardo'
import { fecha, fechaHora } from '../../utils/formato'
import { Buscador, Cargando, Dato, Insignia, Modal, Tabla, Tarjeta, TituloPagina, Vacio, Alerta } from '../../components/ui'

export default function SolicitantesPage() {
  const [q, setQ] = useState('')
  const busqueda = useRetardo(q.trim())
  const [seleccionado, setSeleccionado] = useState(null)
  const { datos, cargando, error } = useDatos(`/api/solicitantes?q=${encodeURIComponent(busqueda)}`)

  return (
    <div className="w-full">
      <TituloPagina titulo="Solicitantes" subtitulo="Personas atendidas por el consultorio jurídico, con sus consultas y casos." />
      <Tarjeta sinPadding>
        <form className="p-4 border-b border-gray-100" onSubmit={e => e.preventDefault()}>
          <Buscador valor={q} alCambiar={setQ} buscando={cargando && Boolean(datos)} placeholder="Buscar por nombre o número de documento" />
        </form>
        {error && <Alerta tipo="error" className="m-4">{error}</Alerta>}
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            filas={datos ?? []}
            alClic={setSeleccionado}
            vacio={<Vacio icono="users" titulo="No hay solicitantes" texto="Los solicitantes se registran al crear una consulta o una entrevista." />}
            columnas={[
              { titulo: 'Nombre', render: f => <span className="font-semibold text-gray-800">{f.nombre}</span> },
              { titulo: 'Documento', render: f => `${f.tipoDocumento} ${f.documento}` },
              { titulo: 'Contacto', render: f => <span>{f.celular}<br /><span className="text-xs text-gray-500">{f.email}</span></span> },
              { titulo: 'Municipio', campo: 'municipio' },
              { titulo: 'Consultas', campo: 'consultas', className: 'text-center' },
              { titulo: 'Casos', campo: 'casos', className: 'text-center' },
              { titulo: 'Registro', render: f => fecha(f.fechaRegistro) },
            ]}
          />
        )}
      </Tarjeta>
      {seleccionado && <DetalleSolicitante id={seleccionado.id} alCerrar={() => setSeleccionado(null)} />}
    </div>
  )
}

function DetalleSolicitante({ id, alCerrar }) {
  const { datos: s, cargando } = useDatos(`/api/solicitantes/${id}`)
  return (
    <Modal abierto alCerrar={alCerrar} titulo={s ? `${s.nombre1} ${s.nombre2 ?? ''} ${s.apellido1} ${s.apellido2 ?? ''}` : 'Solicitante'} ancho="max-w-3xl">
      {cargando || !s ? <Cargando /> : (
        <div className="space-y-6">
          <div className="grid sm:grid-cols-3 gap-4">
            <Dato etiqueta="Documento" valor={`${s.tipoDocumento} ${s.nrodi}`} />
            <Dato etiqueta="Fecha de nacimiento" valor={fecha(s.fechaNacimiento)} />
            <Dato etiqueta="Teléfono" valor={s.celular} />
            <Dato etiqueta="Correo" valor={s.email} />
            <Dato etiqueta="Dirección" valor={s.direccion} />
            <Dato etiqueta="Grupo SISBÉN" valor={s.grupoSisben} />
          </div>
          <div>
            <h4 className="font-bold text-gray-800 mb-2">Casos</h4>
            {s.casos.length ? (
              <ul className="divide-y divide-gray-100 border border-gray-100 rounded-lg">
                {s.casos.map(c => (
                  <li key={c.radicado} className="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                    <Link to={`/casos/${c.radicado}`} className="font-semibold text-sialeg-oscuro hover:underline">{c.radicado}</Link>
                    <span className="text-sm text-gray-600">{c.area} · {fecha(c.fecha)}</span>
                    <Insignia estado={c.estado} texto={c.estadoTexto} />
                  </li>
                ))}
              </ul>
            ) : <p className="text-sm text-gray-500">Sin casos.</p>}
          </div>
          <div>
            <h4 className="font-bold text-gray-800 mb-2">Consultas</h4>
            {s.consultas.length ? (
              <ul className="space-y-2">
                {s.consultas.map(c => (
                  <li key={c.id} className="border border-gray-100 rounded-lg px-4 py-2.5">
                    <p className="text-xs text-gray-500">{fechaHora(c.fecha)} · {c.area ?? 'Sin área'} · {c.practicante}</p>
                    <p className="text-sm text-gray-800">{c.descripcion}</p>
                  </li>
                ))}
              </ul>
            ) : <p className="text-sm text-gray-500">Sin consultas.</p>}
          </div>
          {s.eliminaciones.length > 0 && (
            <div>
              <h4 className="font-bold text-gray-800 mb-2">Historial de eliminaciones</h4>
              <ul className="space-y-2">
                {s.eliminaciones.map(x => (
                  <li key={x.id} className="border-l-4 border-gray-300 bg-gray-50 rounded-r-lg px-4 py-2.5">
                    <p className="text-xs text-gray-500">{fechaHora(x.fecha)} · {x.usuario}</p>
                    <p className="text-sm text-gray-800">{x.descripcion}</p>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
      )}
    </Modal>
  )
}
