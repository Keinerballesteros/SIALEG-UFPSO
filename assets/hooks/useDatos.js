import { useCallback, useEffect, useRef, useState } from 'react'
import { api } from '../api/client'

/** Carga datos de la API y permite recargarlos. url = null para no cargar todavía. */
export function useDatos(url) {
  const [datos, setDatos] = useState(null)
  const [error, setError] = useState('')
  const [cargando, setCargando] = useState(Boolean(url))
  const vigente = useRef(0)

  const recargar = useCallback(async () => {
    if (!url) return
    const n = ++vigente.current
    setCargando(true)
    try {
      const d = await api(url)
      if (n === vigente.current) { setDatos(d); setError('') }
    } catch (e) {
      if (n === vigente.current) setError(e.message)
    } finally {
      if (n === vigente.current) setCargando(false)
    }
  }, [url])

  useEffect(() => { recargar() }, [recargar])

  return { datos, error, cargando, recargar, setDatos }
}

// Los catálogos casi no cambian: se piden una vez por sesión
let catalogosCache = null
let catalogosPromesa = null

export function useCatalogos() {
  const [catalogos, setCatalogos] = useState(catalogosCache)
  useEffect(() => {
    if (catalogosCache) return
    catalogosPromesa ??= api('/api/catalogos').then(c => (catalogosCache = c))
    catalogosPromesa.then(setCatalogos).catch(() => { catalogosPromesa = null })
  }, [])
  return catalogos
}

export function nombreDe(lista, id) {
  return lista?.find(x => x.id === id)?.nombre ?? id ?? '—'
}
