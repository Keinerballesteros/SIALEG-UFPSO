import { useState } from 'react'
import { useBorrador } from '../hooks/useBorrador'
import FirmaPad from './FirmaPad'
import { Alerta, AreaTexto, Boton, SiNo } from './ui'

/**
 * Revisión con visto bueno, observaciones y firma (asesor o dirección).
 *  - alEnviar({ vobo, observaciones|concepto, firma }) debe devolver una promesa
 *  - conceptoObligatorio: el texto es obligatorio también al aprobar (concepto del asesor en actuaciones)
 *  - sinFirma: la revisión no lleva firma
 *  - extra(vobo): contenido adicional (por ejemplo, asignar el caso al aprobar)
 */
export default function PanelRevision({ titulo, etiquetaTexto = 'Observaciones', campo = 'observaciones', conceptoObligatorio = false, alEnviar, extra, textoAprobar = 'Aprobar y firmar', borrador, sinFirma = false }) {
  const [vobo, setVobo, bVobo] = useBorrador(borrador && `${borrador}:vobo`, 'SI')
  const [texto, setTexto, bTexto] = useBorrador(borrador && `${borrador}:texto`, '')
  const [firma, setFirma] = useState(null)
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')

  async function enviar() {
    setError('')
    if (vobo === 'SI' && !sinFirma && !firma) return setError('Debes firmar para aprobar.')
    if ((vobo === 'NO' || conceptoObligatorio) && !texto.trim()) return setError(`Escribe ${etiquetaTexto.toLowerCase()}.`)
    setEnviando(true)
    try {
      await alEnviar({ vobo, [campo]: texto, firma: vobo === 'SI' && !sinFirma ? firma : null })
      bVobo.limpiar()
      bTexto.limpiar()
    } catch (e) {
      setError(e.message)
    } finally {
      setEnviando(false)
    }
  }

  return (
    <div className="border-2 border-sialeg/30 bg-red-50/30 rounded-xl p-4 space-y-4">
      {titulo && <h3 className="font-bold text-sialeg-oscuro">{titulo}</h3>}
      {error && <Alerta tipo="error">{error}</Alerta>}
      <SiNo etiqueta="Visto bueno" valor={vobo} alCambiar={setVobo} className="max-w-xs" />
      {vobo === 'NO' && <p className="text-xs text-orange-700">Se devolverá al abogado practicante con tus observaciones para que corrija.</p>}
      <AreaTexto etiqueta={etiquetaTexto} requerido={vobo === 'NO' || conceptoObligatorio} max={1500} filas={3} valor={texto} alCambiar={setTexto} />
      {extra?.(vobo)}
      {vobo === 'SI' && !sinFirma && <FirmaPad etiqueta="Tu firma" valor={firma} alCambiar={setFirma} permitirGuardada alto={150} />}
      <div className="flex justify-end">
        <Boton variante={vobo === 'SI' ? 'exito' : 'primario'} icono={vobo === 'SI' ? 'check' : 'back'} cargando={enviando} onClick={enviar}>
          {vobo === 'SI' ? textoAprobar : 'Devolver con observaciones'}
        </Boton>
      </div>
    </div>
  )
}
