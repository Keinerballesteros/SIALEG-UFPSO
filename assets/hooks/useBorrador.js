import { useCallback, useState } from 'react'

/**
 * Borradores de formularios: lo que se escribe se conserva al cambiar de vista, sin guardar en el servidor.
 *
 * Viven solo en la memoria de la pestaña, a propósito: las entrevistas tienen datos sensibles (salud, violencia de
 * género, documentos, firmas) que no deben quedar en el disco de un computador compartido. Se borran al cerrar sesión,
 * al entrar con otro usuario y al recargar o cerrar la página.
 */
const almacen = new Map()
let dueno = null

/** Se llama al conocer el usuario en sesión: si es otra persona, los borradores de la anterior se descartan */
export function asignarBorradores(codigo) {
  if (dueno !== null && dueno !== codigo) almacen.clear()
  dueno = codigo
}

export function borrarBorradores() {
  almacen.clear()
  dueno = null
}

export const hayBorrador = clave => almacen.has(clave)
export const ponerBorrador = (clave, valor) => almacen.set(clave, valor)
export const quitarBorrador = clave => almacen.delete(clave)

/**
 * Igual que useState, pero conserva el valor bajo la clave.
 * @returns [valor, cambiar, { limpiar, cargar }]
 *  - limpiar(): vuelve al valor inicial y olvida el borrador (después de guardar)
 *  - cargar(v): pone un valor que viene del servidor sin considerarlo un borrador
 * Sin clave se comporta como un useState normal.
 */
export function useBorrador(clave, inicial) {
  const base = () => (typeof inicial === 'function' ? inicial() : inicial)
  const [valor, setValor] = useState(() => (clave && almacen.has(clave) ? almacen.get(clave) : base()))

  const cambiar = useCallback(nuevo => {
    setValor(previo => {
      const v = typeof nuevo === 'function' ? nuevo(previo) : nuevo
      if (clave) almacen.set(clave, v)
      return v
    })
  }, [clave])

  const limpiar = () => {
    if (clave) almacen.delete(clave)
    setValor(base())
  }

  return [valor, cambiar, { limpiar, cargar: setValor }]
}
