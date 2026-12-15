import { Navigate } from 'react-router-dom'
import { useAuth } from './AuthContext'

export default function RequiereModulo({ modulo, accion = 'ver', children }) {
  const { puede } = useAuth()
  return puede(modulo, accion) ? children : <Navigate to="/" replace />
}
