/**
 * Cuando le toca actuar al usuario en sesión, el estado lo dice de forma explícita («Pendiente de tu revisión»).
 * Devuelve el texto o null si no le toca nada. Los listados ya vienen filtrados por rol (el asesor solo ve lo suyo).
 */
const CONSULTA = {
  COO: { REVISION_DIRECTOR: 'Pendiente de tu revisión' },
  ASE: { REVISION_ASESOR: 'Pendiente de tu revisión y firma' },
  PRA: { DEVUELTA: 'Pendiente de tu corrección' },
}
const ENTREVISTA = {
  COO: { REVISION_DIRECTOR: 'Pendiente de tu revisión', POR_ASIGNAR: 'Pendiente de que la asignes' },
  CRD: { POR_ASIGNAR: 'Pendiente de que la asignes' },
  ASE: { REVISION_ASESOR: 'Pendiente de tu revisión y firma' },
  PRA: { BORRADOR: 'Pendiente de que la envíes', DEVUELTO: 'Pendiente de tu corrección' },
}

export const turnoConsulta = (estado, acceso) => CONSULTA[acceso]?.[estado] ?? null

export const turnoEntrevista = (estado, acceso) => ENTREVISTA[acceso]?.[estado] ?? null

/** f: fila del listado de casos (cierreRevision, pendientes, devueltos, cambioAreaPendiente) */
export function turnoCaso(f, acceso) {
  if (f.estado === 'CERRADO') return null
  if (acceso === 'ASE') {
    if (f.cierreRevision === 'REVISION_ASESOR') return 'Cierre pendiente de tu revisión'
    if (Number(f.pendientes) > 0) return 'Pendiente de tu revisión'
  }
  if (acceso === 'COO' && f.cierreRevision === 'REVISION_DIRECTOR') return 'Cierre pendiente de tu aprobación'
  if (['COO', 'CRD'].includes(acceso) && f.cambioAreaPendiente) return 'Pendiente de tu respuesta'
  if (acceso === 'PRA' && Number(f.devueltos ?? 0) > 0) return 'Pendiente de tu corrección'
  return null
}
