import { createContext, useContext, useEffect, useState } from 'react'
import { api } from '../api/client'
import { asignarBorradores, borrarBorradores } from '../hooks/useBorrador'

const AuthContext = createContext(null)
export const useAuth = () => useContext(AuthContext)

export function AuthProvider({ children }) {
  const [usuario, setUsuario] = useState(null)
  const [menu, setMenu] = useState([])
  const [cargando, setCargando] = useState(true)

  useEffect(() => {
    api('/api/auth/me')
      .then(d => { asignarBorradores(d.usuario.codigo); setUsuario(d.usuario); setMenu(d.menu) })
      .catch(() => {})
      .finally(() => setCargando(false))

    // Si la sesión vence mientras se usa la app, se vuelve al login
    const expirada = () => { setUsuario(null); setMenu([]) }
    window.addEventListener('sialeg:sesion-expirada', expirada)
    return () => window.removeEventListener('sialeg:sesion-expirada', expirada)
  }, [])

  async function login(documento, password) {
    const d = await api('/api/auth/login', { method: 'POST', body: { documento, password } })
    asignarBorradores(d.usuario.codigo)
    setUsuario(d.usuario)
    setMenu(d.menu)
  }

  async function logout() {
    await api('/api/auth/logout', { method: 'POST' }).catch(() => {})
    borrarBorradores()
    setUsuario(null)
    setMenu([])
  }

  const puede = (modulo, accion = 'ver') =>
    menu.find(m => m.id === modulo)?.puede?.[accion] ?? false

  return (
    <AuthContext.Provider value={{ usuario, menu, cargando, login, logout, puede }}>
      {children}
    </AuthContext.Provider>
  )
}
