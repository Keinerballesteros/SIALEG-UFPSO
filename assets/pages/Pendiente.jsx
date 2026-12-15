import { Tarjeta, TituloPagina, Vacio } from '../components/ui'

export default function Pendiente({ titulo }) {
  return (
    <div className="w-full">
      <TituloPagina titulo={titulo} />
      <Tarjeta><Vacio icono="chart" titulo="Módulo en construcción" texto="Este módulo se habilitará próximamente." /></Tarjeta>
    </div>
  )
}
