const API_BASE = 'https://api.asiabarufoto.com/Admin/Auth'

async function parseResponse(response) {
  const payload = await response.json().catch(() => null)

  if (!response.ok || !payload?.status) {
    const error = new Error(payload?.message || 'Request gagal diproses.')
    error.status = response.status
    error.payload = payload
    throw error
  }

  return payload.data
}

function request(path, options = {}) {
  return fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      ...(options.body ? { 'Content-Type': 'application/json' } : {}),
      ...(options.headers || {}),
    },
    ...options,
  })
}

export async function loginAdmin(username, password) {
  const response = await request('/login', {
    method: 'POST',
    body: JSON.stringify({ username, password }),
  })
  return parseResponse(response)
}

export async function logoutAdmin() {
  const response = await request('/logout', {
    method: 'POST',
    body: JSON.stringify({}),
  })
  return parseResponse(response)
}

export async function fetchAdminMe() {
  const response = await request('/me', {
    method: 'GET',
  })
  return parseResponse(response)
}

export async function changeAdminPassword(currentPassword, newPassword, confirmPassword) {
  const response = await request('/change_password', {
    method: 'POST',
    body: JSON.stringify({
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: confirmPassword,
    }),
  })
  return parseResponse(response)
}
