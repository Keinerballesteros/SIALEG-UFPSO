import { Icono } from './ui'

export const DIAS = [[1, 'Lunes'], [2, 'Martes'], [3, 'Miércoles'], [4, 'Jueves'], [5, 'Viernes']]
const dia = n => DIAS.find(d => d[0] === Number(n))?.[1]

/** «14:00» → «2:00 p. m.» */
export function hora12(h) {
  const [hh, mm] = h.split(':').map(Number)
  return `${(hh + 11) % 12 + 1}:${String(mm).padStart(2, '0')} ${hh < 12 ? 'a. m.' : hh === 12 ? 'm.' : 'p. m.'}`
}
export const rango = (inicio, fin) => `${hora12(inicio)} – ${hora12(fin)}`

/** Franja «1-08:00-10:00» → { dia: 1, inicio: '08:00', fin: '10:00' } */
export const leerFranja = f => ({ dia: Number(f[0]), inicio: f.slice(2, 7), fin: f.slice(8, 13) })

/** Horario de un estudiante en texto: una línea por día */
export function Horario({ franjas, vacio = 'Sin horario', className = '' }) {
  if (!franjas?.length) return <span className={`text-xs text-gray-400 ${className}`}>{vacio}</span>
  const porDia = DIAS.map(([n]) => [n, franjas.map(leerFranja).filter(f => f.dia === n)]).filter(([, l]) => l.length)
  return (
    <span className={`inline-flex flex-col gap-0.5 text-xs text-gray-600 ${className}`}>
      {porDia.map(([n, l]) => <span key={n} className="whitespace-nowrap"><b className="font-semibold text-gray-800">{dia(n)}:</b> {l.map(f => rango(f.inicio, f.fin)).join(' · ')}</span>)}
    </span>
  )
}

/** Semana en columnas (lunes a viernes) con los turnos de cada día. render(turno) dibuja cada uno */
export function SemanaTurnos({ turnos, render, vacio = 'Sin turnos' }) {
  return (
    <div className="overflow-x-auto scroll-fino">
      <div className="grid grid-cols-5 gap-2 min-w-[720px]">
        {DIAS.map(([n, nombre]) => {
          const lista = turnos.filter(t => t.dia === n)
          return (
            <div key={n} className="min-w-0">
              <h3 className="text-xs font-bold uppercase tracking-wide text-gray-500 text-center pb-2 mb-2 border-b border-gray-100">{nombre}</h3>
              <div className="space-y-2">
                {lista.length ? lista.map(t => <div key={t.id}>{render(t)}</div>) : <p className="text-xs text-gray-400 text-center py-3">{vacio}</p>}
              </div>
            </div>
          )
        })}
      </div>
    </div>
  )
}

/**
 * Turnos para escoger (el estudiante en su perfil o la directora al mover a alguien).
 * turnos: [{ id, dia, inicio, fin, cupo, ocupados }] sin contar al estudiante; valor: id del turno elegido
 */
export function HorarioSelector({ turnos, valor, alCambiar, tu = 'Tu turno' }) {
  if (!turnos.length) return <p className="text-sm text-gray-500">La dirección todavía no ha abierto turnos.</p>
  return (
    <SemanaTurnos turnos={turnos} render={t => {
      const marcado = valor === t.id
      const libres = t.cupo - t.ocupados
      const lleno = libres <= 0 && !marcado
      return (
        <button type="button" disabled={lleno} aria-pressed={marcado} onClick={() => alCambiar(t.id)}
          aria-label={`${dia(t.dia)} ${rango(t.inicio, t.fin)}, ${lleno ? 'sin cupo' : `${libres} cupos`}`}
          className={`w-full rounded-lg border px-2 py-2 text-xs text-center transition ${marcado ? 'border-sialeg bg-red-50 text-sialeg-oscuro' : lleno ? 'border-gray-100 bg-gray-100 text-gray-400 cursor-not-allowed' : 'border-gray-200 text-gray-700 hover:bg-gray-50 cursor-pointer'}`}>
          <span className="block font-semibold">{rango(t.inicio, t.fin)}</span>
          <span className="block mt-0.5">{marcado ? <span className="inline-flex items-center gap-1 font-bold"><Icono nombre="check" className="w-3.5 h-3.5" /> {tu}</span> : lleno ? 'Sin cupo' : `${libres} cupo${libres === 1 ? '' : 's'}`}</span>
        </button>
      )
    }} />
  )
}
