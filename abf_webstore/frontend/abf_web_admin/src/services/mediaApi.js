const API_BASE = 'https://api.asiabarufoto.com/Admin/MediaManager'

async function parseResponse(response) {
  const payload = await response.json().catch(() => null)

  if (!response.ok || !payload?.status) {
    const message = payload?.message || 'Request gagal diproses.'
    const detail = payload?.data?.detail || payload?.error
    const where = payload?.file ? ` (${payload.file}:${payload.line})` : ''
    throw new Error(detail ? `${message}: ${detail}${where}` : message)
  }

  return payload.data
}

function request(path, options = {}) {
  return fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    ...options,
    headers: {
      Accept: 'application/json',
      ...(options.headers || {}),
    },
  })
}

export async function browseMedia(folderId = 0) {
  const response = await request(`/browse?folder_id=${folderId}`, {
    method: 'GET',
  })
  return parseResponse(response)
}

export async function createFolder(name, parent = 0) {
  const response = await request('/create_folder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ name, parent }),
  })
  return parseResponse(response)
}

export async function renameFolder(id, name) {
  const response = await request('/rename_folder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, name }),
  })
  return parseResponse(response)
}

export async function deleteFolder(id) {
  const response = await request('/delete_folder', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id }),
  })
  return parseResponse(response)
}

export async function uploadMedia(files, folderId = 0) {
  const form = new FormData()
  form.append('folder_id', String(folderId))
  const list = Array.from(files || [])
  if (list.length === 1) {
    form.append('file', list[0])
  } else {
    list.forEach((file) => form.append('files[]', file))
  }

  const response = await request('/upload', {
    method: 'POST',
    body: form,
  })
  return parseResponse(response)
}

/**
 * Unggah satu file dengan progress (0..1). Memakai XHR agar progres byte terbaca.
 */
export function uploadMediaWithProgress(file, folderId = 0, onProgress) {
  return new Promise((resolve, reject) => {
    const form = new FormData()
    form.append('folder_id', String(folderId))
    form.append('file', file)

    const xhr = new XMLHttpRequest()
    xhr.open('POST', `${API_BASE}/upload`)
    xhr.withCredentials = true
    xhr.setRequestHeader('Accept', 'application/json')

    if (xhr.upload && typeof onProgress === 'function') {
      xhr.upload.onprogress = (e) => {
        if (e.lengthComputable) onProgress(e.loaded / e.total)
      }
    }

    xhr.onload = () => {
      let payload = null
      try { payload = JSON.parse(xhr.responseText) } catch (e) { payload = null }
      if (xhr.status >= 200 && xhr.status < 300 && payload?.status) {
        resolve(payload.data)
      } else {
        reject(new Error(payload?.message || `Upload gagal (${xhr.status})`))
      }
    }
    xhr.onerror = () => reject(new Error('Upload gagal — koneksi terputus'))
    xhr.send(form)
  })
}

export async function renameFile(id, name) {
  const response = await request('/rename_file', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, name }),
  })
  return parseResponse(response)
}

export async function deleteFile(id) {
  const response = await request('/delete_file', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id }),
  })
  return parseResponse(response)
}
