import { Outlet } from 'react-router-dom'
import Header from '../components/Header'
import PieDePagina from '../components/PieDePagina'

export default function RootLayout() {
  return (
    <div className="min-h-screen flex flex-col bg-slate-100">
      <Header />
      <div className="flex-1 flex flex-col"><Outlet /></div>
      <PieDePagina conMenu />
    </div>
  )
}
