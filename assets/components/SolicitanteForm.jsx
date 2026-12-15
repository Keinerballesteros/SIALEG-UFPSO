import { useState } from 'react'
import { api } from '../api/client'
import { useCatalogos } from '../hooks/useDatos'
import { Alerta, Boton, Casillas, Entrada, EntradaDinero, Selector, SelectorConOtro, SiNo } from './ui'

export const SOLICITANTE_VACIO = {
  tipoDocumento: 'CC', nrodi: '', nombre1: '', nombre2: '', apellido1: '', apellido2: '', fechaNacimiento: '', lugarNacimiento: '',
  nacionalidad: 'COL', municipio: '54498', celular: '', email: '', direccion: '', otroContactoDireccion: '', otroContactoTelefono: '',
  estadoCivil: '', sexo: '', identidadGenero: '', orientacionSexual: '', grupoEtnico: '', condicionSocial: '', grupoSisben: '', ingresos: '',
  ocupacion: '', ocupacionOtra: '', nivelAcademico: '', estudiosCual: '', nroTotalHijos: '', nroHijosMenores: '', cabezaHogar: '',
  victimaConflicto: '', registradoRuv: '', hechoVictimizante: '', victimaVbg: '', tipoViolencia: '', discapacidades: [], discapacidadMultiple: '',
  poblaciones: [], paisOtro: '', orientacionOtra: '',
}

function Seccion({ titulo, children }) {
  return (
    <fieldset className="border border-gray-200 rounded-xl p-4">
      <legend className="px-2 text-sm font-bold text-sialeg-oscuro uppercase tracking-wide">{titulo}</legend>
      {children}
    </fieldset>
  )
}

/**
 * Datos del solicitante. completo = perfil socioeconómico de la entrevista (sección I del formato).
 */
export default function SolicitanteForm({ valor, alCambiar, completo = false }) {
  const cat = useCatalogos()
  const [buscando, setBuscando] = useState(false)
  const [aviso, setAviso] = useState('')
  const s = valor
  const set = (k, v) => alCambiar({ ...s, [k]: v })

  async function buscar() {
    if (!s.nrodi?.trim()) return
    setBuscando(true)
    setAviso('')
    try {
      const d = await api(`/api/solicitantes/documento/${encodeURIComponent(s.nrodi.trim())}`)
      if (d) {
        const limpio = Object.fromEntries(Object.entries(d).map(([k, v]) => [k, v ?? '']))
        alCambiar({ ...SOLICITANTE_VACIO, ...limpio, discapacidades: d.discapacidades ?? [], poblaciones: d.poblaciones ?? [] })
        setAviso('encontrado')
      } else {
        setAviso('nuevo')
      }
    } catch (e) {
      setAviso(e.message)
    } finally {
      setBuscando(false)
    }
  }

  if (!cat) return null
  const municipios = cat.municipios.map(m => ({ id: m.id, nombre: `${m.nombre} (${m.departamentoNombre})` }))

  return (
    <div className="space-y-5">
      <Seccion titulo="Identificación">
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <Selector etiqueta="Tipo de documento" requerido valor={s.tipoDocumento} alCambiar={v => set('tipoDocumento', v)} opciones={cat.tiposDocumento} vacio={false} />
          <div className="lg:col-span-2 flex gap-2 items-end">
            <Entrada className="flex-1" etiqueta="Número de documento" requerido valor={s.nrodi} maxLength={15}
              alCambiar={v => set('nrodi', v.replace(/[^A-Za-z0-9-]/g, ''))} onBlur={() => !s.nombre1 && buscar()} />
            <Boton variante="secundario" icono="search" cargando={buscando} onClick={buscar}>Buscar</Boton>
          </div>
          <SelectorConOtro etiqueta="Nacionalidad" valor={s.nacionalidad} alCambiar={v => set('nacionalidad', v)} opciones={cat.paises}
            valorOtro={s.paisOtro} alCambiarOtro={v => set('paisOtro', v)} etiquetaOtro="¿Cuál país?" maxOtro={50} />
          {aviso === 'encontrado' && <Alerta tipo="exito" className="sm:col-span-2 lg:col-span-4">El solicitante ya está registrado: se cargaron sus datos. Puedes actualizarlos.</Alerta>}
          {aviso === 'nuevo' && <Alerta tipo="info" className="sm:col-span-2 lg:col-span-4">No hay registros con ese documento: se creará un nuevo solicitante.</Alerta>}
          <Entrada etiqueta="Primer nombre" requerido valor={s.nombre1} alCambiar={v => set('nombre1', v)} maxLength={50} />
          <Entrada etiqueta="Segundo nombre" valor={s.nombre2} alCambiar={v => set('nombre2', v)} maxLength={50} />
          <Entrada etiqueta="Primer apellido" requerido valor={s.apellido1} alCambiar={v => set('apellido1', v)} maxLength={50} />
          <Entrada etiqueta="Segundo apellido" valor={s.apellido2} alCambiar={v => set('apellido2', v)} maxLength={50} />
          <Entrada etiqueta="Fecha de nacimiento" requerido type="date" valor={s.fechaNacimiento} alCambiar={v => set('fechaNacimiento', v)} />
          <Entrada etiqueta="Lugar de nacimiento" valor={s.lugarNacimiento} alCambiar={v => set('lugarNacimiento', v)} maxLength={100} />
        </div>
      </Seccion>

      <Seccion titulo="Contacto">
        <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <Entrada etiqueta="Teléfono / celular" requerido inputMode="tel" valor={s.celular} alCambiar={v => set('celular', v)} maxLength={15} />
          <Entrada etiqueta="Correo electrónico" type="email" valor={s.email} alCambiar={v => set('email', v)} maxLength={320} />
          <Selector etiqueta="Municipio de residencia" requerido={completo} valor={s.municipio} alCambiar={v => set('municipio', v)} opciones={municipios} />
          <Entrada etiqueta="Dirección" requerido={completo} valor={s.direccion} alCambiar={v => set('direccion', v)} maxLength={200} />
          <Entrada className="lg:col-span-2" etiqueta="Otro contacto: dirección" valor={s.otroContactoDireccion} alCambiar={v => set('otroContactoDireccion', v)} maxLength={200} />
          <Entrada etiqueta="Otro contacto: teléfono" inputMode="tel" valor={s.otroContactoTelefono} alCambiar={v => set('otroContactoTelefono', v)} maxLength={15} />
        </div>
      </Seccion>

      {completo && (
        <>
          <Seccion titulo="Perfil socioeconómico">
            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <Selector etiqueta="Estado civil" valor={s.estadoCivil} alCambiar={v => set('estadoCivil', v)} opciones={cat.estadosCiviles} />
              <Entrada etiqueta="Número de hijos" type="number" min="0" max="99" valor={s.nroTotalHijos} alCambiar={v => set('nroTotalHijos', v.slice(0, 2))} />
              <Entrada etiqueta="Hijos menores de edad" type="number" min="0" max="99" valor={s.nroHijosMenores} alCambiar={v => set('nroHijosMenores', v.slice(0, 2))} />
              <Selector etiqueta="Estrato" requerido valor={s.condicionSocial} alCambiar={v => set('condicionSocial', v)} opciones={cat.estratos} />
              <SelectorConOtro etiqueta="Ocupación" requerido valor={s.ocupacion} alCambiar={v => set('ocupacion', v)} opciones={cat.ocupaciones}
                valorOtro={s.ocupacionOtra} alCambiarOtro={v => set('ocupacionOtra', v)} etiquetaOtro="¿Cuál ocupación?" />
              <Entrada etiqueta="Grupo SISBÉN" placeholder="Ej: A4" valor={s.grupoSisben} alCambiar={v => set('grupoSisben', v.toUpperCase())} maxLength={5} />
              <EntradaDinero etiqueta="Ingresos mensuales" valor={s.ingresos} alCambiar={v => set('ingresos', v)} />
              <Selector etiqueta="Estudios" requerido valor={s.nivelAcademico} alCambiar={v => set('nivelAcademico', v)} opciones={cat.nivelesAcademicos} />
              <Entrada etiqueta={s.nivelAcademico === 'OTR' ? '¿Cuáles estudios?' : '¿Cuál? (grado o programa)'} requerido={s.nivelAcademico === 'OTR'}
                valor={s.estudiosCual} alCambiar={v => set('estudiosCual', v)} maxLength={100} />
              <Selector etiqueta="Sexo" requerido valor={s.sexo} alCambiar={v => set('sexo', v)} opciones={cat.sexos} />
              <Selector etiqueta="Género" valor={s.identidadGenero} alCambiar={v => set('identidadGenero', v)} opciones={cat.identidadesGenero} />
              <SelectorConOtro etiqueta="Orientación sexual" valor={s.orientacionSexual} alCambiar={v => set('orientacionSexual', v)} opciones={cat.orientaciones}
                valorOtro={s.orientacionOtra} alCambiarOtro={v => set('orientacionOtra', v)} etiquetaOtro="¿Cuál?" maxOtro={50} />
              <Selector etiqueta="Grupo étnico" valor={s.grupoEtnico} alCambiar={v => set('grupoEtnico', v)} opciones={cat.gruposEtnicos} />
            </div>
          </Seccion>

          <Seccion titulo="Discapacidad y poblaciones">
            <div className="space-y-4">
              <Casillas etiqueta="¿Tiene alguna discapacidad? (marque las que apliquen)" opciones={cat.discapacidades} valores={s.discapacidades} alCambiar={v => set('discapacidades', v)} />
              {s.discapacidades.length > 1 && <Entrada etiqueta="Discapacidad múltiple: ¿cuál?" valor={s.discapacidadMultiple} alCambiar={v => set('discapacidadMultiple', v)} maxLength={100} />}
              <div className="grid sm:grid-cols-3 gap-4">
                <SiNo etiqueta="¿Es cabeza de hogar?" valor={s.cabezaHogar} alCambiar={v => set('cabezaHogar', v)} />
              </div>
              <Casillas etiqueta="¿Pertenece a alguna de las siguientes poblaciones?" opciones={cat.poblaciones} valores={s.poblaciones} alCambiar={v => set('poblaciones', v)} />
            </div>
          </Seccion>

          <Seccion titulo="Víctimas">
            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <SiNo etiqueta="¿Víctima de violencia por conflicto armado?" requerido valor={s.victimaConflicto} alCambiar={v => set('victimaConflicto', v)} />
              <SiNo etiqueta="¿Registrado(a) en el RUV?" valor={s.registradoRuv} alCambiar={v => set('registradoRuv', v)} />
              <Entrada className="lg:col-span-2" etiqueta="Hecho victimizante" valor={s.hechoVictimizante} alCambiar={v => set('hechoVictimizante', v)} maxLength={200} />
              <SiNo etiqueta="¿Víctima de violencia de género?" requerido valor={s.victimaVbg} alCambiar={v => set('victimaVbg', v)} />
              <Entrada className="lg:col-span-3" etiqueta="Tipo de violencia" valor={s.tipoViolencia} alCambiar={v => set('tipoViolencia', v)} maxLength={100} />
            </div>
          </Seccion>
        </>
      )}
    </div>
  )
}

