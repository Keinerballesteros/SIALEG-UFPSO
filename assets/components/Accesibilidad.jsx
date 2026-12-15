import { useCallback, useEffect, useRef, useState } from 'react'

/**
 * Menú de accesibilidad (esquina inferior izquierda, atajo Alt + A).
 * Las preferencias se guardan en el navegador de cada persona.
 */
const CLAVE = 'sialeg.accesibilidad'
const INICIAL = {
  texto: 100, oscuro: false, contraste: false, grises: false, saturacion: false, enlaces: false, fuente: false,
  interlineado: false, letras: false, cursor: false, guia: false, animaciones: false, imagenes: false, lectura: false,
}

// Opciones que se activan con una clase en <html> (los estilos están en app.css)
const CLASES = {
  oscuro: 'a11y-oscuro', enlaces: 'a11y-enlaces', fuente: 'a11y-fuente', interlineado: 'a11y-interlineado',
  letras: 'a11y-letras', cursor: 'a11y-cursor', animaciones: 'a11y-sin-animacion', imagenes: 'a11y-sin-imagenes',
}

const OPCIONES = [
  { id: 'oscuro', titulo: 'Modo oscuro', icono: 'M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z' },
  { id: 'contraste', titulo: 'Alto contraste', icono: 'M12 3v18m9-9a9 9 0 11-18 0 9 9 0 0118 0z' },
  { id: 'grises', titulo: 'Escala de grises', icono: 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z' },
  { id: 'saturacion', titulo: 'Colores suaves', icono: 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01' },
  { id: 'enlaces', titulo: 'Resaltar enlaces y botones', icono: 'M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1' },
  { id: 'fuente', titulo: 'Fuente legible', icono: 'M4 6h16M4 12h10M4 18h7' },
  { id: 'interlineado', titulo: 'Más espacio entre líneas', icono: 'M4 6h16M4 12h16M4 18h16M2 4v16' },
  { id: 'letras', titulo: 'Más espacio entre letras', icono: 'M3 7h18M3 12h18M3 17h18M8 4v16M16 4v16' },
  { id: 'cursor', titulo: 'Cursor grande', icono: 'M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5' },
  { id: 'guia', titulo: 'Guía de lectura', icono: 'M3 10h18M3 14h18' },
  { id: 'animaciones', titulo: 'Detener animaciones', icono: 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z' },
  { id: 'imagenes', titulo: 'Ocultar imágenes', icono: 'M3 3l18 18M10.584 10.587a2 2 0 002.828 2.83M9.363 5.365A9.466 9.466 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-1.563 3.029M6.228 6.228A10.45 10.45 0 002.458 12C3.732 16.057 7.523 19 12 19a9.74 9.74 0 005.39-1.61' },
  { id: 'lectura', titulo: 'Leer en voz alta al pasar el cursor', icono: 'M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z' },
]

function leerPreferencias() {
  try {
    return { ...INICIAL, ...(JSON.parse(localStorage.getItem(CLAVE)) ?? {}) }
  } catch {
    return INICIAL
  }
}

function Trazo({ d, className = 'w-5 h-5' }) {
  return (
    <svg className={className} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d={d} />
    </svg>
  )
}

function hablar(texto) {
  if (!('speechSynthesis' in window) || !texto) return
  window.speechSynthesis.cancel()
  const u = new SpeechSynthesisUtterance(texto.slice(0, 600))
  u.lang = 'es-CO'
  u.rate = 0.95
  window.speechSynthesis.speak(u)
}

export default function Accesibilidad() {
  const [pref, setPref] = useState(leerPreferencias)
  const [abierto, setAbierto] = useState(false)
  const [guiaY, setGuiaY] = useState(-100)
  const panel = useRef(null)
  const boton = useRef(null)

  // Aplica las preferencias a la página
  useEffect(() => {
    const html = document.documentElement
    html.style.fontSize = pref.texto === 100 ? '' : `${pref.texto}%`
    Object.entries(CLASES).forEach(([k, clase]) => html.classList.toggle(clase, Boolean(pref[k])))
    const filtros = [
      pref.oscuro && 'invert(1) hue-rotate(180deg)',
      pref.contraste && 'contrast(1.35)',
      pref.grises && 'grayscale(1)',
      pref.saturacion && 'saturate(0.45)',
    ].filter(Boolean)
    html.style.filter = filtros.join(' ')
    try { localStorage.setItem(CLAVE, JSON.stringify(pref)) } catch { /* modo privado: no se guarda */ }
  }, [pref])

  // Guía de lectura: franja que sigue al cursor
  useEffect(() => {
    if (!pref.guia) return
    const mover = e => setGuiaY(e.clientY)
    window.addEventListener('mousemove', mover)
    return () => window.removeEventListener('mousemove', mover)
  }, [pref.guia])

  // Lectura en voz alta del texto bajo el cursor
  useEffect(() => {
    if (!pref.lectura) { window.speechSynthesis?.cancel(); return }
    let t = null
    let ultimo = null
    const sobre = e => {
      const el = e.target.closest('button, a, label, h1, h2, h3, h4, p, td, th, li, span, input, select, textarea')
      if (!el || el === ultimo || panel.current?.contains(el)) return
      ultimo = el
      clearTimeout(t)
      t = setTimeout(() => {
        const texto = el.getAttribute('aria-label') || el.value || el.innerText || el.getAttribute('placeholder')
        hablar(texto?.trim())
      }, 450)
    }
    document.addEventListener('mouseover', sobre)
    return () => { document.removeEventListener('mouseover', sobre); clearTimeout(t) }
  }, [pref.lectura])

  // Atajo Alt + A y cerrar con Escape o al hacer clic afuera
  useEffect(() => {
    const tecla = e => {
      if (e.altKey && (e.key === 'a' || e.key === 'A')) { e.preventDefault(); setAbierto(v => !v) }
      if (e.key === 'Escape') setAbierto(false)
    }
    const fuera = e => {
      if (abierto && !panel.current?.contains(e.target) && !boton.current?.contains(e.target)) setAbierto(false)
    }
    document.addEventListener('keydown', tecla)
    document.addEventListener('mousedown', fuera)
    return () => { document.removeEventListener('keydown', tecla); document.removeEventListener('mousedown', fuera) }
  }, [abierto])

  const alternar = id => setPref(p => ({ ...p, [id]: !p[id] }))
  const texto = delta => setPref(p => ({ ...p, texto: Math.min(160, Math.max(80, p.texto + delta)) }))
  const restablecer = useCallback(() => { window.speechSynthesis?.cancel(); setPref(INICIAL) }, [])
  const activas = Object.entries(pref).filter(([k, v]) => k !== 'texto' && v).length + (pref.texto !== 100 ? 1 : 0)

  return (
    <>
      {pref.guia && (
        <div aria-hidden="true" className="fixed left-0 right-0 z-[90] pointer-events-none" style={{ top: guiaY - 22, height: 44 }}>
          <div className="h-full border-y-2 border-[#e2001a] bg-yellow-200/25" />
        </div>
      )}

      <button
        ref={boton}
        onClick={() => setAbierto(!abierto)}
        className="a11y-color-real fixed bottom-4 left-4 z-[85] w-12 h-12 rounded-full bg-[#e2001a] text-white shadow-lg grid place-items-center cursor-pointer hover:scale-105 transition focus:outline-none focus:ring-4 focus:ring-red-300"
        aria-label="Menú de accesibilidad (Alt + A)"
        aria-expanded={abierto}
        title="Accesibilidad (Alt + A)"
      >
        <svg className="w-7 h-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <circle cx="12" cy="4" r="2" />
          <path d="M20 8.5c0 .55-.45 1-1 1h-4.2v3.2l1.9 6.6c.15.53-.16 1.08-.69 1.23-.53.15-1.08-.16-1.23-.69L12.9 14h-1.8l-1.88 5.84c-.15.53-.7.84-1.23.69-.53-.15-.84-.7-.69-1.23L9.2 12.7V9.5H5c-.55 0-1-.45-1-1s.45-1 1-1h14c.55 0 1 .45 1 1z" />
        </svg>
        {activas > 0 && <span className="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-white text-[#e2001a] border-2 border-[#e2001a] text-xs font-bold grid place-items-center">{activas}</span>}
      </button>

      {abierto && (
        <div
          ref={panel}
          role="dialog"
          aria-label="Opciones de accesibilidad"
          className="fixed bottom-20 left-4 z-[85] w-[min(24rem,calc(100vw-2rem))] max-h-[calc(100vh-7rem)] overflow-y-auto bg-white text-gray-800 rounded-2xl shadow-2xl border border-gray-200"
        >
          <div className="a11y-color-real flex items-center justify-between px-5 py-4 bg-[#e2001a] text-white rounded-t-2xl">
            <div>
              <p className="font-bold">Accesibilidad</p>
              <p className="text-xs opacity-80">Ajusta la página a tus necesidades · Alt + A</p>
            </div>
            <button onClick={() => setAbierto(false)} className="cursor-pointer p-1 rounded hover:bg-white/15" aria-label="Cerrar">
              <Trazo d="M6 18L18 6M6 6l12 12" />
            </button>
          </div>

          <div className="p-4 space-y-4">
            <div>
              <p className="text-sm font-semibold mb-2">Tamaño del texto</p>
              <div className="flex items-center gap-2">
                <button onClick={() => texto(-10)} className="w-11 h-11 rounded-lg border border-gray-300 font-bold cursor-pointer hover:bg-gray-50" aria-label="Reducir texto">A−</button>
                <div className="flex-1 h-11 rounded-lg bg-gray-100 grid place-items-center font-semibold" aria-live="polite">{pref.texto}%</div>
                <button onClick={() => texto(10)} className="w-11 h-11 rounded-lg border border-gray-300 font-bold text-lg cursor-pointer hover:bg-gray-50" aria-label="Aumentar texto">A+</button>
              </div>
            </div>

            <div className="grid grid-cols-2 gap-2">
              {OPCIONES.map(o => (
                <button
                  key={o.id}
                  onClick={() => alternar(o.id)}
                  aria-pressed={pref[o.id]}
                  className={`flex flex-col items-center justify-center gap-1.5 text-center rounded-xl border-2 px-2 py-3 text-xs font-semibold cursor-pointer transition ${pref[o.id] ? 'border-[#e2001a] bg-red-50 text-[#e2001a]' : 'border-gray-200 hover:bg-gray-50'}`}
                >
                  <Trazo d={o.icono} className="w-6 h-6" />
                  {o.titulo}
                </button>
              ))}
            </div>

            {'speechSynthesis' in window && (
              <button
                onClick={() => hablar(window.getSelection()?.toString() || document.querySelector('main')?.innerText || document.body.innerText)}
                className="w-full rounded-xl border-2 border-gray-200 px-3 py-2.5 text-sm font-semibold cursor-pointer hover:bg-gray-50"
              >
                Leer el texto seleccionado (o la página)
              </button>
            )}

            <button onClick={restablecer} className="w-full rounded-xl bg-gray-800 text-white px-3 py-2.5 text-sm font-semibold cursor-pointer hover:bg-gray-700">
              Restablecer todo
            </button>
          </div>
        </div>
      )}
    </>
  )
}
