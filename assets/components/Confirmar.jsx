import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react'
import logo from '../images/SIALEGlogo.png'
import { Boton, Icono } from './ui'

const ConfirmarContext = createContext(null)

/**
 * Ventana de confirmación propia de SIALEG (reemplaza el confirm() del navegador).
 *   const confirmar = useConfirmar()
 *   if (await confirmar({ titulo, mensaje, detalle, aceptar })) { ... }
 */
export const useConfirmar = () => useContext(ConfirmarContext)

export function ConfirmarProvider({ children }) {
  const [pregunta, setPregunta] = useState(null)
  const cancelar = useRef(null)

  const confirmar = useCallback(opciones => new Promise(resolver => {
    setPregunta(anterior => {
      anterior?.resolver(false)   // nunca hay dos preguntas abiertas
      return { ...opciones, resolver }
    })
  }), [])

  const responder = useCallback(valor => {
    setPregunta(p => { p?.resolver(valor); return null })
  }, [])

  useEffect(() => {
    if (!pregunta) return
    const antes = document.activeElement
    cancelar.current?.focus()
    // En captura: Escape cierra solo esta ventana y no el formulario que está detrás
    const tecla = e => {
      if (e.key !== 'Escape') return
      e.preventDefault()
      e.stopImmediatePropagation()
      responder(false)
    }
    document.addEventListener('keydown', tecla, true)
    return () => {
      document.removeEventListener('keydown', tecla, true)
      antes?.focus?.()
    }
  }, [pregunta, responder])

  return (
    <ConfirmarContext.Provider value={confirmar}>
      {children}
      {pregunta && (
        <div className="fixed inset-0 z-[78] grid place-items-center p-4 bg-black/50" onMouseDown={e => e.target === e.currentTarget && responder(false)}>
          <div role="alertdialog" aria-modal="true" aria-labelledby="confirmar-titulo" aria-describedby="confirmar-mensaje"
            className="w-full max-w-md bg-white rounded-2xl shadow-2xl overflow-hidden">
            <div className="flex items-center gap-3 px-5 py-3 bg-sialeg text-white">
              <img src={logo} alt="" className="w-8 h-8 rounded-md border border-white/40" />
              <p className="font-extrabold tracking-wide">SIALEG</p>
            </div>
            <div className="px-5 pt-5 pb-4 flex gap-4">
              <span className="w-11 h-11 shrink-0 rounded-full bg-red-50 text-sialeg grid place-items-center"><Icono nombre={pregunta.icono ?? 'trash'} className="w-6 h-6" /></span>
              <div className="min-w-0">
                <h3 id="confirmar-titulo" className="text-lg font-bold text-gray-900">{pregunta.titulo}</h3>
                <div id="confirmar-mensaje">
                  {pregunta.detalle && <p className="mt-1 text-sm font-semibold text-gray-800 break-words">{pregunta.detalle}</p>}
                  {pregunta.mensaje && <p className="mt-1 text-sm text-gray-600">{pregunta.mensaje}</p>}
                </div>
              </div>
            </div>
            <div className="flex flex-wrap justify-end gap-2 px-5 py-4 bg-gray-50 border-t border-gray-100">
              <button ref={cancelar} type="button" onClick={() => responder(false)}
                className="inline-flex items-center justify-center rounded-lg font-semibold px-4 py-2 bg-white text-gray-700 border border-gray-300 hover:bg-gray-50 cursor-pointer">
                Cancelar
              </button>
              <Boton icono={pregunta.icono ?? 'trash'} onClick={() => responder(true)}>{pregunta.aceptar ?? 'Sí, eliminar'}</Boton>
            </div>
          </div>
        </div>
      )}
    </ConfirmarContext.Provider>
  )
}
