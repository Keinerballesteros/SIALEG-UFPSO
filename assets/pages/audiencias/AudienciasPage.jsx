import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuth } from '../../auth/AuthContext'
import { Cargando, Icono, Insignia, Pestanas, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useDatos } from '../../hooks/useDatos'
import { aFecha, diasPara, fechaHora } from '../../utils/formato'

const VISTAS = [{ id: 'proximas', titulo: 'Próximas' }, { id: 'pendientes', titulo: 'Sin resultado registrado' }, { id: 'todas', titulo: 'Historial' }]
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']

/** Tarjeta de la audiencia: se puede abrir (ir al caso) o solo ver, según el permiso */
function Elemento({ abrir, children }) {
  const clase = 'w-full text-left bg-white rounded-xl shadow-sm p-4 flex flex-wrap gap-4 items-start'
  return abrir
    ? <button onClick={abrir} className={`${clase} hover:ring-2 hover:ring-red-100 cursor-pointer`}>{children}</button>
    : <div className={clase}>{children}</div>
}

/** Agenda de audiencias agrupada por día */
export default function AudienciasPage() {
  const navigate = useNavigate()
  const { puede, usuario } = useAuth()
  // Los asesores (y la secretaría) solo consultan la agenda; no abren las audiencias
  const puedeAbrir = puede('AUDIENCIAS', 'editar')
  const [vista, setVista] = useState('proximas')
  const { datos, cargando } = useDatos(`/api/audiencias?vista=${vista}`)

  const grupos = {}
  for (const a of datos ?? []) {
    const f = aFecha(a.fecha)
    const k = `${DIAS[f.getDay()]} ${f.getDate()} de ${MESES[f.getMonth()]} de ${f.getFullYear()}`
    ;(grupos[k] ??= []).push(a)
  }

  return (
    <div className="w-full">
      <TituloPagina titulo="Audiencias" subtitulo="Agenda de audiencias. Se envían recordatorios por correo y en la app 3 días y 1 día antes." />
      <Pestanas pestanas={VISTAS} activa={vista} alCambiar={setVista} />
      {cargando && !datos ? <Cargando /> : Object.keys(grupos).length === 0 ? (
        <Tarjeta><Vacio icono="gavel" titulo="No hay audiencias en esta vista" texto="Las audiencias se programan desde el expediente de cada caso." /></Tarjeta>
      ) : (
        <div className="space-y-6">
          {Object.entries(grupos).map(([dia, lista]) => {
            const d = diasPara(lista[0].fecha)
            return (
              <section key={dia}>
                <h2 className="text-sm font-bold uppercase tracking-wide text-gray-500 mb-2">
                  {dia} {d === 0 && <span className="text-sialeg">· hoy</span>}{d === 1 && <span className="text-sialeg">· mañana</span>}
                </h2>
                <div className="space-y-3">
                  {lista.map(a => (
                    <Elemento key={a.id} abrir={puedeAbrir ? () => navigate(`/casos/${a.caso}?tab=audiencias`) : null}>
                      <div className="w-20 shrink-0 text-center">
                        <p className="text-xl font-bold text-sialeg-oscuro">{fechaHora(a.fecha).split(', ')[1]}</p>
                      </div>
                      <div className="flex-1 min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                          <p className="font-semibold text-gray-800">{a.tipo}</p>
                          <Insignia estado={a.estado} />
                          {Number(a.anexos) > 0 && <span className="text-xs text-gray-500 flex items-center gap-1"><Icono nombre="clip" className="w-3.5 h-3.5" />{a.anexos}</span>}
                        </div>
                        <p className="text-sm text-gray-600">Caso <b>{a.caso}</b> · {a.solicitante} · {a.area}</p>
                        {a.lugar && <p className="text-sm text-gray-600">{a.lugar}</p>}
                        <p className="text-xs text-gray-500 mt-1">{[usuario.acceso !== 'PRA' && `Abogado(a) practicante: ${a.practicante}`, usuario.acceso !== 'ASE' && `Abogado(a) asesor(a): ${a.asesor}`].filter(Boolean).join(' · ')}</p>
                        {a.descripcion && <p className="text-sm text-gray-700 mt-2">{a.descripcion}</p>}
                        {a.resultado && <p className="text-sm bg-green-50 text-green-900 rounded-lg px-3 py-2 mt-2"><b>Resultado:</b> {a.resultado}</p>}
                      </div>
                    </Elemento>
                  ))}
                </div>
              </section>
            )
          })}
        </div>
      )}
    </div>
  )
}
