import { useState } from 'react'
import { abrirDocumento } from '../api/client'
import { useAvisos } from './Avisos'
import { Boton } from './ui'

/** Botones para generar un documento en PDF y en Word */
export default function BotonesDocumento({ url, nombre, etiqueta = 'Documento', soloPdf = false }) {
  const avisos = useAvisos()
  const [cargando, setCargando] = useState('')
  const abrir = async formato => {
    setCargando(formato)
    try {
      const sep = url.includes('?') ? '&' : '?'
      await abrirDocumento(`${url}${sep}formato=${formato}`, `${nombre}.${formato}`)
    } catch (e) {
      avisos.error(e)
    } finally {
      setCargando('')
    }
  }
  return (
    <div className="inline-flex flex-wrap gap-2">
      <Boton variante="secundario" tamano="sm" icono="doc" cargando={cargando === 'pdf'} onClick={() => abrir('pdf')}>{etiqueta} PDF</Boton>
      {!soloPdf && <Boton variante="secundario" tamano="sm" icono="download" cargando={cargando === 'docx'} onClick={() => abrir('docx')}>Word</Boton>}
    </div>
  )
}
