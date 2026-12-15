import { useMemo, useState } from 'react'
import { api, abrirDocumento, formulario } from '../../api/client'
import { useAuth } from '../../auth/AuthContext'
import { useAvisos } from '../../components/Avisos'
import { useConfirmar } from '../../components/Confirmar'
import SubirArchivos from '../../components/SubirArchivos'
import { Alerta, AreaTexto, Boton, Buscador, Cargando, Entrada, Icono, Insignia, Modal, Pestanas, Tabla, Tarjeta, TituloPagina, Vacio } from '../../components/ui'
import { useBorrador } from '../../hooks/useBorrador'
import { useDatos } from '../../hooks/useDatos'
import { fechaHora } from '../../utils/formato'

/**
 * Coordinador(a) de convenio: estudiantes que realizan la práctica fuera del consultorio.
 * La directora entra con «solo ver»: consulta lo que registra el coordinador, sin formularios ni eliminar.
 */
export default function ConvenioPage() {
  const { puede } = useAuth()
  const registra = puede('CONVENIO', 'agregar')
  const { datos, cargando, error, recargar } = useDatos('/api/convenio/estudiantes')
  const [q, setQ] = useState('')
  const [abierto, setAbierto] = useState(null)
  const filas = useMemo(() => (datos ?? []).filter(e => `${e.nombre} ${e.codigo} ${e.lugar ?? ''}`.toLowerCase().includes(q.toLowerCase())), [datos, q])
  const estudiante = datos?.find(e => e.id === abierto)

  return (
    <div className="w-full">
      <TituloPagina titulo="Practicantes en convenio" subtitulo={registra
        ? 'Abogados practicantes que realizan la práctica de consultorio en otro lugar. Registra observaciones, radica actas y envía alertas.'
        : 'Abogados practicantes que realizan la práctica de consultorio en otro lugar. Consulta las observaciones, actas y alertas del coordinador(a) de convenio.'} />
      {error && <Alerta tipo="error">{error}</Alerta>}
      <Tarjeta sinPadding>
        <div className="p-4 border-b border-gray-100"><Buscador valor={q} alCambiar={setQ} placeholder="Buscar por nombre, código o lugar de práctica" /></div>
        {cargando && !datos ? <Cargando /> : (
          <Tabla
            clave="id"
            filas={filas}
            alClic={e => setAbierto(e.id)}
            vacio={<Vacio icono="users" titulo="No hay abogados practicantes con práctica externa" texto="Se marcan al registrar o editar un abogado practicante en el módulo Personal." />}
            columnas={[
              { titulo: 'Código', render: e => <span className="font-mono font-semibold">{e.codigo}</span> },
              { titulo: 'Nombre', render: e => <span><span className="font-semibold text-gray-800">{e.nombre}</span><br /><span className="text-xs text-gray-500">{e.email}{e.celular ? ` · ${e.celular}` : ''}</span></span> },
              { titulo: 'Lugar de práctica', campo: 'lugar' },
              { titulo: 'Semestre', campo: 'semestre', className: 'text-center' },
              { titulo: 'Observaciones', campo: 'observaciones', className: 'text-center' },
              { titulo: 'Actas', campo: 'actas', className: 'text-center' },
              { titulo: 'Alertas', campo: 'alertas', className: 'text-center' },
              { titulo: 'Estado', render: e => <Insignia estado={e.activo ? 'APROBADO' : 'CANCELADA'} texto={e.activo ? 'Activo' : 'Inactivo'} /> },
            ]}
          />
        )}
      </Tarjeta>
      {estudiante && <EstudianteModal key={estudiante.id} e={estudiante} alCerrar={() => setAbierto(null)} alCambiar={recargar} />}
    </div>
  )
}

const TIPOS = {
  OBSERVACION: { titulo: 'Observaciones', boton: 'Guardar observación', asunto: 'Asunto', detalle: 'Observación', vacio: 'Sin observaciones' },
  ACTA: { titulo: 'Actas', boton: 'Radicar acta', asunto: 'Nombre o asunto del acta', detalle: 'Descripción (opcional)', vacio: 'Sin actas radicadas' },
  ALERTA: { titulo: 'Alertas', boton: 'Enviar alerta', asunto: 'Razón o asunto', detalle: 'Detalles', vacio: 'Sin alertas enviadas' },
}

function EstudianteModal({ e, alCerrar, alCambiar }) {
  const { puede } = useAuth()
  const registra = puede('CONVENIO', 'agregar')
  const elimina = puede('CONVENIO', 'eliminar')
  const avisos = useAvisos()
  const confirmar = useConfirmar()
  const { datos, recargar } = useDatos(`/api/convenio/estudiantes/${e.id}`)
  const [tipo, setTipo] = useState('OBSERVACION')
  const t = TIPOS[tipo]
  const lista = (datos ?? []).filter(r => r.tipo === tipo)

  async function eliminar(r) {
    if (!await confirmar({ titulo: '¿Eliminar esta observación?', detalle: r.asunto, mensaje: 'Se eliminarán también sus archivos y el abogado practicante dejará de verla.' })) return
    try {
      const x = await api(`/api/convenio/registros/${r.id}`, { method: 'DELETE' })
      avisos.exito(x.mensaje); recargar(); alCambiar()
    } catch (err) { avisos.error(err) }
  }

  return (
    <Modal abierto ancho="max-w-4xl" titulo={`${e.nombre} · ${e.codigo}`} alCerrar={alCerrar}>
      <p className="text-sm text-gray-600 mb-4"><b>Lugar de práctica:</b> {e.lugar}</p>
      <Pestanas activa={tipo} alCambiar={setTipo} pestanas={Object.entries(TIPOS).map(([id, x]) => ({ id, titulo: x.titulo }))} />
      {registra && <Formulario key={tipo} tipo={tipo} prac={e.id} alGuardar={() => { recargar(); alCambiar() }} />}
      <div className={registra ? 'mt-6' : 'mt-4'}>
        {!datos ? <Cargando /> : lista.length === 0 ? <Vacio icono="clipboard" titulo={t.vacio} /> : <ListaRegistros registros={lista} alEliminar={elimina && tipo === 'OBSERVACION' ? eliminar : undefined} />}
      </div>
    </Modal>
  )
}

function Formulario({ tipo, prac, alGuardar }) {
  const avisos = useAvisos()
  const t = TIPOS[tipo]
  const [f, setF, borrador] = useBorrador(`convenio:${prac}:${tipo}`, { asunto: '', detalle: '' })
  const [archivos, setArchivos, bArchivos] = useBorrador(`convenio:${prac}:${tipo}:archivos`, [])
  const [enviando, setEnviando] = useState(false)
  const [error, setError] = useState('')

  async function enviar() {
    setEnviando(true); setError('')
    try {
      const r = await api(`/api/convenio/estudiantes/${prac}/registros`, { method: 'POST', form: formulario({ tipo, ...f }, archivos) })
      avisos.exito(r.mensaje)
      borrador.limpiar(); bArchivos.limpiar()
      alGuardar()
    } catch (e) { setError(e.message) } finally { setEnviando(false) }
  }

  return (
    <div className="space-y-4 border border-gray-200 rounded-xl p-4">
      {error && <Alerta tipo="error">{error}</Alerta>}
      {tipo === 'ALERTA' && <Alerta tipo="info">La alerta llega al correo del abogado practicante y a las notificaciones de SIALEG.</Alerta>}
      <Entrada etiqueta={t.asunto} requerido maxLength={200} valor={f.asunto} alCambiar={v => setF({ ...f, asunto: v })} />
      <AreaTexto etiqueta={t.detalle} requerido={tipo !== 'ACTA'} max={tipo === 'ALERTA' ? 900 : 3000} filas={tipo === 'ACTA' ? 2 : 4} valor={f.detalle} alCambiar={v => setF({ ...f, detalle: v })} />
      {tipo !== 'ALERTA' && <SubirArchivos etiqueta={tipo === 'ACTA' ? 'Archivo del acta' : 'Documentos o imágenes (opcional)'} archivos={archivos} alCambiar={setArchivos} multiple={tipo !== 'ACTA'} />}
      <Boton icono={tipo === 'ALERTA' ? 'bell' : tipo === 'ACTA' ? 'upload' : 'plus'} cargando={enviando} onClick={enviar}>{t.boton}</Boton>
    </div>
  )
}

export function ListaRegistros({ registros, alEliminar }) {
  const avisos = useAvisos()
  return (
    <ul className="space-y-3">
      {registros.map(r => (
        <li key={r.id} className="border border-gray-100 rounded-xl p-4 bg-white">
          <div className="flex flex-wrap items-start justify-between gap-2">
            <div className="min-w-0">
              <p className="font-semibold text-gray-800 flex items-center gap-2">
                <Icono nombre={r.tipo === 'ALERTA' ? 'bell' : r.tipo === 'ACTA' ? 'doc' : 'chat'} className="w-4 h-4 text-sialeg" />{r.asunto}
              </p>
              <p className="text-xs text-gray-500">{r.radicado ? `${r.radicado} · ` : ''}{fechaHora(r.fecha)} · {r.autor}</p>
            </div>
            {alEliminar && <Boton variante="fantasma" tamano="sm" icono="trash" aria-label="Eliminar" onClick={() => alEliminar(r)} />}
          </div>
          {r.detalle && <p className="text-sm text-gray-700 whitespace-pre-line mt-2">{r.detalle}</p>}
          {r.archivos.length > 0 && (
            <div className="flex flex-wrap gap-2 mt-3">
              {r.archivos.map(a => (
                <button key={a.id} type="button" onClick={() => abrirDocumento(`/api/convenio/archivos/${a.id}`, a.nombre).catch(avisos.error)}
                  className="inline-flex items-center gap-1.5 text-xs bg-gray-50 hover:bg-gray-100 rounded-lg px-2.5 py-1 cursor-pointer">
                  <Icono nombre="clip" className="w-3.5 h-3.5 text-gray-400" /> {a.nombre}
                </button>
              ))}
            </div>
          )}
        </li>
      ))}
    </ul>
  )
}

/** Vista del estudiante con práctica externa: observaciones y alertas del coordinador de convenio */
export function PracticaExternaPage() {
  const { datos, cargando, error } = useDatos('/api/convenio/mis-observaciones')
  return (
    <div className="w-full">
      <TituloPagina titulo="Práctica externa" subtitulo={datos?.lugar ? `Lugar de práctica: ${datos.lugar}` : 'Observaciones del coordinador(a) de convenio.'} />
      {error && <Alerta tipo="error">{error}</Alerta>}
      {cargando && !datos ? <Cargando /> : datos && (datos.registros.length === 0
        ? <Tarjeta><Vacio icono="chat" titulo="Sin observaciones" texto="Aquí verás las observaciones y alertas de tu coordinador(a) de convenio." /></Tarjeta>
        : <ListaRegistros registros={datos.registros} />)}
    </div>
  )
}
