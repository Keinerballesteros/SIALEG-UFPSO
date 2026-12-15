import { useState } from 'react'
import { Horario } from './Horario'
import { Boton, Buscador, Icono } from './ui'

/**
 * Lista de practicantes para asignar un caso: muestra su horario y, con el botón de al lado, cuántos casos lleva de cada área.
 *  - practicantes: respuesta de /api/personal/asignables
 */
export default function ElegirEstudiante({ etiqueta = 'Abogado(a) practicante que llevará el caso', practicantes, valor, alCambiar, excluir, nota }) {
  const [q, setQ] = useState('')
  const [abierto, setAbierto] = useState(null)
  const lista = (practicantes ?? []).filter(p => p.id !== excluir && `${p.nombre} ${p.codigo}`.toLowerCase().includes(q.toLowerCase()))
  return (
    <fieldset>
      <legend className="text-sm font-medium text-gray-700 mb-1">{etiqueta} <span className="text-sialeg">*</span></legend>
      <Buscador valor={q} alCambiar={setQ} placeholder="Buscar por nombre o código" className="mb-2" />
      <ul className="max-h-80 overflow-y-auto scroll-fino border border-gray-200 rounded-lg divide-y divide-gray-100 bg-white">
        {!practicantes && <li className="px-4 py-3 text-sm text-gray-500">Cargando...</li>}
        {practicantes && lista.length === 0 && <li className="px-4 py-3 text-sm text-gray-500">No hay abogados practicantes activos con esa búsqueda.</li>}
        {lista.map(p => {
          const elegido = String(valor) === String(p.id)
          return (
            <li key={p.id} className={elegido ? 'bg-red-50' : ''}>
              <div className="flex flex-wrap items-start justify-between gap-2 px-3 py-2.5">
                <label className="flex items-start gap-3 cursor-pointer flex-1 min-w-48">
                  <input type="radio" name={etiqueta} className="accent-[#e2001a] w-4 h-4 mt-1" checked={elegido} onChange={() => alCambiar(String(p.id))} />
                  <span>
                    <span className="block font-semibold text-gray-800">{p.nombre}</span>
                    <span className="block text-xs text-gray-500 mb-1">{p.codigo} · {p.casosActivos} caso(s) activo(s){p.externo ? ' · práctica externa' : ''}{nota?.(p) ? ` · ${nota(p)}` : ''}</span>
                    <Horario franjas={p.horario} />
                  </span>
                </label>
                <Boton variante="secundario" tamano="sm" icono="folder" aria-expanded={abierto === p.id} onClick={() => setAbierto(abierto === p.id ? null : p.id)}>Casos por área</Boton>
              </div>
              {abierto === p.id && (
                <div className="px-3 pb-3 pl-10">
                  {p.porArea.length === 0 ? <p className="text-sm text-gray-500 flex items-center gap-2"><Icono nombre="info" className="w-4 h-4" /> No lleva casos activos.</p> : (
                    <div className="flex flex-wrap gap-2">
                      {p.porArea.map(a => <span key={a.area} className="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">{a.area}: <b className="text-sialeg-oscuro">{a.casos}</b></span>)}
                    </div>
                  )}
                </div>
              )}
            </li>
          )
        })}
      </ul>
    </fieldset>
  )
}
