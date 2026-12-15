import { useCatalogos } from '../hooks/useDatos'
import { Boton, Entrada, Icono, Selector } from './ui'

const PERSONA = { tipo: 'PERSONA', tipoDocumento: 'CC', nrodi: '', nombre1: '', nombre2: '', apellido1: '', apellido2: '', celular: '', email: '', direccion: '' }
const ENTIDAD = { tipo: 'ENTIDAD', tipoDocumento: 'NIT', nrodi: '', nombre: '', celular: '', email: '', direccion: '', representantes: [] }
const REPRESENTANTE = { tipo: 'LEG', nombre1: '', nombre2: '', apellido1: '', apellido2: '', celular: '', email: '' }

/**
 * Contrapartes del caso: una persona específica o una entidad (con sus representantes). Puede no haber contraparte.
 */
export default function ContrapartesForm({ valor = [], alCambiar }) {
  const cat = useCatalogos()
  if (!cat) return null
  const set = (i, k, v) => alCambiar(valor.map((c, j) => (j === i ? { ...c, [k]: v } : c)))
  const quitar = i => alCambiar(valor.filter((_, j) => j !== i))

  return (
    <div className="space-y-4">
      {valor.length === 0 && (
        <p className="text-sm text-gray-500 bg-gray-50 rounded-lg px-4 py-3">Sin contraparte (N/A). Agrega una persona o una entidad si el caso es contra alguien.</p>
      )}
      {valor.map((c, i) => (
        <div key={i} className="border border-gray-200 rounded-xl p-4">
          <div className="flex items-center justify-between mb-3">
            <p className="font-semibold text-gray-800 flex items-center gap-2">
              <Icono nombre={c.tipo === 'PERSONA' ? 'user' : 'folder'} className="w-4 h-4 text-sialeg" />
              Contraparte {i + 1}: {c.tipo === 'PERSONA' ? 'persona' : 'entidad'}
            </p>
            <Boton variante="peligro" tamano="sm" icono="trash" onClick={() => quitar(i)}>Quitar</Boton>
          </div>
          {c.tipo === 'PERSONA' ? (
            <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <Selector etiqueta="Tipo de documento" valor={c.tipoDocumento} alCambiar={v => set(i, 'tipoDocumento', v)} opciones={cat.tiposDocumento} />
              <Entrada etiqueta="Número de documento" valor={c.nrodi} alCambiar={v => set(i, 'nrodi', v.replace(/[^A-Za-z0-9-]/g, ''))} maxLength={15} ayuda="Si no se conoce, déjalo vacío" />
              <Entrada etiqueta="Primer nombre" requerido valor={c.nombre1} alCambiar={v => set(i, 'nombre1', v)} maxLength={50} />
              <Entrada etiqueta="Segundo nombre" valor={c.nombre2} alCambiar={v => set(i, 'nombre2', v)} maxLength={50} />
              <Entrada etiqueta="Primer apellido" requerido valor={c.apellido1} alCambiar={v => set(i, 'apellido1', v)} maxLength={50} />
              <Entrada etiqueta="Segundo apellido" valor={c.apellido2} alCambiar={v => set(i, 'apellido2', v)} maxLength={50} />
              <Entrada etiqueta="Teléfono" valor={c.celular} alCambiar={v => set(i, 'celular', v)} maxLength={15} />
              <Entrada etiqueta="Correo" type="email" valor={c.email} alCambiar={v => set(i, 'email', v)} />
              <Entrada className="sm:col-span-2 lg:col-span-4" etiqueta="Dirección de notificación" valor={c.direccion} alCambiar={v => set(i, 'direccion', v)} maxLength={200} />
            </div>
          ) : (
            <div className="space-y-3">
              <div className="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <Entrada className="sm:col-span-2" etiqueta="Nombre de la entidad" requerido valor={c.nombre} alCambiar={v => set(i, 'nombre', v)} maxLength={500} />
                <Selector etiqueta="Tipo de documento" valor={c.tipoDocumento} alCambiar={v => set(i, 'tipoDocumento', v)} opciones={cat.tiposDocumento} />
                <Entrada etiqueta="NIT / número" valor={c.nrodi} alCambiar={v => set(i, 'nrodi', v.replace(/[^A-Za-z0-9-]/g, ''))} maxLength={15} />
                <Entrada etiqueta="Teléfono" valor={c.celular} alCambiar={v => set(i, 'celular', v)} maxLength={15} />
                <Entrada etiqueta="Correo de notificaciones" type="email" valor={c.email} alCambiar={v => set(i, 'email', v)} />
                <Entrada className="sm:col-span-2" etiqueta="Dirección" valor={c.direccion} alCambiar={v => set(i, 'direccion', v)} maxLength={200} />
              </div>
              <div className="bg-gray-50 rounded-lg p-3">
                <div className="flex items-center justify-between mb-2">
                  <p className="text-sm font-semibold text-gray-700">Representantes</p>
                  <Boton variante="secundario" tamano="sm" icono="plus" onClick={() => set(i, 'representantes', [...(c.representantes ?? []), { ...REPRESENTANTE }])}>Representante</Boton>
                </div>
                {(c.representantes ?? []).map((r, k) => {
                  const setR = (campo, v) => set(i, 'representantes', c.representantes.map((x, j) => (j === k ? { ...x, [campo]: v } : x)))
                  return (
                    <div key={k} className="grid sm:grid-cols-2 lg:grid-cols-6 gap-2 items-end mb-2">
                      <Selector etiqueta="Tipo" valor={r.tipo} alCambiar={v => setR('tipo', v)} opciones={cat.tiposRepresentante} vacio={false} />
                      <Entrada etiqueta="Nombre" requerido valor={r.nombre1} alCambiar={v => setR('nombre1', v)} maxLength={50} />
                      <Entrada etiqueta="Apellido" requerido valor={r.apellido1} alCambiar={v => setR('apellido1', v)} maxLength={50} />
                      <Entrada etiqueta="Teléfono" valor={r.celular} alCambiar={v => setR('celular', v)} maxLength={15} />
                      <Entrada etiqueta="Correo" valor={r.email} alCambiar={v => setR('email', v)} />
                      <Boton variante="peligro" tamano="sm" icono="trash" onClick={() => set(i, 'representantes', c.representantes.filter((_, j) => j !== k))} aria-label="Quitar representante" />
                    </div>
                  )
                })}
                {!(c.representantes ?? []).length && <p className="text-xs text-gray-500">Sin representantes registrados.</p>}
              </div>
            </div>
          )}
        </div>
      ))}
      <div className="flex flex-wrap gap-2">
        <Boton variante="secundario" icono="plus" onClick={() => alCambiar([...valor, { ...PERSONA }])}>Agregar persona</Boton>
        <Boton variante="secundario" icono="plus" onClick={() => alCambiar([...valor, { ...ENTIDAD }])}>Agregar entidad</Boton>
      </div>
    </div>
  )
}

/** Convierte los valores null que llegan de la API en cadenas vacías para los inputs */
export function limpiarContrapartes(lista = []) {
  return lista.map(c => {
    const x = Object.fromEntries(Object.entries(c).map(([k, v]) => [k, v ?? '']))
    if (c.representantes) x.representantes = c.representantes.map(r => Object.fromEntries(Object.entries(r).map(([k, v]) => [k, v ?? ''])))
    return x
  })
}
