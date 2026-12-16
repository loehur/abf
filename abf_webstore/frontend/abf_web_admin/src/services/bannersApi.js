const BASE='https://api.asiabarufoto.com/Admin/Banners'
async function call(path='',options={}){const r=await fetch(`${BASE}${path}`,{credentials:'include',headers:{Accept:'application/json',...(options.headers||{})},...options});const p=await r.json().catch(()=>null);if(!r.ok||!p?.status)throw new Error(p?.message||'Request gagal diproses.');return p}
export const getBanners=()=>call(); export const getBanner=(id)=>call(`/show/${id}`); export const saveBanner=(b)=>call(`/save${b.id?`/${b.id}`:''}`,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b)})
