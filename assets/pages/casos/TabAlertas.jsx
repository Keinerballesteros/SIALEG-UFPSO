import { useConfirmar } from '../../components/Confirmar'
import { Alerta, AreaTexto, Boton, Entrada, Insignia, Selector, Tarjeta, Vacio } from '../../components/ui'
import { useBorrador } from '../../hooks/useBorrador'
import { diasPara, fecha, fechaHora } from '../../utils/formato'
import { segunRol, useEnvio } from './Pestanas'

const TIPOS = [
  { id: 'ACTUACION', nombre: 'Una nueva actuación' },
  { id: 'PROCESO', nombre: 'Un proceso judicial' },
  { id: 'CUALQUIERA', nombre: 'Una actuación o un proceso' },
]
const MAX = 365, SUSPENSION = 30

/** El asesor exige al practicante una actuación o un proceso dentro de un plazo */
export default function TabAlertas({ d, rad, recargar }) {
  const [f, setF, borrador] = useBorrador(`caso:${rad}:alerta`, { tipo: 'ACTUACION', dias: '', mensaje: '' })
  const { enviar, enviando, error } = useEnvio(recargar)
  const confirmar = useConfirmar()
  const dias = Number(f.dias)
  const limite = new Date(); limite.setDate(limite.getDate() + (dias || 0))

  const cancelar = async a => {
    if (await confirmar({ titulo: '¿Cancelar esta alerta?', detalle: a.mensaje.slice(0, 140), mensaje: 'Se le avisará al abogado practicante que ya no debe cumplirla.', aceptar: 'Sí, cancelar alerta', icono: 'x' })) {
      enviar(`/api/alertas/${a.id}/cancelar`, { method: 'POST' })
    }
  }

  return (
    <div className="space-y-6">
      <Tarjeta titulo="Alertas del abogado asesor">
        {d.alertas.length === 0 ? <Vacio icono="bell" titulo="Sin alertas" texto={segunRol(d, {
          ASESOR: d.acciones.alertar ? 'Si necesitas que el abogado practicante avance, pídele abajo una actuación o un proceso con un plazo. La alerta se cumple sola cuando lo registre y, si vence, les avisamos a los dos.' : 'No le pediste actuaciones con plazo al abogado practicante.',
          PRACTICANTE: 'Tu abogado(a) asesor(a) no te ha pedido nada con plazo. Si lo hace, te llegará un aviso y lo verás aquí; se cumple solo cuando registres lo pedido.',
          otro: 'El abogado asesor no le ha fijado plazos al abogado practicante en este caso.',
        })} /> : (
          <ul className="space-y-3">
            {d.alertas.map(a => {
              const faltan = diasPara(a.fechaLimite)
              const vencida = a.estado === 'ACTIVA' && faltan < 0
              return (
                <li key={a.id} className="border border-gray-100 rounded-xl p-4">
                  <div className="flex flex-wrap items-start justify-between gap-2">
                    <div>
                      <p className="font-semibold text-gray-800">{TIPOS.find(t => t.id === a.tipo)?.nombre}</p>
                      <p className="text-xs text-gray-500">{a.asesor} · {fechaHora(a.fecha)} · plazo de {a.dias} días: <b>{fecha(a.fechaLimite)}</b>{a.estado === 'ACTIVA' && !vencida ? ` (faltan ${faltan})` : ''}{a.dias > SUSPENSION ? ' · suspende el caso' : ''}</p>
                    </div>
                    <Insignia estado={vencida ? 'VENCIDA' : a.estado} />
                  </div>
                  <p className="text-sm text-gray-700 whitespace-pre-line mt-2">{a.mensaje}</p>
                  {a.fechaFin && <p className="text-xs text-gray-500 mt-1">{a.estado === 'CUMPLIDA' ? 'Cumplida' : 'Cancelada'} el {fechaHora(a.fechaFin)}</p>}
                  {d.acciones.alertar && a.estado === 'ACTIVA' && <Boton className="mt-3" variante="fantasma" tamano="sm" icono="x" onClick={() => cancelar(a)}>Cancelar alerta</Boton>}
                </li>
              )
            })}
          </ul>
        )}
      </Tarjeta>

      {d.acciones.alertar && (
        <Tarjeta titulo="Nueva alerta para el abogado practicante">
          <div className="space-y-4">
            {error && <Alerta tipo="error">{error}</Alerta>}
            <div className="grid sm:grid-cols-2 gap-4">
              <Selector etiqueta="¿Qué debe presentar?" requerido valor={f.tipo} alCambiar={v => setF({ ...f, tipo: v })} opciones={TIPOS} vacio={false} />
              <Entrada etiqueta="Plazo en días" requerido type="number" min={1} max={MAX} valor={f.dias} alCambiar={v => setF({ ...f, dias: v })}
                ayuda={dias >= 1 && dias <= MAX ? `Vence el ${fecha(limite)}.` : 'Escribe los días que le das al abogado practicante.'} />
            </div>
            {dias > SUSPENSION && dias <= MAX && <Alerta tipo="aviso">Con un plazo mayor a {SUSPENSION} días el caso pasa a <b>suspendido</b> hasta que el abogado practicante registre lo solicitado.</Alerta>}
            <AreaTexto etiqueta="Mensaje para el abogado practicante" requerido max={1500} filas={4} valor={f.mensaje} alCambiar={v => setF({ ...f, mensaje: v })} />
            <Boton icono="bell" cargando={enviando} onClick={() => enviar(`/api/casos/${rad}/alertas`, { method: 'POST', body: f }, () => borrador.limpiar())}>Enviar alerta</Boton>
          </div>
        </Tarjeta>
      )}
    </div>
  )
}
