import { Link } from 'react-router-dom'
import logoSialeg from '../images/logoSIALEG.png'
import logoHorizontalUFPSO from '../images/logoHorizontalUFPSO.png'
import { useAuth } from '../auth/AuthContext'
import Notificaciones from './Notificaciones'

export default function Header() {
  const { usuario } = useAuth()
  return (
    <header
      style={{ backgroundColor: '#e2001a' }}
      className="h-[72px] flex items-stretch justify-between shadow-md sticky top-0 z-40"
    >
      <div className="flex items-center pl-4">
        <Link to="/"><img src={logoSialeg} alt="SIALEG" className="h-12 bg-white object-contain" /></Link>
      </div>

      <div className="flex items-stretch">
        {usuario && (
          <div className="flex items-center gap-3 px-4 text-white">
            <div className="hidden sm:block text-right leading-tight">
              <p className="text-sm font-semibold">{usuario.nombre}</p>
              <p className="text-xs opacity-80">Código {usuario.codigo}</p>
            </div>
            <Notificaciones />
          </div>
        )}
        {/* Mismo ancho (w-64) que el menú lateral para que queden alineados */}
        <div className="bg-white hidden md:flex items-center justify-center md:w-64">
          <img
            src={logoHorizontalUFPSO}
            alt="Universidad Francisco de Paula Santander Ocaña"
            className="h-full max-w-full object-contain"
          />
        </div>
      </div>
    </header>
  )
}
