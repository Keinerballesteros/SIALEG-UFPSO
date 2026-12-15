import { useRef, useState } from 'react'
import { bytes } from '../utils/formato'
import { Icono } from './ui'

const MAX = 60 * 1024 * 1024
const ACEPTA = 'image/*,audio/*,video/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip'

/** Nombre del archivo sin extensión y con espacios: «cedula_frente.jpg» → «cedula frente» */
const sugerencia = nombre => nombre.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim()

/**
 * Selector de archivos (arrastrar y soltar). Evidencias: PDF, Word, imágenes, audios, videos...
 *  - descripciones / alCambiarDescripciones (opcional): un nombre o descripción por archivo, en el mismo orden
 */
export default function SubirArchivos({ archivos, alCambiar, multiple = true, etiqueta = 'Archivos', descripciones, alCambiarDescripciones }) {
  const input = useRef(null)
  const [sobre, setSobre] = useState(false)
  const [error, setError] = useState('')
  const conDescripcion = Array.isArray(descripciones) && typeof alCambiarDescripciones === 'function'

  const agregar = lista => {
    const nuevos = Array.from(lista)
    const grandes = nuevos.filter(f => f.size > MAX)
    setError(grandes.length ? `No se agregaron ${grandes.map(f => f.name).join(', ')}: superan 60 MB.` : '')
    const validos = nuevos.filter(f => f.size <= MAX)
    alCambiar(multiple ? [...archivos, ...validos] : validos.slice(0, 1))
    if (conDescripcion) {
      const nuevas = validos.map(f => sugerencia(f.name))
      alCambiarDescripciones(multiple ? [...descripciones, ...nuevas] : nuevas.slice(0, 1))
    }
  }

  const quitar = i => {
    alCambiar(archivos.filter((_, j) => j !== i))
    if (conDescripcion) alCambiarDescripciones(descripciones.filter((_, j) => j !== i))
  }

  return (
    <div>
      <p className="text-sm font-medium text-gray-700 mb-1">{etiqueta}</p>
      <div
        onClick={() => input.current.click()}
        onDragOver={e => { e.preventDefault(); setSobre(true) }}
        onDragLeave={() => setSobre(false)}
        onDrop={e => { e.preventDefault(); setSobre(false); agregar(e.dataTransfer.files) }}
        className={`cursor-pointer rounded-lg border-2 border-dashed px-4 py-6 text-center transition ${sobre ? 'border-sialeg bg-red-50' : 'border-gray-300 hover:bg-gray-50'}`}
      >
        <Icono nombre="upload" className="w-7 h-7 mx-auto text-gray-400" />
        <p className="text-sm text-gray-700 mt-1"><span className="font-semibold text-sialeg-oscuro">Selecciona</span> o arrastra los archivos aquí</p>
        <p className="text-xs text-gray-500">PDF, Word, imágenes, audios o videos · máximo 60 MB por archivo</p>
        <input ref={input} type="file" className="hidden" accept={ACEPTA} multiple={multiple} onChange={e => { agregar(e.target.files); e.target.value = '' }} />
      </div>
      {error && <p className="text-xs text-red-600 mt-1">{error}</p>}
      {archivos.length > 0 && (
        <ul className="mt-3 space-y-2">
          {archivos.map((f, i) => (
            <li key={i} className={`rounded-lg bg-gray-50 border border-gray-100 ${conDescripcion ? 'p-3' : 'px-3 py-1.5'}`}>
              <div className="flex items-center gap-2 text-sm">
                <Icono nombre="clip" className="w-4 h-4 text-gray-400" />
                <span className={`flex-1 truncate ${conDescripcion ? 'text-xs text-gray-500' : ''}`}>{f.name}</span>
                <span className="text-xs text-gray-500">{bytes(f.size)}</span>
                <button type="button" className="text-gray-400 hover:text-red-600 cursor-pointer" onClick={() => quitar(i)} aria-label={`Quitar ${f.name}`}>
                  <Icono nombre="x" className="w-4 h-4" />
                </button>
              </div>
              {conDescripcion && (
                <label className="block mt-2">
                  <span className="sr-only">Nombre o descripción de {f.name}</span>
                  <input
                    className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-sialeg focus:border-sialeg outline-none"
                    placeholder="Nombre o descripción (ej.: Cédula del usuario, Derecho de petición radicado...)"
                    maxLength={500}
                    value={descripciones[i] ?? ''}
                    onChange={e => alCambiarDescripciones(descripciones.map((d, j) => (j === i ? e.target.value : d)))}
                  />
                </label>
              )}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
