/**
 * Cliente de la API de SIALEG.
 *  - body: objeto que se envía como JSON
 *  - form: FormData (para subir archivos)
 */
export async function api(url, { method = 'GET', body, form } = {}) {
  const opciones = { method, credentials: 'same-origin', headers: { Accept: 'application/json' } }
  if (form) {
    opciones.body = form
  } else if (body !== undefined) {
    opciones.headers['Content-Type'] = 'application/json'
    opciones.body = JSON.stringify(body)
  }

  const res = await fetch(url, opciones)
  const data = res.status === 204 ? null : await res.json().catch(() => null)
  if (!res.ok) {
    if (res.status === 401 && !url.startsWith('/api/auth/')) {
      window.dispatchEvent(new Event('sialeg:sesion-expirada'))
    }
    const mensaje = data?.mensaje
      ?? (res.status === 413 ? 'Los archivos superan el tamaño permitido.' : 'Error en la solicitud')
    throw Object.assign(new Error(mensaje), { status: res.status, data })
  }
  return data
}

/** FormData con los datos en JSON (campo "datos") y los archivos en "archivos[]" */
export function formulario(datos, archivos = []) {
  const f = new FormData()
  f.append('datos', JSON.stringify(datos))
  archivos.forEach(a => f.append('archivos[]', a))
  return f
}

/** Descarga o abre un documento generado por la API mostrando el error si falla */
export async function abrirDocumento(url, nombre) {
  const res = await fetch(url, { credentials: 'same-origin' })
  if (!res.ok) {
    const data = await res.json().catch(() => null)
    throw new Error(data?.mensaje ?? 'No se pudo generar el documento.')
  }
  const blob = await res.blob()
  const enlace = URL.createObjectURL(blob)
  if (blob.type === 'application/pdf' || blob.type.startsWith('image/') || blob.type.startsWith('video/') || blob.type.startsWith('audio/')) {
    window.open(enlace, '_blank', 'noopener')
  } else {
    const a = document.createElement('a')
    a.href = enlace
    a.download = nombre ?? 'documento'
    document.body.appendChild(a)
    a.click()
    a.remove()
  }
  setTimeout(() => URL.revokeObjectURL(enlace), 60_000)
}
