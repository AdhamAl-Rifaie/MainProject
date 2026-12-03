import { useState } from 'react'
import { Download } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Field, Modal, Notice, ResourceBody } from '../components/ui'
import { useResource } from '../use-resource'

export const licenseStatuses = {
  pending: ['قيد المراجعة', 'warning'],
  approved: ['الترخيص معتمد', 'success'],
  rejected: ['يلزم إعادة الإرسال', 'danger'],
}

const extensions = { 'application/pdf': 'pdf', 'image/jpeg': 'jpg', 'image/png': 'png' }

export function PharmacyLicense({ endpoint, pharmacy, canSubmit, canReview, onApprove, allowLegacyApproval = false }) {
  const resource = useResource(endpoint, pharmacy)
  const [reject, setReject] = useState(null)
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [saved, setSaved] = useState('')

  async function run(action) {
    setError(null)
    setSaved('')
    setBusy(true)
    try {
      await action()
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setBusy(false)
    }
  }

  function send(event) {
    event.preventDefault()
    const form = event.currentTarget
    const body = new FormData(form)
    run(async () => {
      await api(endpoint, { pharmacy, method: 'POST', body })
      form.reset()
      setSaved('تم إرسال المستند للمراجعة.')
      resource.refresh()
    })
  }

  function download(license) {
    run(async () => {
      const file = await api(`${endpoint}/${license.id}/document`, { asBlob: true })
      const url = URL.createObjectURL(file)
      const link = document.createElement('a')
      link.href = url
      link.download = `pharmacy-license.${extensions[file.type] ?? 'bin'}`
      link.click()
      setTimeout(() => URL.revokeObjectURL(url), 1000)
    })
  }

  function rejectLicense(event) {
    event.preventDefault()
    const reason = new FormData(event.currentTarget).get('reason').trim()
    run(async () => {
      await api(`${endpoint}/${reject.id}/reject`, { method: 'POST', body: { reason } })
      setReject(null)
      setSaved('تم حفظ نتيجة المراجعة.')
      resource.refresh()
    })
  }

  return <section className="surface mb-4 space-y-3 p-5">
    <h2 className="font-extrabold">مستند ترخيص الصيدلية</h2>
    {error && !reject && <Notice message={error} />}
    {saved && <p role="status" className="text-sm text-success">{saved}</p>}
    <ResourceBody resource={resource}>{({ data: license }) => <>
      {license ? <div className="flex flex-wrap items-center gap-3">
        <Badge value={licenseStatuses[license.status]} />
        {license.reference && <span className="text-sm text-muted">مرجع الترخيص <bdi>{license.reference}</bdi></span>}
        {onApprove && <button type="button" className="button button-secondary" disabled={busy}
          onClick={() => download(license)}><Download size={17} /> تنزيل مستند الترخيص</button>}
      </div> : <p className="text-sm text-muted">لم يُرسل مستند للمراجعة بعد.</p>}
      {canReview && allowLegacyApproval && !license &&
        <button type="button" className="button button-primary" disabled={busy} onClick={() => onApprove()}>اعتماد صيدلية قائمة</button>}
      {license?.review_note && <p className="text-sm">{license.review_note}</p>}
      {canReview && license?.status === 'pending' && <div className="flex flex-wrap gap-2">
        <button type="button" className="button button-primary" disabled={busy} onClick={() => onApprove(license.id)}>اعتماد الصيدلية والترخيص</button>
        <button type="button" className="button button-secondary" disabled={busy} onClick={() => { setError(null); setReject(license) }}>طلب إعادة الإرسال</button>
      </div>}
      {canSubmit && <form className="space-y-3 border-t border-outline pt-3" onSubmit={send}>
        <Field label="مرجع الترخيص (اختياري)"><input name="reference" maxLength={120} defaultValue={license?.reference ?? ''} /></Field>
        <Field label="ملف الترخيص"><input name="document" type="file" accept="application/pdf,image/jpeg,image/png" required /></Field>
        <p className="text-sm text-muted">PDF أو JPEG أو PNG حتى ٢ ميغابايت.</p>
        <button className="button button-secondary" disabled={busy}>{license ? 'إرسال مستند بديل' : 'إرسال مستند الترخيص'}</button>
      </form>}
    </>}</ResourceBody>
    {reject && <Modal title="طلب إعادة إرسال مستند الترخيص" onClose={() => !busy && setReject(null)}>
      <form className="space-y-3" onSubmit={rejectLicense}>
        <Field label="ملاحظة للمالك"><textarea name="reason" required maxLength={1000} /></Field>
        {error && <Notice message={error} />}
        <button className="button button-primary" disabled={busy}>حفظ طلب إعادة الإرسال</button>
      </form>
    </Modal>}
  </section>
}
