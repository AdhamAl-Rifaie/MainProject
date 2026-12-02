import { useEffect, useState } from 'react'
import { ClipboardList } from 'lucide-react'
import { api, errorMessage } from '../api'
import { date, number } from '../model'
import { Empty, Loading, Modal, Notice, Paging, ReloadButton, ResourceBody } from '../components/ui'
import { useResource } from '../use-resource'

const endpoint = '/pharmacy/prescription-requests'

export function PrescriptionRequests({ pharmacy }) {
  const [page, setPage] = useState(1)
  const [selected, setSelected] = useState(null)
  const resource = useResource(`${endpoint}?page=${page}`, pharmacy)

  if (resource.error?.status === 404) return null
  return <section className="mt-7">
    <div className="section-heading">
      <h2 className="text-xl font-black">طلبات الروشتة</h2>
      <ReloadButton onClick={resource.refresh} />
    </div>
    <div className="surface">
      <ResourceBody resource={resource}>{response => <>
        {response.data.length ? <ul className="divide-y divide-outline">
          {response.data.map(item => <li key={item.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
            <div>
              <p className="font-bold">روشتة رقم {number(item.id)}</p>
              <p className="text-sm text-muted">{date(item.created_at)} · {item.reviewed_at ? 'تمت المراجعة' : 'بانتظار المراجعة'}</p>
            </div>
            <button className="button button-secondary" onClick={() => setSelected(item)}>فتح الروشتة</button>
          </li>)}
        </ul> : <Empty icon={ClipboardList} title="لا توجد طلبات روشتة" />}
        <Paging data={response} page={page} setPage={setPage} />
      </>}</ResourceBody>
    </div>
    {selected && <PrescriptionReview key={selected.id} item={selected} pharmacy={pharmacy}
      onClose={() => setSelected(null)}
      onReviewed={reviewed => { setSelected(reviewed); resource.refresh() }} />}
  </section>
}

function PrescriptionReview({ item, pharmacy, onClose, onReviewed }) {
  const [image, setImage] = useState(null)
  const [imageError, setImageError] = useState(false)
  const [review, setReview] = useState('')
  const [error, setError] = useState(null)
  const [saving, setSaving] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    let objectUrl
    api(`${endpoint}/${item.id}/image`, { pharmacy, signal: controller.signal, asBlob: true })
      .then(blob => {
        if (controller.signal.aborted) return
        objectUrl = URL.createObjectURL(blob)
        setImage(objectUrl)
      })
      .catch(() => { if (!controller.signal.aborted) setImageError(true) })
    return () => {
      controller.abort()
      if (objectUrl) URL.revokeObjectURL(objectUrl)
    }
  }, [item.id, pharmacy])

  async function submit(event) {
    event.preventDefault()
    if (saving || !review.trim()) return
    setSaving(true)
    setError(null)
    try {
      const { data } = await api(`${endpoint}/${item.id}/review`, {
        method: 'PATCH', pharmacy, body: { review: review.trim() },
      })
      onReviewed(data)
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setSaving(false)
    }
  }

  return <Modal title={`روشتة رقم ${number(item.id)}`} onClose={() => !saving && onClose()}>
    {imageError ? <Notice message="تعذّر فتح صورة الروشتة." />
      : image ? <img src={image} alt="صورة روشتة الطبيب" onError={() => setImageError(true)}
        className="mx-auto mb-4 max-h-[52vh] max-w-full rounded-xl object-contain" /> : <Loading />}
    {item.reviewed_at ? <p className="whitespace-pre-wrap break-words">{item.review}</p>
      : <form className="space-y-3" onSubmit={submit}>
        <label className="block font-bold">
          الأدوية المكتوبة وملاحظات الصيدلية
          <textarea className="mt-2 w-full rounded-xl border border-outline p-3"
            rows={4} maxLength={2000} value={review} onChange={event => setReview(event.target.value)} required />
        </label>
        {error && <Notice message={error} />}
        <button className="button button-primary" disabled={!image || imageError || saving || !review.trim()}>إرسال المراجعة للعميل</button>
      </form>}
  </Modal>
}
