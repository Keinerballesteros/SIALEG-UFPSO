import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { api } from '../api/client'
import { haceCuanto } from '../utils/formato'
import { Icono } from './ui'

/** Campana de notificaciones del encabezado (se actualiza cada minuto) */
export default function Notificaciones() {
  const [datos, setDatos] = useState({ sinLeer: 0, items: [] })
  const [abierto, setAbierto] = useState(false)
  const caja = useRef(null)
  const navigate = useNavigate()

  const cargar = () => api('/api/notificaciones').then(setDatos).catch(() => {})

  useEffect(() => {
    cargar()
    const t = setInterval(cargar, 60_000)
    return () => clearInterval(t)
  }, [])

  useEffect(() => {
    const fuera = e => abierto && caja.current && !caja.current.contains(e.target) && setAbierto(false)
    document.addEventListener('mousedown', fuera)
    return () => document.removeEventListener('mousedown', fuera)
  }, [abierto])

  // Los cambios se ven de inmediato; luego se confirma con el servidor
  const abrir = n => {
    if (!n.leida) {
      setDatos(d => ({ sinLeer: Math.max(0, d.sinLeer - 1), items: d.items.map(x => x.id === n.id ? { ...x, leida: true } : x) }))
      api(`/api/notificaciones/${n.id}/leida`, { method: 'POST' }).catch(() => {}).finally(cargar)
    }
    if (n.url) {
      setAbierto(false)
      navigate(n.url)
    }
  }

  const eliminar = n => {
    setDatos(d => ({ sinLeer: d.sinLeer - (n.leida ? 0 : 1), items: d.items.filter(x => x.id !== n.id) }))
    api(`/api/notificaciones/${n.id}`, { method: 'DELETE' }).catch(() => {}).finally(cargar)
  }

  const leerTodas = () => {
    setDatos(d => ({ sinLeer: 0, items: d.items.map(x => ({ ...x, leida: true })) }))
    api('/api/notificaciones/leer-todas', { method: 'POST' }).catch(() => {}).finally(cargar)
  }

  const borrarLeidas = () => {
    setDatos(d => ({ ...d, items: d.items.filter(x => !x.leida) }))
    api('/api/notificaciones/leidas', { method: 'DELETE' }).catch(() => {}).finally(cargar)
  }
  const hayLeidas = datos.items.some(x => x.leida)

  return (
    <div className="relative" ref={caja}>
      <button
        onClick={() => { setAbierto(!abierto); if (!abierto) cargar() }}
        className="relative p-2 rounded-full text-white hover:bg-white/15 cursor-pointer"
        aria-label={`Notificaciones${datos.sinLeer ? `: ${datos.sinLeer} sin leer` : ''}`}
      >
        <Icono nombre="bell" className="w-6 h-6" />
        {datos.sinLeer > 0 && (
          <span className="absolute -top-0.5 -right-0.5 min-w-5 h-5 px-1 rounded-full bg-white text-sialeg text-xs font-bold grid place-items-center">
            {datos.sinLeer > 99 ? '99+' : datos.sinLeer}
          </span>
        )}
      </button>

      {abierto && (
        <div className="absolute right-0 mt-2 w-[min(24rem,calc(100vw-1.5rem))] bg-white rounded-xl shadow-xl border border-gray-100 z-[70] overflow-hidden">
          <div className="flex items-center justify-between gap-3 px-4 py-3 border-b border-gray-100">
            <p className="font-bold text-gray-800">Notificaciones</p>
            <div className="flex gap-3">
              {datos.sinLeer > 0 && <button onClick={leerTodas} className="text-xs font-semibold text-sialeg-oscuro hover:underline cursor-pointer">Marcar todas como leídas</button>}
              {hayLeidas && <button onClick={borrarLeidas} className="text-xs font-semibold text-gray-600 hover:underline cursor-pointer">Borrar leídas</button>}
            </div>
          </div>
          <ul className="max-h-[26rem] overflow-y-auto scroll-fino">
            {datos.items.length === 0 && <li className="px-4 py-8 text-center text-sm text-gray-500">No tienes notificaciones.</li>}
            {datos.items.map(n => (
              <li key={n.id} className={`group relative border-b border-gray-50 ${n.leida ? '' : 'bg-red-50/50'}`}>
                <button onClick={() => abrir(n)} className="w-full text-left pl-4 pr-11 py-3 hover:bg-gray-50 cursor-pointer flex gap-3">
                  <span className={`mt-1.5 w-2 h-2 rounded-full shrink-0 ${n.leida ? 'bg-transparent' : 'bg-sialeg'}`} />
                  <span className="min-w-0">
                    <span className="block text-sm font-semibold text-gray-800">{n.titulo}</span>
                    <span className="block text-sm text-gray-600 line-clamp-3">{n.mensaje}</span>
                    <span className="block text-xs text-gray-400 mt-1">{haceCuanto(n.fecha)}</span>
                  </span>
                </button>
                <button onClick={() => eliminar(n)} title="Eliminar notificación" aria-label={`Eliminar notificación: ${n.titulo}`}
                  className="absolute top-2.5 right-2.5 p-1.5 rounded-full text-gray-400 hover:text-red-700 hover:bg-red-50 cursor-pointer sm:opacity-0 sm:group-hover:opacity-100 focus:opacity-100">
                  <Icono nombre="x" className="w-4 h-4" />
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  )
}
