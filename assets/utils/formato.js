const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']

/** "2026-11-09 14:30:00" → Date (en hora local) */
export function aFecha(valor) {
  if (!valor) return null
  if (valor instanceof Date) return valor
  const [d, t = '00:00:00'] = String(valor).split(' ')
  const [y, m, dia] = d.split('-').map(Number)
  const [h, mi, s] = t.split(':').map(Number)
  return new Date(y, m - 1, dia, h || 0, mi || 0, s || 0)
}

export function fecha(valor) {
  const f = aFecha(valor)
  return f ? `${String(f.getDate()).padStart(2, '0')} ${MESES[f.getMonth()]} ${f.getFullYear()}` : '—'
}

export function fechaHora(valor) {
  const f = aFecha(valor)
  if (!f) return '—'
  let h = f.getHours()
  const ampm = h >= 12 ? 'p. m.' : 'a. m.'
  h = h % 12 || 12
  return `${fecha(f)}, ${h}:${String(f.getMinutes()).padStart(2, '0')} ${ampm}`
}

export function haceCuanto(valor) {
  const f = aFecha(valor)
  if (!f) return ''
  const seg = Math.round((Date.now() - f.getTime()) / 1000)
  if (seg < 60) return 'hace un momento'
  if (seg < 3600) return `hace ${Math.round(seg / 60)} min`
  if (seg < 86400) return `hace ${Math.round(seg / 3600)} h`
  if (seg < 86400 * 7) return `hace ${Math.round(seg / 86400)} d`
  return fecha(f)
}

/** Días que faltan para una fecha (negativo si ya pasó) */
export function diasPara(valor) {
  const f = aFecha(valor)
  if (!f) return null
  const hoy = new Date(); hoy.setHours(0, 0, 0, 0)
  const dia = new Date(f); dia.setHours(0, 0, 0, 0)
  return Math.round((dia - hoy) / 86400000)
}

export function dinero(valor) {
  if (valor === null || valor === undefined || valor === '') return '—'
  return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(Number(valor))
}

export function bytes(n) {
  if (!n) return '0 B'
  const u = ['B', 'KB', 'MB', 'GB']
  const i = Math.min(Math.floor(Math.log(n) / Math.log(1024)), u.length - 1)
  return `${(n / 1024 ** i).toFixed(i ? 1 : 0)} ${u[i]}`
}

/** Valor para <input type="datetime-local"> */
export function aInputFechaHora(valor) {
  const f = aFecha(valor)
  if (!f) return ''
  const p = n => String(n).padStart(2, '0')
  return `${f.getFullYear()}-${p(f.getMonth() + 1)}-${p(f.getDate())}T${p(f.getHours())}:${p(f.getMinutes())}`
}

export function hoyISO() {
  const f = new Date()
  const p = n => String(n).padStart(2, '0')
  return `${f.getFullYear()}-${p(f.getMonth() + 1)}-${p(f.getDate())}`
}

/** Colores de los estados (insignias) */
export const COLOR_ESTADO = {
  BORRADOR: 'bg-gray-100 text-gray-700',
  // Le toca actuar al usuario en sesión (utils/turno.js)
  TU_TURNO: 'bg-sialeg text-white',
  REVISION_ASESOR: 'bg-amber-100 text-amber-800',
  REVISION_DIRECTOR: 'bg-indigo-100 text-indigo-800',
  POR_ASIGNAR: 'bg-cyan-100 text-cyan-800',
  DEVUELTO: 'bg-orange-100 text-orange-800',
  EN_TRAMITE: 'bg-blue-100 text-blue-800',
  SUSPENDIDO: 'bg-red-100 text-red-800',
  SOLICITUD_CIERRE: 'bg-purple-100 text-purple-800',
  CERRADO: 'bg-green-100 text-green-800',
  PENDIENTE: 'bg-amber-100 text-amber-800',
  APROBADA: 'bg-green-100 text-green-800',
  APROBADO: 'bg-green-100 text-green-800',
  DEVUELTA: 'bg-orange-100 text-orange-800',
  PROGRAMADA: 'bg-blue-100 text-blue-800',
  REALIZADA: 'bg-green-100 text-green-800',
  APLAZADA: 'bg-amber-100 text-amber-800',
  CANCELADA: 'bg-gray-100 text-gray-600',
  ACUERDO_TOTAL: 'bg-green-100 text-green-800',
  ACUERDO_PARCIAL: 'bg-lime-100 text-lime-800',
  SIN_ACUERDO: 'bg-orange-100 text-orange-800',
  INASISTENCIA: 'bg-gray-100 text-gray-700',
  INASISTENCIA_AMBAS: 'bg-gray-100 text-gray-700',
  ACTIVA: 'bg-amber-100 text-amber-800',
  CUMPLIDA: 'bg-green-100 text-green-800',
  VENCIDA: 'bg-red-100 text-red-800',
}

export const TEXTO_ESTADO = {
  PENDIENTE: 'Pendiente de firma', APROBADA: 'Firmada', DEVUELTA: 'Devuelta', APROBADO: 'Aprobado', DEVUELTO: 'Devuelto',
  REVISION_ASESOR: 'Revisión del abogado asesor', REVISION_DIRECTOR: 'Revisión de dirección',
  PROGRAMADA: 'Programada', REALIZADA: 'Realizada', APLAZADA: 'Aplazada', CANCELADA: 'Cancelada',
  ACUERDO_TOTAL: 'Acuerdo total', ACUERDO_PARCIAL: 'Acuerdo parcial', SIN_ACUERDO: 'Sin acuerdo', INASISTENCIA: 'Inasistencia de una de las partes',
  INASISTENCIA_AMBAS: 'No asisten las dos partes', POR_ASIGNAR: 'Pendiente de asignación', ACTIVA: 'En plazo', CUMPLIDA: 'Cumplida', VENCIDA: 'Plazo vencido',
}
