import { useEffect, useRef, useState } from 'react'
import { api } from '../api/client'
import { Boton, Icono } from './ui'

/**
 * Firma manuscrita con el mouse, el lápiz o el dedo.
 * Devuelve una imagen JPEG (data URL) con fondo blanco, lista para insertarse en los PDF.
 *  - valor: data URL actual (o null)
 *  - alCambiar(dataUrl | null)
 *  - permitirGuardada: si la persona ya registró su firma en el Perfil, solo se muestra el botón «Añadir firma»
 */
export default function FirmaPad({ etiqueta = 'Firma', valor, alCambiar, permitirGuardada = false, alto = 170 }) {
  const canvas = useRef(null)
  const dibujando = useRef(false)
  const ultimo = useRef(null)
  const trazos = useRef(0)
  const [editando, setEditando] = useState(!valor)
  // undefined = consultando; null = no tiene firma registrada
  const [guardada, setGuardada] = useState(permitirGuardada ? undefined : null)
  const [errorImagen, setErrorImagen] = useState('')
  const inputImagen = useRef(null)

  useEffect(() => {
    if (!permitirGuardada) return
    let vigente = true
    api('/api/perfil/firma').then(d => vigente && setGuardada(d.firma ?? null)).catch(() => vigente && setGuardada(null))
    return () => { vigente = false }
  }, [permitirGuardada])

  useEffect(() => { if (!valor) setEditando(true) }, [valor])

  const conCanvas = guardada === null && (editando || !valor)

  // Ajusta el canvas al ancho disponible (nítido en pantallas de alta densidad)
  useEffect(() => {
    if (!conCanvas) return
    const c = canvas.current
    const ajustar = () => {
      const r = c.getBoundingClientRect()
      const escala = window.devicePixelRatio || 1
      c.width = r.width * escala
      c.height = alto * escala
      const ctx = c.getContext('2d')
      ctx.scale(escala, escala)
      ctx.fillStyle = '#ffffff'
      ctx.fillRect(0, 0, r.width, alto)
      ctx.lineWidth = 2.4
      ctx.lineCap = 'round'
      ctx.lineJoin = 'round'
      ctx.strokeStyle = '#14287a'
      trazos.current = 0
    }
    ajustar()
    window.addEventListener('resize', ajustar)
    return () => window.removeEventListener('resize', ajustar)
  }, [conCanvas, alto])

  const punto = e => {
    const r = canvas.current.getBoundingClientRect()
    return { x: e.clientX - r.left, y: e.clientY - r.top }
  }
  const inicio = e => {
    e.preventDefault()
    canvas.current.setPointerCapture(e.pointerId)
    dibujando.current = true
    ultimo.current = punto(e)
  }
  const mover = e => {
    if (!dibujando.current) return
    const ctx = canvas.current.getContext('2d')
    const p = punto(e)
    ctx.beginPath()
    ctx.moveTo(ultimo.current.x, ultimo.current.y)
    ctx.lineTo(p.x, p.y)
    ctx.stroke()
    ultimo.current = p
    trazos.current++
  }
  const fin = () => {
    if (!dibujando.current) return
    dibujando.current = false
  }

  const limpiar = () => {
    const c = canvas.current
    const ctx = c.getContext('2d')
    ctx.fillStyle = '#ffffff'
    ctx.fillRect(0, 0, c.width, c.height)
    trazos.current = 0
  }

  // Firma escaneada o fotografiada (JPG/PNG): se pasa a JPEG con fondo blanco y máximo 800 × 300 px
  const subirImagen = e => {
    const archivo = e.target.files?.[0]
    e.target.value = ''
    setErrorImagen('')
    if (!archivo) return
    if (!['image/jpeg', 'image/png'].includes(archivo.type)) return setErrorImagen('La firma debe ser una imagen JPG o PNG.')
    if (archivo.size > 5 * 1024 * 1024) return setErrorImagen('La imagen supera 5 MB.')
    const url = URL.createObjectURL(archivo)
    const img = new Image()
    img.onload = () => {
      const escala = Math.min(1, 800 / img.width, 300 / img.height)
      const c = document.createElement('canvas')
      c.width = Math.round(img.width * escala)
      c.height = Math.round(img.height * escala)
      const ctx = c.getContext('2d')
      ctx.fillStyle = '#ffffff'
      ctx.fillRect(0, 0, c.width, c.height)
      ctx.drawImage(img, 0, 0, c.width, c.height)
      URL.revokeObjectURL(url)
      alCambiar(c.toDataURL('image/jpeg', 0.9))
      setEditando(false)
    }
    img.onerror = () => { URL.revokeObjectURL(url); setErrorImagen('No se pudo leer la imagen.') }
    img.src = url
  }

  const confirmar = () => {
    if (trazos.current < 8) return
    alCambiar(canvas.current.toDataURL('image/jpeg', 0.85))
    setEditando(false)
  }

  return (
    <div>
      <p className="text-sm font-medium text-gray-700 mb-1">{etiqueta}</p>
      {!editando && valor ? (
        <div className="border border-gray-200 rounded-lg p-3 bg-white">
          <img src={valor} alt={etiqueta} className="h-24 object-contain mx-auto" />
          <div className="flex justify-center gap-2 mt-2">
            <Boton variante="secundario" tamano="sm" icono={guardada ? 'x' : 'pen'} onClick={() => { alCambiar(null); setEditando(true) }}>{guardada ? 'Quitar firma' : 'Volver a firmar'}</Boton>
          </div>
        </div>
      ) : guardada === undefined ? (
        <p className="text-sm text-gray-400 py-6 text-center border border-gray-200 rounded-lg">Consultando tu firma...</p>
      ) : guardada ? (
        <div className="border-2 border-dashed border-gray-300 rounded-lg bg-white px-4 py-6 text-center">
          <Boton icono="pen" onClick={() => { alCambiar(guardada); setEditando(false) }}>Añadir firma</Boton>
          <p className="text-xs text-gray-500 mt-2">Se usará la firma que registraste en tu Perfil.</p>
        </div>
      ) : (
        <div>
          <div className="relative">
            <canvas
              ref={canvas}
              className="firma-canvas w-full rounded-lg border-2 border-dashed border-gray-300 bg-white cursor-crosshair"
              style={{ height: alto }}
              onPointerDown={inicio}
              onPointerMove={mover}
              onPointerUp={fin}
              onPointerLeave={fin}
            />
            <span className="pointer-events-none absolute bottom-3 left-4 right-4 border-t border-gray-300" />
            <span className="pointer-events-none absolute top-2 left-3 text-xs text-gray-400 flex items-center gap-1">
              <Icono nombre="pen" className="w-3 h-3" /> Firme dentro del recuadro con el mouse o el dedo
            </span>
          </div>
          <div className="flex flex-wrap gap-2 mt-2">
            <Boton tamano="sm" icono="check" onClick={confirmar}>Confirmar firma</Boton>
            <Boton variante="secundario" tamano="sm" onClick={limpiar}>Limpiar</Boton>
            <Boton variante="secundario" tamano="sm" icono="upload" onClick={() => inputImagen.current.click()}>Subir imagen (JPG o PNG)</Boton>
            <input ref={inputImagen} type="file" accept="image/jpeg,image/png" className="hidden" onChange={subirImagen} />
          </div>
          {errorImagen && <p className="text-xs text-red-600 mt-1">{errorImagen}</p>}
        </div>
      )}
    </div>
  )
}
