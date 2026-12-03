class ApiError extends Error {
  constructor(status, payload) {
    super(payload?.message || 'تعذّر الاتصال بالخادم')
    this.status = status
    this.fields = payload?.errors
  }
}

function csrfToken() {
  return document.cookie
    .split('; ')
    .find(cookie => cookie.startsWith('XSRF-TOKEN='))
    ?.split('=').slice(1).join('=')
}

export async function request(path, { method = 'GET', body, pharmacy, signal, asBlob = false } = {}) {
  const multipart = body instanceof FormData
  const headers = { Accept: asBlob ? 'application/pdf, image/png, image/jpeg, application/json' : 'application/json' }
  if (pharmacy) headers['X-Pharmacy-ID'] = String(pharmacy)
  if (body !== undefined && !multipart) headers['Content-Type'] = 'application/json'
  const csrf = csrfToken()
  if (method !== 'GET' && csrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(csrf)
  const response = await fetch(path, {
    method, headers, signal, credentials: 'same-origin',
    ...(body === undefined ? {} : { body: multipart ? body : JSON.stringify(body) }),
  })
  if (response.status === 204) return null
  if (response.ok && asBlob) return response.blob()
  const payload = await response.json().catch(() => null)
  if (!response.ok || payload === null) {
    throw new ApiError(response.status, payload)
  }
  return payload
}

export const api = (path, options) => request('/api/v1' + path, options)

export async function loadPharmacyPages(path, options) {
  const firstPage = await api(path, options)
  const branches = [...firstPage.data]
  for (let page = 2; page <= firstPage.last_page; page++) {
    const result = await api(`${path}?page=${page}`, options)
    branches.push(...result.data)
  }
  return branches
}

export async function signIn(email, password) {
  await request('/sanctum/csrf-cookie')
  const { data } = await request('/dashboard/session', {
    method: 'POST', body: { email, password },
  })
  return data
}

export function endSession() {
  return request('/dashboard/session', { method: 'DELETE' })
}

export function errorMessage(error) {
  if (error?.status === 401) return 'انتهت الجلسة. سجّل الدخول مرة أخرى.'
  if (error?.status === 403) return 'ليست لديك صلاحية لهذا الإجراء في الصيدلية المحددة.'
  if (error?.status === 419) return 'انتهت صلاحية الصفحة. أعد تحميلها ثم حاول مرة أخرى.'
  if (error?.status === 429) return 'طلبات كثيرة. حاول مرة أخرى بعد قليل.'
  if (error?.status === 409) return 'تغيّرت حالة السجل. حدّث القائمة ثم حاول مرة أخرى.'
  if (error?.status === 422) return Object.values(error.fields || {}).flat()[0] || error.message
  if (error?.status === 404) return 'السجل غير متاح.'
  return 'تعذّر إتمام الطلب. حاول مرة أخرى.'
}
