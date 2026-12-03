import { useState } from 'react'
import { Building2, ClipboardList, MapPin, Plus, Settings2, Store, Trash2 } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Empty, Field, Modal, Notice, Paging, ReloadButton, ResourceBody } from '../components/ui'
import { pharmacyStatuses } from '../model'
import { useResource } from '../use-resource'
import { PharmacyLicense } from './pharmacy-license'

export function PlatformPharmacies({ developer, branchHash, onChanged }) {
  const [page, setPage] = useState(1)
  const [modal, setModal] = useState(null)
  const [selected, setSelected] = useState(null)
  const root = developer ? '/developer/pharmacies' : '/admin/pharmacies'
  const resource = useResource(`${root}?page=${page}`)
  const onSaved = () => {
    setModal(null)
    resource.refresh()
    if (developer) onChanged()
  }

  if (selected) return <>
    <button className="button button-secondary mb-4" onClick={() => { setSelected(null); resource.refresh() }}><Building2 size={16} /> قائمة الصيدليات</button>
    <AdminBranch key={selected.id} id={selected.id} />
  </>

  return <>
    <div className="section-heading">
      <div><h1>صيدليات المنصة</h1><p>{developer ? 'افتح أي صيدلية لإدارة طلباتها وأدويتها وفريقها وإعداداتها.' : 'مراجعة الصيدليات ومتابعة اعتمادها.'}</p></div>
      <div className="toolbar"><ReloadButton onClick={resource.refresh} />
        {developer && <button className="button button-primary" onClick={() => setModal({ kind: 'create' })}><Plus size={17} /> إضافة صيدلية</button>}
      </div>
    </div>
    <section className="surface"><ResourceBody resource={resource}>{data => <>
      {data.data.length ? <div className="table-scroll"><table>
        <thead><tr><th>الصيدلية</th><th>العنوان</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
        <tbody>{data.data.map(pharmacy => <tr key={pharmacy.id}>
          <td><div className="row-identity"><span className="icon-box size-10"><Store size={17} /></span><strong>{pharmacy.name}</strong></div></td>
          <td><span className="flex items-center gap-1 text-muted"><MapPin size={14} />{pharmacy.address}</span></td>
          <td><Badge value={pharmacyStatuses[pharmacy.status]} /></td>
          <td><div className="flex flex-wrap gap-2">
            {developer && <>
              <a className="button button-primary" href={`#${branchHash(pharmacy.id, 'overview')}`}><Store size={16} /> إدارة الصيدلية</a>
              <a className="button button-secondary" href={`#${branchHash(pharmacy.id, 'orders')}`}><ClipboardList size={16} /> الطلبات</a>
              <button className="button button-secondary" onClick={() => setModal({ kind: 'status', pharmacy })}><Settings2 size={16} /> تغيير الحالة</button>
              <button className="icon-button text-danger" aria-label={`أرشفة ${pharmacy.name}`}
                onClick={() => setModal({ kind: 'remove', pharmacy })}><Trash2 size={17} /></button>
            </>}
            {!developer && <button className="button button-secondary" onClick={() => setSelected(pharmacy)}><Settings2 size={16} /> مراجعة الصيدلية</button>}
          </div></td>
        </tr>)}</tbody>
      </table></div> : <Empty icon={Store} title="لا توجد صيدليات مسجلة" />}
      <Paging data={data} page={page} setPage={setPage} />
    </>}</ResourceBody></section>
    {modal && <PlatformEditor action={modal} root={root} onClose={() => setModal(null)} onSaved={onSaved} />}
  </>
}

function AdminBranch({ id }) {
  const root = `/admin/pharmacies/${id}`
  const profile = useResource(root)
  const [review, setReview] = useState(null)

  return <ResourceBody resource={profile}>{({ data: pharmacy }) => {
    const canVerify = pharmacy.status !== 'suspended' && !pharmacy.platform_verified_at
    const suspendMode = pharmacy.status === 'suspended' ? 'reopen' : 'suspend'
    const hasReviewAction = pharmacy.status === 'suspended' || pharmacy.status === 'active' || pharmacy.platform_verified_at
    const startReview = (mode, licenseId) => setReview({ kind: 'review', mode, pharmacy, licenseId })
    return <>
      <div className="section-heading"><div><h1>{pharmacy.name}</h1><p>{pharmacy.address}</p></div>
        <div className="toolbar"><Badge value={pharmacyStatuses[pharmacy.status]} /><ReloadButton onClick={profile.refresh} />
          {hasReviewAction && <button className="button button-secondary" onClick={() => startReview(suspendMode)}>
            {suspendMode === 'reopen' ? 'إعادة الفتح' : 'إيقاف'}
          </button>}
        </div>
      </div>
      <PharmacyLicense endpoint={`${root}/license`} canReview={canVerify}
        allowLegacyApproval={!pharmacy.requires_license}
        onApprove={licenseId => startReview('verify', licenseId)} />
      {review && <PlatformEditor action={review} root="/admin/pharmacies" onClose={() => setReview(null)}
        onSaved={() => { setReview(null); profile.refresh() }} />}
    </>
  }}</ResourceBody>
}

function PlatformEditor({ action, root, onSaved, onClose }) {
  const [name, setName] = useState('')
  const [address, setAddress] = useState('')
  const [reason, setReason] = useState('')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const id = action.pharmacy?.id
  const title = ({
    create: 'إضافة صيدلية', remove: 'أرشفة الصيدلية',
    status: action.pharmacy?.status === 'suspended' ? 'إعادة الصيدلية إلى المراجعة' : 'إيقاف الصيدلية',
    review: { verify: 'اعتماد الصيدلية', suspend: 'إيقاف الصيدلية', reopen: 'إعادة فتح الصيدلية' }[action.mode],
  })[action.kind]

  async function submit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)
    try {
      if (action.kind === 'create') await api(root, { method: 'POST', body: { name: name.trim(), address: address.trim() } })
      if (action.kind === 'remove') await api(`${root}/${id}`, { method: 'DELETE' })
      if (action.kind === 'review') await api(`${root}/${id}/${action.mode}`, { method: 'POST', body: {
        reason: reason.trim(), ...(action.licenseId && { license_id: action.licenseId }),
      } })
      if (action.kind === 'status') await api(`${root}/${id}/status`, {
        method: 'PATCH', body: { status: action.pharmacy.status === 'suspended' ? 'pending' : 'suspended' },
      })
      onSaved()
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setBusy(false)
    }
  }

  return <Modal title={title} onClose={() => !busy && onClose()}><form onSubmit={submit} className="space-y-3">
    {action.kind === 'create' ? <>
      <Field label="اسم الصيدلية"><input value={name} onChange={event => setName(event.target.value)} maxLength={255} required /></Field>
      <Field label="العنوان"><input value={address} onChange={event => setAddress(event.target.value)} maxLength={255} required /></Field>
    </> : <p className="font-bold">{action.pharmacy.name}</p>}
    {action.kind === 'review' && <Field label="سبب القرار"><textarea value={reason} onChange={event => setReason(event.target.value)} maxLength={1000} required /></Field>}
    {error && <Notice message={error} />}
    <div className="modal-actions"><button type="button" className="button button-secondary" onClick={onClose} disabled={busy}>إلغاء</button>
      <button className={`button ${action.kind === 'remove' ? 'button-danger' : 'button-primary'}`} disabled={busy}>{busy ? 'جارٍ الحفظ…' : title}</button></div>
  </form></Modal>
}
