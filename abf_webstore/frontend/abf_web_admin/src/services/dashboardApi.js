const API_URL = 'https://api.asiabarufoto.com/Admin/Dashboard'
export async function fetchDashboard() { const r = await fetch(API_URL, { credentials: 'include', headers: { Accept: 'application/json' } }); const p = await r.json().catch(() => null); if (!r.ok || !p?.status) throw new Error(p?.message || 'Gagal memuat dashboard.'); return p.data }
