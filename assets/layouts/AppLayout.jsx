import { useEffect, useRef, useState } from 'react'
import { NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext'
import { Icono } from '../components/ui'

// Los iconos del menú vienen de MODU_ICONCARACTER (TVM_MODULO) y se dibujan con components/ui.jsx

export default function AppLayout() {
  const { menu, logout } = useAuth()
  const navigate = useNavigate()
  const [abierto, setAbierto] = useState(false)   // solo afecta a móviles
  const lista = useRef(null)
  const [desborda, setDesborda] = useState(false)  // quedan módulos por debajo (se muestra el degradado)

  useEffect(() => {
    const n = lista.current
    if (!n) return
    const medir = () => setDesborda(n.scrollTop + n.clientHeight < n.scrollHeight - 2)
    medir()
    const ro = new ResizeObserver(medir)
    ro.observe(n)
    n.addEventListener('scroll', medir, { passive: true })
    return () => { ro.disconnect(); n.removeEventListener('scroll', medir) }
  }, [menu])

  async function salir() {
    await logout()
    navigate('/login')
  }

  return (
    <div className="flex flex-row-reverse flex-1">
      {/* Fondo oscuro al abrir el menú en móvil */}
      {abierto && (
        <div className="fixed inset-0 bg-black/50 z-40 md:hidden" onClick={() => setAbierto(false)} />
      )}

      {/* Botón para abrir el menú en móvil */}
      <button
        onClick={() => setAbierto(true)}
        className="md:hidden fixed bottom-4 right-4 z-30 p-3 rounded-full text-white shadow-lg cursor-pointer"
        style={{ backgroundColor: '#e2001a' }}
        aria-label="Abrir menú"
      >
        <Icono nombre="menu" className="w-6 h-6" />
      </button>

      {/* Mismo ancho (w-64) que la imagen de la derecha del header */}
      <aside
        className={`fixed top-0 bottom-0 right-0 md:top-[72px] z-50 w-64 bg-white shadow-lg overflow-hidden flex flex-col
            transform transition-transform duration-300 ease-in-out
            ${abierto ? 'translate-x-0' : 'translate-x-full'}
            md:translate-x-0`}
      >
        {/* Solo la lista de módulos se desplaza (sin barra visible) y "Cerrar sesión" queda siempre abajo */}
        <div className="p-4 flex flex-col flex-1 min-h-0">
          {/* Título centrado; el botón de cerrar solo aparece en móvil */}
          <div className="relative mb-4 [@media(max-height:760px)]:mb-2 md:[@media(max-height:600px)]:hidden shrink-0">
            <h2 className="text-xl [@media(max-height:760px)]:text-lg font-bold text-gray-800 text-center">MENÚ</h2>
            <button
              onClick={() => setAbierto(false)}
              className="md:hidden absolute right-0 top-0 text-gray-600 hover:text-gray-800 cursor-pointer"
              aria-label="Cerrar menú"
            >
              <Icono nombre="cerrar" className="w-6 h-6" />
            </button>
          </div>

          <nav ref={lista} className={`menu-lateral flex-1 min-h-0 overflow-y-auto sin-barra space-y-1 -mx-1 px-1 ${desborda ? 'desborda' : ''}`}>
            {menu.map(m => (
              <NavLink
                key={m.id}
                to={m.ruta}
                onClick={() => setAbierto(false)}
                className={({ isActive }) =>
                  'flex items-center space-x-3 px-4 py-2.5 [@media(max-height:760px)]:py-2 [@media(max-height:640px)]:py-1.5 rounded-lg transition-colors ' +
                  (isActive
                    ? 'bg-red-100 text-red-700 font-semibold'
                    : 'text-gray-700 hover:bg-gray-100')
                }
              >
                <Icono nombre={m.icono} />
                <span>{m.nombre}</span>
              </NavLink>
            ))}
          </nav>

          {/* mt-auto lo empuja al fondo del menú */}
          <button
            onClick={salir}
            className="shrink-0 mt-2 w-full flex items-center space-x-3 px-4 py-2.5 [@media(max-height:640px)]:py-1.5 rounded-lg text-gray-700 hover:bg-gray-100 transition-colors border-t border-gray-200 cursor-pointer"
          >
            <Icono nombre="salir" />
            <span>Cerrar Sesión</span>
          </button>
        </div>
      </aside>

      <main className="flex-1 min-w-0 p-4 sm:p-6 bg-[#f7f7f7] md:mr-64">
        <Outlet />
      </main>
    </div>
  )
}
