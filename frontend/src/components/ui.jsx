import { useEffect, useRef } from 'react'
import { AlertCircle, ChevronsUpDown, LoaderCircle, RefreshCw, X } from 'lucide-react'
import { errorMessage } from '../api'
import { number } from '../model'

export function Badge({ value }) {
  const [label, color] = value
  return <span className={`badge badge-${color}`}><span className="size-1.5 rounded-full bg-current" />{label}</span>
}

export function Notice({ message, onRetry }) {
  return <div className="notice" role="alert">
    <AlertCircle size={18} aria-hidden="true" />
    <span>{message}</span>
    {onRetry && <button className="button button-plain" onClick={onRetry}>أعد المحاولة</button>}
  </div>
}

export function Loading() {
  return <div className="flex min-h-32 items-center justify-center gap-2 text-muted" role="status">
    <LoaderCircle size={18} className="animate-spin" /> جارٍ التحميل…
  </div>
}

export function Empty({ icon: Icon, title, text }) {
  return <div className="flex min-h-48 flex-col items-center justify-center gap-2 px-4 py-9 text-center">
    {Icon && <span className="icon-box size-12"><Icon size={23} /></span>}
    <p className="font-extrabold">{title}</p>
    {text && <p className="text-sm text-muted">{text}</p>}
  </div>
}

export function ResourceBody({ resource, children }) {
  if (resource.busy) return <Loading />
  if (resource.error) return <Notice message={errorMessage(resource.error)} onRetry={resource.refresh} />
  return resource.data ? children(resource.data) : null
}

export function Select({ children, ...props }) {
  return <span className="select-wrap"><select {...props}>{children}</select><ChevronsUpDown size={15} aria-hidden="true" /></span>
}

export function Paging({ data, page, setPage }) {
  const hasNext = data?.links?.next ?? data?.next_page_url
  if (page === 1 && !hasNext) return null
  return <div className="pagination">
    <span className="text-sm text-muted">صفحة {number(page)}</span>
    <div className="flex gap-2">
      <button type="button" className="button button-secondary" disabled={page === 1} onClick={() => setPage(page - 1)}>السابق</button>
      <button type="button" className="button button-secondary" disabled={!hasNext} onClick={() => setPage(page + 1)}>التالي</button>
    </div>
  </div>
}

export function Field({ label, children }) {
  return <label className="field"><span>{label}</span>{children}</label>
}

export function Modal({ title, onClose, children }) {
  const ref = useRef(null)
  useEffect(() => {
    const dialog = ref.current
    dialog.showModal()
    return () => dialog.close()
  }, [])
  return <dialog ref={ref} className="modal" aria-labelledby="modal-title" onCancel={event => {
    event.preventDefault()
    onClose()
  }} onClick={event => {
    if (event.target === event.currentTarget) onClose()
  }}>
    <div className="modal-content">
      <div className="flex items-center justify-between gap-4 pb-4">
        <h2 id="modal-title" className="text-xl font-extrabold">{title}</h2>
        <button type="button" className="icon-button" onClick={onClose} aria-label="إغلاق"><X size={20} /></button>
      </div>
      {children}
    </div>
  </dialog>
}

export function ReloadButton({ onClick }) {
  return <button className="button button-secondary" onClick={onClick}><RefreshCw size={16} /> تحديث</button>
}
