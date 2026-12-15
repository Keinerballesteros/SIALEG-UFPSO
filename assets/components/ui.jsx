import { useEffect, useId } from 'react'
import { COLOR_ESTADO, TEXTO_ESTADO } from '../utils/formato'

// ---------- Iconos (trazos de Heroicons outline) ----------
export const ICONOS = {
  user: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
  users: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
  chart: 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
  clipboard: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  chat: 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
  folder: 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
  gavel: 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3',
  calendar: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
  'user-cog': 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
  search: 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
  plus: 'M12 4v16m8-8H4',
  bell: 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
  doc: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
  download: 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4',
  upload: 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12',
  clip: 'M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13',
  pen: 'M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z',
  trash: 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
  check: 'M5 13l4 4L19 7',
  x: 'M6 18L18 6M6 6l12 12',
  back: 'M10 19l-7-7m0 0l7-7m-7 7h18',
  swap: 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
  eye: 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
  handshake: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
  clock: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
  lock: 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
  unlock: 'M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z',
  salir: 'M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1',
  menu: 'M4 6h16M4 12h16M4 18h16',
  cerrar: 'M6 18L18 6M6 6l12 12',
  info: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
  monitor: 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
  alerta: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
}

export function Icono({ nombre, className = 'w-5 h-5' }) {
  return (
    <svg className={`${className} shrink-0`} fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d={ICONOS[nombre] ?? ICONOS.folder} />
    </svg>
  )
}

// ---------- Botones ----------
const VARIANTES = {
  primario: 'bg-sialeg text-white hover:opacity-85 shadow-sm',
  secundario: 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50',
  suave: 'bg-red-50 text-sialeg-oscuro hover:bg-red-100',
  peligro: 'bg-white text-red-700 border border-red-200 hover:bg-red-50',
  exito: 'bg-green-600 text-white hover:bg-green-700 shadow-sm',
  fantasma: 'text-gray-600 hover:bg-gray-100',
}

export function Boton({ variante = 'primario', icono, cargando, children, className = '', tamano = 'md', ...props }) {
  const t = tamano === 'sm' ? 'px-3 py-1.5 text-sm' : 'px-4 py-2'
  return (
    <button
      type="button"
      disabled={cargando || props.disabled}
      className={`inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed ${t} ${VARIANTES[variante]} ${className}`}
      {...props}
    >
      {cargando ? <Spinner className="w-4 h-4" /> : icono && <Icono nombre={icono} className="w-4 h-4" />}
      {children}
    </button>
  )
}

export function Spinner({ className = 'w-6 h-6' }) {
  return (
    <svg className={`animate-spin ${className}`} viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <circle cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" className="opacity-25" />
      <path fill="currentColor" className="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
    </svg>
  )
}

export function Cargando({ texto = 'Cargando...' }) {
  return (
    <div className="flex items-center gap-3 text-gray-500 py-10 justify-center">
      <Spinner className="w-5 h-5 text-sialeg" /> {texto}
    </div>
  )
}

// ---------- Estructura ----------
export function TituloPagina({ titulo, subtitulo, children }) {
  return (
    <div className="flex flex-wrap items-end justify-between gap-4 mb-6">
      <div>
        <h1 className="text-2xl font-bold text-sialeg-oscuro">{titulo}</h1>
        {subtitulo && <p className="text-gray-600 mt-1">{subtitulo}</p>}
      </div>
      {children && <div className="flex flex-wrap gap-2">{children}</div>}
    </div>
  )
}

export function Tarjeta({ titulo, acciones, children, className = '', sinPadding }) {
  return (
    <section className={`bg-white rounded-xl shadow-sm ${className}`}>
      {(titulo || acciones) && (
        <div className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-gray-100">
          {titulo && <h2 className="text-lg font-bold text-gray-800">{titulo}</h2>}
          {acciones && <div className="flex flex-wrap gap-2">{acciones}</div>}
        </div>
      )}
      <div className={sinPadding ? '' : 'p-5'}>{children}</div>
    </section>
  )
}

export function Insignia({ estado, texto, className = '' }) {
  return (
    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap ${COLOR_ESTADO[estado] ?? 'bg-gray-100 text-gray-700'} ${className}`}>
      {texto ?? TEXTO_ESTADO[estado] ?? estado}
    </span>
  )
}

export function Vacio({ icono = 'folder', titulo = 'Sin registros', texto, children }) {
  return (
    <div className="text-center py-12 px-4">
      <div className="w-14 h-14 rounded-full bg-red-50 text-sialeg grid place-items-center mx-auto mb-3">
        <Icono nombre={icono} className="w-7 h-7" />
      </div>
      <p className="font-semibold text-gray-800">{titulo}</p>
      {texto && <p className="text-sm text-gray-500 mt-1 max-w-md mx-auto">{texto}</p>}
      {children && <div className="mt-4">{children}</div>}
    </div>
  )
}

export function Alerta({ tipo = 'info', children, className = '' }) {
  const estilos = {
    info: 'bg-blue-50 border-blue-200 text-blue-800',
    aviso: 'bg-amber-50 border-amber-200 text-amber-900',
    error: 'bg-red-50 border-red-200 text-red-800',
    exito: 'bg-green-50 border-green-200 text-green-800',
  }
  return (
    <div className={`flex gap-3 border rounded-lg px-4 py-3 text-sm ${estilos[tipo]} ${className}`}>
      <Icono nombre={tipo === 'exito' ? 'check' : tipo === 'info' ? 'info' : 'alerta'} className="w-5 h-5 mt-0.5" />
      <div className="min-w-0">{children}</div>
    </div>
  )
}

export function Dato({ etiqueta, valor, className = '' }) {
  return (
    <div className={`min-w-0 ${className}`}>
      <p className="text-xs text-gray-500">{etiqueta}</p>
      <p className="text-sm font-semibold text-gray-800 break-words whitespace-pre-line">{valor || valor === 0 ? valor : '—'}</p>
    </div>
  )
}

// ---------- Formularios ----------
const INPUT = 'w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:ring-2 focus:ring-sialeg focus:border-sialeg outline-none disabled:bg-gray-100 disabled:text-gray-500'

export function Campo({ etiqueta, requerido, ayuda, error, children, className = '' }) {
  return (
    <label className={`block min-w-0 ${className}`}>
      {etiqueta && (
        <span className="block text-sm font-medium text-gray-700 mb-1">
          {etiqueta} {requerido && <span className="text-sialeg">*</span>}
        </span>
      )}
      {children}
      {ayuda && !error && <span className="block text-xs text-gray-500 mt-1">{ayuda}</span>}
      {error && <span className="block text-xs text-red-600 mt-1">{error}</span>}
    </label>
  )
}

export function Entrada({ etiqueta, requerido, ayuda, className = '', valor, alCambiar, ...props }) {
  return (
    <Campo etiqueta={etiqueta} requerido={requerido} ayuda={ayuda} className={className}>
      <input className={INPUT} value={valor ?? ''} onChange={e => alCambiar?.(e.target.value)} {...props} />
    </Campo>
  )
}

/**
 * Valor en pesos colombianos: se muestra «$ 1.000.000» y se guarda solo con dígitos ("1000000").
 * Acepta también el formato que llega de la base de datos ("900000.00").
 */
export function EntradaDinero({ etiqueta, requerido, ayuda, className = '', valor, alCambiar, ...props }) {
  const crudo = valor === null || valor === undefined || valor === '' ? '' : String(Math.round(Number(String(valor).replace(/[^\d.]/g, '')) || 0))
  const mostrado = crudo === '' ? '' : `$ ${new Intl.NumberFormat('es-CO').format(Number(crudo))}`
  return (
    <Campo etiqueta={etiqueta} requerido={requerido} ayuda={ayuda} className={className}>
      <input
        className={`${INPUT} tabular-nums`}
        inputMode="numeric"
        placeholder="$ 0"
        value={mostrado}
        onChange={e => alCambiar?.(e.target.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 13))}
        {...props}
      />
    </Campo>
  )
}

export function AreaTexto({ etiqueta, requerido, ayuda, className = '', valor, alCambiar, filas = 3, max, ...props }) {
  const n = (valor ?? '').length
  return (
    <Campo etiqueta={etiqueta} requerido={requerido} ayuda={ayuda ?? (max ? `${n} / ${max} caracteres` : undefined)} className={className}>
      <textarea className={`${INPUT} resize-y`} rows={filas} maxLength={max} value={valor ?? ''} onChange={e => alCambiar?.(e.target.value)} {...props} />
    </Campo>
  )
}

export function Selector({ etiqueta, requerido, ayuda, className = '', valor, alCambiar, opciones = [], vacio = 'Seleccione...', ...props }) {
  return (
    <Campo etiqueta={etiqueta} requerido={requerido} ayuda={ayuda} className={className}>
      <select className={INPUT} value={valor ?? ''} onChange={e => alCambiar?.(e.target.value)} {...props}>
        {vacio !== false && <option value="">{vacio}</option>}
        {opciones.map(o => <option key={o.id} value={o.id}>{o.nombre}</option>)}
      </select>
    </Campo>
  )
}

/**
 * Lista desplegable con opción «Otro»: al elegirla aparece un campo para escribir cuál.
 *  - idOtro: id de la opción «Otro» del catálogo (OTR). Si la lista no la tiene, se agrega con textoOtro.
 */
export function SelectorConOtro({ etiqueta, requerido, valor, alCambiar, opciones = [], idOtro = 'OTR', textoOtro = 'Otro (escribirlo)',
  valorOtro, alCambiarOtro, etiquetaOtro = '¿Cuál?', maxOtro = 100, className = '', ...props }) {
  const lista = opciones.some(o => o.id === idOtro) ? opciones : [...opciones, { id: idOtro, nombre: textoOtro }]
  return (
    <div className={`min-w-0 ${className}`}>
      <Selector etiqueta={etiqueta} requerido={requerido} valor={valor} alCambiar={alCambiar} opciones={lista} {...props} />
      {valor === idOtro && (
        <div className="mt-2">
          <Entrada etiqueta={etiquetaOtro} requerido valor={valorOtro} alCambiar={alCambiarOtro} maxLength={maxOtro} autoFocus />
        </div>
      )}
    </div>
  )
}

/** Pregunta de Sí / No */
export function SiNo({ etiqueta, valor, alCambiar, requerido, className = '' }) {
  const nombre = useId()
  return (
    <fieldset className={className}>
      <legend className="text-sm font-medium text-gray-700 mb-1">{etiqueta} {requerido && <span className="text-sialeg">*</span>}</legend>
      <div className="flex gap-2">
        {['SI', 'NO'].map(v => (
          <label key={v} className={`flex-1 text-center cursor-pointer rounded-lg border px-3 py-2 text-sm font-semibold transition ${valor === v ? 'border-sialeg bg-red-50 text-sialeg-oscuro' : 'border-gray-300 text-gray-600 hover:bg-gray-50'}`}>
            <input type="radio" name={nombre} className="sr-only" checked={valor === v} onChange={() => alCambiar(v)} />
            {v === 'SI' ? 'Sí' : 'No'}
          </label>
        ))}
      </div>
    </fieldset>
  )
}

/** Lista de casillas (selección múltiple) */
export function Casillas({ etiqueta, opciones, valores = [], alCambiar, className = '' }) {
  const cambiar = id => alCambiar(valores.includes(id) ? valores.filter(v => v !== id) : [...valores, id])
  return (
    <fieldset className={className}>
      {etiqueta && <legend className="text-sm font-medium text-gray-700 mb-2">{etiqueta}</legend>}
      <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
        {opciones.map(o => (
          <label key={o.id} className={`flex items-center gap-2 rounded-lg border px-3 py-2 text-sm cursor-pointer transition ${valores.includes(o.id) ? 'border-sialeg bg-red-50' : 'border-gray-200 hover:bg-gray-50'}`}>
            <input type="checkbox" className="accent-[#e2001a] w-4 h-4" checked={valores.includes(o.id)} onChange={() => cambiar(o.id)} />
            {o.nombre}
          </label>
        ))}
      </div>
    </fieldset>
  )
}

/** Campo de búsqueda: filtra mientras se escribe. buscando = true muestra un indicador mientras llegan los resultados */
export function Buscador({ valor, alCambiar, placeholder = 'Buscar...', className = '', buscando = false }) {
  return (
    <div className={`relative ${className}`}>
      <span className="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 pointer-events-none"><Icono nombre="search" className="w-4 h-4" /></span>
      <input type="search" className={`${INPUT} pl-9 ${buscando ? 'pr-9' : ''}`} value={valor} placeholder={placeholder} aria-label={placeholder}
        onChange={e => alCambiar(e.target.value)} />
      {buscando && (
        <span className="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none" role="status" aria-label="Buscando">
          <span className="w-4 h-4 rounded-full border-2 border-gray-200 border-t-[#e2001a] animate-spin" />
        </span>
      )}
    </div>
  )
}

// ---------- Tabla ----------
/**
 * columnas: [{ titulo, campo | render(fila), className }]
 */
export function Tabla({ columnas, filas, alClic, vacio, clave = 'id' }) {
  if (!filas.length) return vacio ?? <Vacio />
  return (
    <div className="overflow-x-auto scroll-fino">
      <table className="w-full text-sm">
        <thead>
          <tr className="text-left text-gray-500 border-b border-gray-200">
            {columnas.map((c, i) => <th key={i} className={`px-4 py-3 font-semibold whitespace-nowrap ${c.className ?? ''}`}>{c.titulo}</th>)}
          </tr>
        </thead>
        <tbody>
          {filas.map((f, i) => (
            <tr
              key={f[clave] ?? i}
              onClick={alClic ? () => alClic(f) : undefined}
              className={`border-b border-gray-100 last:border-0 ${alClic ? 'cursor-pointer hover:bg-red-50/40' : ''}`}
            >
              {columnas.map((c, j) => (
                <td key={j} className={`px-4 py-3 align-top ${c.className ?? ''}`}>{c.render ? c.render(f) : f[c.campo] ?? '—'}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

// ---------- Pestañas ----------
export function Pestanas({ pestanas, activa, alCambiar }) {
  return (
    <div className="flex gap-1 overflow-x-auto scroll-fino border-b border-gray-200 mb-5">
      {pestanas.map(p => (
        <button
          key={p.id}
          type="button"
          onClick={() => alCambiar(p.id)}
          className={`px-4 py-2.5 text-sm font-semibold whitespace-nowrap border-b-2 -mb-px cursor-pointer transition ${activa === p.id ? 'border-sialeg text-sialeg-oscuro' : 'border-transparent text-gray-500 hover:text-gray-800'}`}
        >
          {p.titulo}
          {p.contador > 0 && <span className="ml-2 inline-grid place-items-center min-w-5 h-5 px-1 rounded-full bg-sialeg text-white text-xs">{p.contador}</span>}
        </button>
      ))}
    </div>
  )
}

// ---------- Modal ----------
export function Modal({ abierto, alCerrar, titulo, children, pie, ancho = 'max-w-2xl' }) {
  useEffect(() => {
    if (!abierto) return
    const esc = e => e.key === 'Escape' && alCerrar?.()
    document.addEventListener('keydown', esc)
    document.body.style.overflow = 'hidden'
    return () => { document.removeEventListener('keydown', esc); document.body.style.overflow = '' }
  }, [abierto, alCerrar])

  if (!abierto) return null
  return (
    <div className="fixed inset-0 z-[60] flex items-start sm:items-center justify-center p-2 sm:p-6 bg-black/50 overflow-y-auto" onMouseDown={e => e.target === e.currentTarget && alCerrar?.()}>
      <div role="dialog" aria-modal="true" className={`bg-white rounded-xl shadow-xl w-full ${ancho} my-4 flex flex-col max-h-[calc(100vh-2rem)]`}>
        <div className="flex items-center justify-between gap-4 px-5 py-4 border-b border-gray-100">
          <h3 className="text-lg font-bold text-sialeg-oscuro">{titulo}</h3>
          <button onClick={alCerrar} className="text-gray-400 hover:text-gray-700 cursor-pointer" aria-label="Cerrar"><Icono nombre="x" /></button>
        </div>
        <div className="p-5 overflow-y-auto scroll-fino">{children}</div>
        {pie && <div className="flex flex-wrap justify-end gap-2 px-5 py-4 border-t border-gray-100 bg-gray-50 rounded-b-xl">{pie}</div>}
      </div>
    </div>
  )
}
