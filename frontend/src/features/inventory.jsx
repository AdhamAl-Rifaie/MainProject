import { useEffect, useState } from 'react'
import { Boxes, CircleCheck, Edit3, Pill, Plus, Search, Trash2 } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Empty, Field, Modal, Notice, Paging, ReloadButton, ResourceBody, Select } from '../components/ui'
import { catalogSubtitle, money, number } from '../model'
import { useResource } from '../use-resource'

export function Inventory({ pharmacy, readOnly = false }) {
  const [page, setPage] = useState(1)
  const [editor, setEditor] = useState(null)
  const [confirm, setConfirm] = useState(null)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState(null)
  const resource = useResource(`/pharmacy/listings?page=${page}`, pharmacy)

  async function mutate(listing, suffix, method, body) {
    setError(null)
    setSaving(true)
    try {
      await api(`/pharmacy/listings/${listing.id}${suffix}`, { pharmacy, method, body })
      if (method === 'DELETE' && page > 1 && resource.data?.data.length === 1) setPage(page - 1)
      else resource.refresh()
      setConfirm(null)
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setSaving(false)
    }
  }

  return <>
    <div className="section-heading">
      <div><h1>الأدوية والعروض</h1>
        <p>{readOnly ? 'عروض الصيدلية متاحة للعرض. التعديل يتطلب تفعيل الصيدلية واعتمادها.' : 'اختر دواءً من الكتالوج أو سجّل دواءً جديدًا وحدّد سعره في صيدليتك.'}</p></div>
      <div className="toolbar"><ReloadButton onClick={resource.refresh} />
        {!readOnly && <button className="button button-primary" onClick={() => setEditor({})}><Plus size={18} /> إضافة دواء</button>}
      </div>
    </div>
    {error && !confirm && <Notice message={error} />}
    <section className="surface">
      <ResourceBody resource={resource}>{data => <>
        {data.data.length ? <div className="table-scroll"><table>
          <thead><tr><th>الدواء</th><th>رمز الصيدلية</th><th>السعر</th><th>الحالة</th>{!readOnly && <th>الإجراءات</th>}</tr></thead>
          <tbody>{data.data.map(listing => {
            const active = listing.listing_status === 'active'
            const draft = listing.catalog_product.status === 'draft'
            const status = draft ? ['بانتظار مراجعة الكتالوج', 'warning'] : active ? ['نشط', 'success'] : ['غير نشط', 'neutral']
            return <tr key={listing.id}>
              <td><div className="row-identity"><span className="icon-box size-9"><Pill size={16} /></span>
                <div><p className="font-extrabold">{listing.local_name || listing.catalog_product.name}</p>
                  {listing.local_name && <p className="text-[13px] text-muted">{listing.catalog_product.name}</p>}
                </div></div></td>
              <td className="text-muted">{listing.local_sku || '—'}</td>
              <td className="font-bold whitespace-nowrap">{money(listing.price)}</td>
              <td>{draft || readOnly ? <Badge value={status} /> : <button className="rounded-full" title={active ? 'إخفاء العرض' : 'تفعيل العرض'} disabled={saving}
                onClick={() => mutate(listing, '/status', 'PATCH', { listing_status: active ? 'inactive' : 'active' })}>
                <Badge value={status} />
              </button>}</td>
              {!readOnly && <td><div className="flex gap-2">
                <button className="icon-button" aria-label={`تعديل ${listing.catalog_product.name}`} title="تعديل" onClick={() => setEditor(listing)}><Edit3 size={17} /></button>
                <button className="icon-button text-danger" aria-label={`حذف ${listing.catalog_product.name}`} title="حذف" onClick={() => { setError(null); setConfirm(listing) }}><Trash2 size={17} /></button>
              </div></td>}
            </tr>
          })}</tbody>
        </table></div> : <Empty icon={Boxes} title="لا توجد أدوية مدرجة" />}
        <Paging data={data} page={page} setPage={setPage} />
      </>}</ResourceBody>
    </section>
    {editor && <ListingEditor pharmacy={pharmacy} listing={editor.id ? editor : null}
      onClose={() => setEditor(null)} onSaved={() => {
        if (!editor.id) setPage(1)
        setEditor(null)
        resource.refresh()
      }} />}
    {confirm && <Modal title="حذف عرض الدواء" onClose={() => !saving && setConfirm(null)}>
      <p>سيُزال عرض {confirm.catalog_product.name} من الصيدلية.</p>
      {error && <Notice message={error} />}
      <div className="modal-actions"><button className="button button-secondary" onClick={() => setConfirm(null)} disabled={saving}>إلغاء</button>
        <button className="button button-danger" onClick={() => mutate(confirm, '', 'DELETE')} disabled={saving}>حذف العرض</button></div>
    </Modal>}
  </>
}

function ListingEditor({ pharmacy, listing, onClose, onSaved }) {
  const [picked, setPicked] = useState(listing?.catalog_product ?? null)
  const [medicine, setMedicine] = useState(null)
  const [price, setPrice] = useState(listing?.price ?? '')
  const [name, setName] = useState(listing?.local_name ?? '')
  const [sku, setSku] = useState(listing?.local_sku ?? '')
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const categories = useResource(medicine ? '/categories?product_type=medicine&per_page=100' : null)
  const categoryOptions = categories.data?.data ?? []
  const categoryId = medicine?.categoryId || (categoryOptions.length === 1 ? categoryOptions[0].id : '')
  const canSave = picked || (medicine?.name.trim() && categoryId)

  async function save(event) {
    event.preventDefault()
    if (!canSave || busy) return
    const body = { price, local_name: name.trim() || null, local_sku: sku.trim() || null }
    if (medicine) {
      body.medicine = {
        name: medicine.name.trim(), category_id: Number(categoryId), manufacturer: medicine.manufacturer.trim() || null,
      }
    } else if (!listing) {
      body.catalog_product_id = picked.id
    }
    setBusy(true)
    setError(null)
    try {
      await api(listing ? `/pharmacy/listings/${listing.id}` : '/pharmacy/listings', {
        pharmacy, method: listing ? 'PATCH' : 'POST', body,
      })
      onSaved()
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setBusy(false)
    }
  }

  return <Modal title={listing ? 'تعديل عرض الدواء' : 'إضافة دواء للصيدلية'} onClose={() => !busy && onClose()}>
    <form onSubmit={save} className="space-y-4">
      {picked
        ? <div className="flex items-center justify-between gap-3 rounded-xl bg-soft p-3">
          <div className="flex items-center gap-2"><CircleCheck size={18} className="shrink-0 text-primary" />
            <div><p className="font-extrabold">{picked.name}</p>
              {catalogSubtitle(picked) && <p className="text-sm text-muted">{catalogSubtitle(picked)}</p>}</div></div>
          {!listing && <button type="button" className="button button-plain" onClick={() => setPicked(null)}>تغيير</button>}
        </div>
        : medicine
          ? <div className="space-y-3 rounded-xl border border-outline p-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <p className="font-bold">بيانات الدواء الجديد</p>
              <button type="button" className="button button-plain" disabled={busy} onClick={() => setMedicine(null)}>العودة إلى الكتالوج</button>
            </div>
            <p className="text-sm text-muted">سيظهر الدواء في قائمة صيدليتك، ويظل مخفيًا عن العملاء حتى اعتماده وتفعيل العرض.</p>
            <Field label="اسم الدواء"><input required maxLength={255} value={medicine.name}
              onChange={event => setMedicine({ ...medicine, name: event.target.value })} /></Field>
            <div className="grid gap-3 sm:grid-cols-2">
              <Field label="الشركة المصنّعة (اختياري)"><input maxLength={255} value={medicine.manufacturer}
                onChange={event => setMedicine({ ...medicine, manufacturer: event.target.value })} /></Field>
              <ResourceBody resource={categories}>{() => categoryOptions.length
                ? <Field label="فئة الدواء"><Select required value={categoryId}
                  onChange={event => setMedicine({ ...medicine, categoryId: event.target.value })}>
                  <option value="" disabled>اختر الفئة</option>
                  {categoryOptions.map(category => <option key={category.id} value={category.id}>
                    {category.name === 'General medicines' ? 'أدوية عامة' : category.name}
                  </option>)}
                </Select></Field>
                : <Notice message="لا توجد فئات أدوية متاحة في الكتالوج." />}</ResourceBody>
            </div>
          </div>
          : <CatalogPicker onPick={setPicked} onCreate={text => setMedicine({ name: text, manufacturer: '', categoryId: '' })} />}
      <div className="grid gap-3 sm:grid-cols-2">
        <Field label="السعر بالجنيه المصري"><input type="number" dir="ltr" required min="0" max="99999999.99" step="0.01" value={price} onChange={event => setPrice(event.target.value)} /></Field>
        <Field label="رمز الصيدلية (اختياري)"><input value={sku} maxLength={255} onChange={event => setSku(event.target.value)} /></Field>
      </div>
      <Field label="اسم العرض (اختياري)"><input value={name} maxLength={255} onChange={event => setName(event.target.value)} /></Field>
      {error && <Notice message={error} />}
      <div className="modal-actions"><button type="button" className="button button-secondary" onClick={onClose} disabled={busy}>إلغاء</button>
        <button className="button button-primary" disabled={busy || !canSave}>{busy ? 'جارٍ الحفظ…' : medicine ? 'حفظ الدواء الجديد' : 'حفظ العرض'}</button></div>
    </form>
  </Modal>
}

function CatalogPicker({ onPick, onCreate }) {
  const [text, setText] = useState('')
  const [query, setQuery] = useState('')
  const [page, setPage] = useState(1)
  useEffect(() => {
    const wait = setTimeout(() => { setQuery(text.trim()); setPage(1) }, 500)
    return () => clearTimeout(wait)
  }, [text])
  const resource = useResource(query ? `/catalog/products?${new URLSearchParams({ q: query, page, per_page: 6 })}` : null)
  return <div className="space-y-2">
    <Field label="البحث في الكتالوج (اختياري)">
      <div className="search-field"><Search size={17} /><input type="search" value={text} maxLength={100} onChange={event => setText(event.target.value)} placeholder="اسم الدواء أو الشركة" /></div>
    </Field>
    {query && text.trim() === query && <div className="rounded-xl border border-outline">
      <ResourceBody resource={resource}>{data => <>
        {!data.data.length && <p className="p-4 text-sm text-muted">لا توجد نتائج مطابقة.</p>}
        {data.data.map(product => <button key={product.id} type="button" className="catalog-option" onClick={() => onPick(product)}>
          <span><strong>{product.name}</strong><span className="block text-sm text-muted">{catalogSubtitle(product)}</span></span>
          <span className="shrink-0 text-sm text-primary">اختيار #{number(product.id)}</span>
        </button>)}
        <Paging data={data} page={page} setPage={setPage} />
      </>}</ResourceBody>
    </div>}
    <button type="button" className="button button-secondary" onClick={() => onCreate(text.trim())}><Plus size={17} /> إضافة دواء جديد</button>
  </div>
}
