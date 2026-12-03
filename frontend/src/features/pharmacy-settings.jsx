import { useState } from 'react'
import { Plus, Trash2 } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Field, Modal, Notice, ResourceBody, Select } from '../components/ui'
import { useResource } from '../use-resource'
import { licenseStatuses, PharmacyLicense } from './pharmacy-license'

const days = ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد']

function useSettingsSave(endpoint, pharmacy, method = 'PATCH') {
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const [saved, setSaved] = useState(false)

  async function save(body) {
    setBusy(true)
    setError(null)
    setSaved(false)
    try {
      const { data } = await api(endpoint, { pharmacy, method, body })
      setSaved(true)
      return data
    } catch (failure) {
      setError(errorMessage(failure))
      return null
    } finally {
      setBusy(false)
    }
  }

  return { busy, error, saved, save }
}

function SaveFields({ state, label = 'حفظ التغييرات' }) {
  return <>
    {state.error && <Notice message={state.error} />}
    {state.saved && <p role="status" className="text-sm text-success">تم حفظ التغييرات.</p>}
    <button className="button button-primary" disabled={state.busy}>{state.busy ? 'جارٍ الحفظ…' : label}</button>
  </>
}

export function PharmacySettings({ pharmacy, owner, developer, onIdentitySaved }) {
  const profile = useResource('/pharmacy/profile', pharmacy)
  const operations = useResource('/pharmacy/operations', pharmacy)
  const [edit, setEdit] = useState(false)

  return <>
    <div className="section-heading"><h1>إعدادات الصيدلية</h1></div>
    <ResourceBody resource={profile}>{({ data }) => <>
      <section className="surface mb-4 p-5">
        <h2 className="font-extrabold">{data.name}</h2>
        <p className="mb-3 text-sm text-muted">{data.address}</p>
        {data.status === 'suspended' ? <p className="text-sm text-muted">الصيدلية موقوفة. يمكن عرض البيانات الحالية.</p>
          : owner || developer
            ? <button className="button button-secondary" onClick={() => setEdit(true)}>تعديل بيانات الصيدلية</button>
            : <ContactForm pharmacy={pharmacy} phone={data.phone} />}
      </section>
      <ResourceBody resource={operations}>{response => <PharmacyHours key={data.id} endpoint="/pharmacy/operations"
        pharmacy={pharmacy} operations={response.data} readOnly={data.status === 'suspended'} />}</ResourceBody>
      {owner && <PharmacyLicense endpoint="/pharmacy/license" pharmacy={pharmacy}
        canSubmit={data.status !== 'suspended' && !data.platform_verified_at} />}
      {developer && <section className="surface mb-4 space-y-3 p-5">
        <h2 className="font-extrabold">حالة الترخيص والاعتماد</h2>
        <div className="flex flex-wrap gap-2">
          <Badge value={data.platform_verified_at ? ['اعتمدتها المنصة', 'success'] : ['لم تعتمدها المنصة', 'neutral']} />
          <Badge value={licenseStatuses[data.license_status] ?? ['لا يوجد مستند ترخيص', 'neutral']} />
        </div>
      </section>}
      {edit && <PharmacyIdentityEditor pharmacy={data} onClose={() => setEdit(false)}
        onSaved={() => { setEdit(false); profile.refresh(); operations.refresh(); onIdentitySaved() }} />}
    </>}</ResourceBody>
  </>
}

function ContactForm({ pharmacy, phone }) {
  const state = useSettingsSave('/pharmacy/profile', pharmacy)

  function submit(event) {
    event.preventDefault()
    state.save({ phone: new FormData(event.currentTarget).get('phone').trim() || null })
  }

  return <form className="space-y-3" onSubmit={submit}>
    <Field label="هاتف الصيدلية"><input type="tel" dir="ltr" name="phone" maxLength={255} defaultValue={phone ?? ''} /></Field>
    <SaveFields state={state} label="حفظ الهاتف" />
  </form>
}

function PharmacyHours({ endpoint, pharmacy, operations, readOnly = false }) {
  const [windows, setWindows] = useState(() => operations.operating_hours.map((window, id) => ({ ...window, id })))
  const [nextId, setNextId] = useState(windows.length)
  const [accepting, setAccepting] = useState(operations.accepting_requests)
  const [delivery, setDelivery] = useState(operations.delivery_enabled)
  const [canReceive, setCanReceive] = useState(operations.can_receive_new_requests)
  const state = useSettingsSave(endpoint, pharmacy)

  async function submit(event) {
    event.preventDefault()
    const saved = await state.save({
      operating_hours: windows.map(({ weekday, opens_at, closes_at }) => ({ weekday, opens_at, closes_at })),
      accepting_requests: accepting,
      delivery_enabled: delivery,
    })
    if (saved) setCanReceive(saved.can_receive_new_requests)
  }

  function changeWindow(id, field, value) {
    setWindows(current => current.map(window => window.id === id ? { ...window, [field]: value } : window))
  }

  return <form className="surface mb-4 space-y-3 p-5" onSubmit={submit}>
    <div className="flex flex-wrap items-center justify-between gap-2">
      <div><h2 className="font-extrabold">مواعيد العمل والطلبات</h2><p className="text-sm text-muted">بتوقيت القاهرة. موعد إغلاق أبكر من الفتح يمتد لليوم التالي.</p></div>
      <Badge value={canReceive ? ['تستقبل طلبات الآن', 'success'] : ['لا تستقبل طلبات الآن', 'neutral']} />
    </div>
    <fieldset className="space-y-3" disabled={readOnly || state.busy}>
      <label className="flex items-center gap-2"><input className="size-4" type="checkbox" checked={accepting} onChange={event => setAccepting(event.target.checked)} /> قبول الطلبات خلال مواعيد العمل</label>
      <label className="flex items-center gap-2"><input className="size-4" type="checkbox" checked={delivery} onChange={event => setDelivery(event.target.checked)} /> توفر التوصيل من الصيدلية</label>
      {windows.map(window => <div className="grid items-end gap-2 rounded-xl border border-outline p-3 sm:grid-cols-[1fr_1fr_1fr_auto]" key={window.id}>
        <Field label="اليوم"><Select value={window.weekday} onChange={event => changeWindow(window.id, 'weekday', Number(event.target.value))}>
          {days.map((day, index) => <option value={index + 1} key={day}>{day}</option>)}
        </Select></Field>
        <Field label="الفتح"><input type="time" dir="ltr" required value={window.opens_at} onChange={event => changeWindow(window.id, 'opens_at', event.target.value)} /></Field>
        <Field label="الإغلاق"><input type="time" dir="ltr" required value={window.closes_at} onChange={event => changeWindow(window.id, 'closes_at', event.target.value)} /></Field>
        {!readOnly && <button className="icon-button text-danger" type="button" aria-label="حذف الفترة" onClick={() => setWindows(current => current.filter(item => item.id !== window.id))}><Trash2 size={18} /></button>}
      </div>)}
      {windows.length === 0 && <p className="text-sm text-muted">لم تُحدّد مواعيد العمل.</p>}
      {!readOnly && <button className="button button-secondary" type="button" disabled={windows.length >= 28} onClick={() => {
        setWindows(current => [...current, { id: nextId, weekday: 1, opens_at: '09:00', closes_at: '21:00' }])
        setNextId(nextId + 1)
      }}><Plus size={17} /> إضافة فترة عمل</button>}
    </fieldset>
    {!readOnly && <SaveFields state={state} label="حفظ مواعيد العمل والإعدادات" />}
  </form>
}

export function PharmacyIdentityEditor({ pharmacy, onClose, onSaved }) {
  const state = useSettingsSave(pharmacy ? `/pharmacy/branches/${pharmacy.id}/profile` : '/pharmacy/branches', null, pharmacy ? 'PATCH' : 'POST')

  async function submit(event) {
    event.preventDefault()
    const fields = new FormData(event.currentTarget)
    const payload = Object.fromEntries([...fields].map(([name, value]) => [name, value.trim() || null]))
    const saved = await state.save(payload)
    if (saved) onSaved(saved)
  }

  return <Modal title={pharmacy ? 'تعديل بيانات الصيدلية' : 'إضافة صيدلية'} onClose={() => !state.busy && onClose()}>
    <form className="space-y-3" onSubmit={submit}>
      {pharmacy && <p className="text-sm text-muted">تغيير اسم الصيدلية أو موقعها يتطلب اعتماد المنصة وتأكيد المالك من جديد.</p>}
      <Field label="اسم الصيدلية"><input name="name" required maxLength={255} defaultValue={pharmacy?.name} /></Field>
      <Field label="العنوان"><input name="address" required maxLength={255} defaultValue={pharmacy?.address} /></Field>
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label="المدينة"><input name="city" maxLength={255} defaultValue={pharmacy?.city} /></Field>
        <Field label="المحافظة"><input name="governorate" maxLength={255} defaultValue={pharmacy?.governorate} /></Field>
        <Field label="خط العرض"><input type="number" dir="ltr" name="latitude" min="-90" max="90" step="0.000001" defaultValue={pharmacy?.latitude} /></Field>
        <Field label="خط الطول"><input type="number" dir="ltr" name="longitude" min="-180" max="180" step="0.000001" defaultValue={pharmacy?.longitude} /></Field>
        <Field label="هاتف الصيدلية"><input name="phone" dir="ltr" type="tel" maxLength={255} defaultValue={pharmacy?.phone} /></Field>
        <Field label="البريد الإلكتروني للصيدلية"><input name="email" dir="ltr" type="email" maxLength={255} defaultValue={pharmacy?.email} /></Field>
      </div>
      <SaveFields state={state} label={pharmacy ? 'حفظ بيانات الصيدلية' : 'حفظ الصيدلية'} />
    </form>
  </Modal>
}
