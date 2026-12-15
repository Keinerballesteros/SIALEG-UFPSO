import { Icono } from './ui'

/**
 * Pie de página institucional.
 * conMenu: deja libre el espacio del menú lateral fijo (derecha) en pantallas medianas en adelante.
 * El botón de accesibilidad (fijo, abajo a la izquierda) queda sobre el espacio libre de la izquierda.
 */
export default function PieDePagina({ conMenu = false }) {
  return (
    <footer className={`bg-[#e6e6e6] text-gray-600 border-t border-gray-300 ${conMenu ? 'md:pr-64' : ''}`}>
      <div className="h-[3px] bg-gradient-to-r from-sialeg via-sialeg-oscuro to-transparent" aria-hidden="true" />
      <div className="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6 px-5 sm:pl-20 sm:pr-6 py-3">
        <div className="min-w-0">
          <p className="text-[13px] font-bold uppercase tracking-[0.08em] text-gray-700 leading-tight">
            SIALEG · Sistema de Información del Consultorio Jurídico
          </p>
          <p className="text-xs tracking-wide text-gray-500 leading-tight mt-0.5">
            Universidad Francisco de Paula Santander Ocaña · Colombia
          </p>
        </div>
        <div className="hidden sm:block w-px self-stretch bg-gray-300" aria-hidden="true" />
        <div className="flex items-center gap-3">
          <Icono nombre="monitor" className="w-7 h-7 text-gray-500" />
          <p className="leading-tight">
            <span className="block text-[11px] text-gray-500">Desarrollado por:</span>
            <span className="block text-sm font-bold uppercase tracking-[0.1em] text-gray-700">División de Sistemas</span>
          </p>
        </div>
        <p className="sm:ml-auto text-xs text-gray-500">© {new Date().getFullYear()} UFPSO</p>
      </div>
    </footer>
  )
}
