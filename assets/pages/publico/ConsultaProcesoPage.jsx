import { useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../../api/client'
import logoSialeg from '../../images/logoSIALEG.png'
import monumento from '../../images/monumentoUFPSO.jpeg'
import { Alerta, Boton, Entrada, Icono } from '../../components/ui'
import { fecha } from '../../utils/formato'

/** "¡Consulta tu proceso aquí!": el usuario ve solo la información que aprobó el asesor, sin iniciar sesión */
export default function ConsultaProcesoPage() {
  const [radicado, setRadicado] = useState('')
  const [documento, setDocumento] = useState('')
  const [r, setR] = useState(null)
  const [error, setError] = useState('')
  const [cargando, setCargando] = useState(false)

  async function consultar(e) {
    e.preventDefault()
    setCargando(true); setError(''); setR(null)
    try { setR(await api('/api/publico/consulta', { method: 'POST', body: { radicado, documento } })) } catch (err) { setError(err.message) } finally { setCargando(false) }
  }

  return (
    <div className="min-h-screen bg-[#f7f7f7] flex flex-col">
      <div style={{ backgroundColor: '#e2001a' }} className="p-2"><Link to="/login"><img src={logoSialeg} alt="SIALEG" className="h-12 bg-white" /></Link></div>
      <div className="bg-cover bg-center h-48 flex items-center px-8" style={{ backgroundImage: `linear-gradient(rgba(0,0,0,.45), rgba(0,0,0,.45)), url(${monumento})` }}>
        <h1 className="text-3xl font-bold text-white">Consulta el estado de tu proceso</h1>
      </div>
      <div className="flex-1 w-full max-w-2xl mx-auto -mt-10 px-4 pb-10">
        <form onSubmit={consultar} className="bg-white rounded-xl shadow-lg p-6 space-y-4">
          <p className="text-sm text-gray-600">Escribe el radicado interno que te entregó el consultorio (por ejemplo <b>ACCJD150920250002</b>) y tu número de documento.</p>
          <div className="grid sm:grid-cols-2 gap-4">
            <Entrada etiqueta="Radicado interno" requerido valor={radicado} alCambiar={v => setRadicado(v.toUpperCase())} maxLength={20} />
            <Entrada etiqueta="Número de documento" requerido valor={documento} alCambiar={setDocumento} maxLength={15} />
          </div>
          <Boton type="submit" icono="search" cargando={cargando} className="w-full">Consultar</Boton>
          {error && <Alerta tipo="error">{error}</Alerta>}
          {r && !r.encontrado && <Alerta tipo="aviso">{r.mensaje}</Alerta>}
          {r?.encontrado && (
            <div className="border-t border-gray-100 pt-4 space-y-4">
              <section className="border border-gray-200 rounded-xl overflow-hidden">
                <h2 className="flex items-center gap-2 px-4 py-2.5 bg-gray-50 border-b border-gray-100 font-bold text-gray-800">
                  <span className="text-sialeg"><Icono nombre="info" className="w-5 h-5" /></span>Información de tu proceso {r.radicado}
                </h2>
                <div className="px-4 py-4">
                  {r.informacion ? (
                    <>
                      <p className="text-gray-800 whitespace-pre-line">{r.informacion}</p>
                      {r.fecha && <p className="text-xs text-gray-500 mt-2">Actualizado el {fecha(r.fecha)}</p>}
                    </>
                  ) : <p className="text-sm text-gray-600">Todavía no hay novedades para mostrarte. Cuando el consultorio avance en tu proceso, aquí verás la información.</p>}
                </div>
              </section>
              <p className="text-xs text-gray-500">Por seguridad solo mostramos esta información. Si necesitas más, comunícate con el abogado practicante asignado o con el Consultorio Jurídico de la UFPSO.</p>
            </div>
          )}
        </form>
        <p className="text-center mt-6"><Link to="/login" className="text-sm font-semibold text-sialeg-oscuro hover:underline">← Volver al inicio de sesión</Link></p>
      </div>
    </div>
  )
}
