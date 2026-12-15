import { useEffect, useState } from 'react'

/**
 * Devuelve el valor cuando deja de cambiar durante `ms` milisegundos.
 * Sirve para buscar mientras se escribe sin consultar al servidor en cada tecla.
 */
export function useRetardo(valor, ms = 350) {
  const [retrasado, setRetrasado] = useState(valor)
  useEffect(() => {
    const t = setTimeout(() => setRetrasado(valor), ms)
    return () => clearTimeout(t)
  }, [valor, ms])
  return retrasado
}
