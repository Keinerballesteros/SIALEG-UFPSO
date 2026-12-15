import { createContext, useCallback, useContext, useMemo, useState } from 'react'
import { Icono } from './ui'

const AvisosContext = createContext(null)
export const useAvisos = () => useContext(AvisosContext)

/** Mensajes emergentes (éxito / error) en la esquina inferior derecha */
export function AvisosProvider({ children }) {
  const [avisos, setAvisos] = useState([])

  const quitar = useCallback(id => setAvisos(a => a.filter(x => x.id !== id)), [])
  const mostrar = useCallback((texto, tipo = 'exito') => {
    const id = Math.random().toString(36).slice(2)
    setAvisos(a => [...a, { id, texto, tipo }])
    setTimeout(() => quitar(id), tipo === 'error' ? 7000 : 4000)
  }, [quitar])

  const valor = useMemo(() => ({
    exito: t => mostrar(t, 'exito'),
    error: e => mostrar(typeof e === 'string' ? e : e?.message ?? 'Ocurrió un error', 'error'),
  }), [mostrar])

  return (
    <AvisosContext.Provider value={valor}>
      {children}
      <div className="fixed bottom-4 right-4 z-[80] flex flex-col gap-2 w-[min(24rem,calc(100vw-2rem))]" aria-live="polite">
        {avisos.map(a => (
          <div key={a.id} role="status" className={`flex items-start gap-3 bg-white shadow-lg rounded-lg px-4 py-3 text-sm border-l-4 ${a.tipo === 'error' ? 'border-red-600' : 'border-green-600'}`}>
            <span className={a.tipo === 'error' ? 'text-red-600' : 'text-green-600'}><Icono nombre={a.tipo === 'error' ? 'alerta' : 'check'} /></span>
            <p className="flex-1 text-gray-800">{a.texto}</p>
            <button onClick={() => quitar(a.id)} className="text-gray-400 hover:text-gray-700 cursor-pointer" aria-label="Cerrar"><Icono nombre="x" className="w-4 h-4" /></button>
          </div>
        ))}
      </div>
    </AvisosContext.Provider>
  )
}
