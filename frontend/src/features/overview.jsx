import { useState } from 'react'
import { Activity, Boxes, ClipboardList, Clock3, MapPin, PackageCheck, Plus, ReceiptText, ShieldCheck, Store, UsersRound } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Empty, Notice, ResourceBody } from '../components/ui'
import { number, pharmacyStatuses, total } from '../model'
import { useResource } from '../use-resource'
import { OrderTable } from './orders'

export function Overview({ user, branch, sections, navigate, refreshBranches, onRegister }) {
  const developer = user.role === 'developer'
  const customer = user.role === 'customer' && !branch
  const manager = branch?.pivot?.role === 'owner'
  const active = branch?.status === 'active'
  const hasBranchRecords = active || (developer && Boolean(branch))
  const awaitingOwner = manager && branch.status === 'pending' && !branch.confirmed_at
  const [confirming, setConfirming] = useState(false)
  const [error, setError] = useState(null)
  const platform = useResource(developer && !branch ? '/developer/dashboard' : null)
  const profile = useResource(awaitingOwner ? '/pharmacy/profile' : null, branch?.id)
  const listings = useResource(hasBranchRecords ? '/pharmacy/listings?per_page=1' : null, branch?.id)
  const orders = useResource(hasBranchRecords ? '/pharmacy/orders' : customer ? '/orders' : null, branch?.id)
  const photo = active ? `/api/v1/pharmacies/${branch.id}/photo` : null
  const go = key => sections.some(section => section.key === key) ? () => navigate(key) : undefined

  async function confirm() {
    setConfirming(true)
    setError(null)
    try {
      await api(`/pharmacies/${branch.id}/confirm`, { method: 'POST' })
      refreshBranches()
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setConfirming(false)
    }
  }

  const orderShortcut = go(customer ? 'customer-orders' : 'orders')
  const approval = profile.data?.data
  const waitingForReview = approval?.requires_license && !approval.platform_verified_at

  return <div className="space-y-6">
    <section className="hero">
      {photo && <img className="hero-photo" src={photo} alt="" onError={event => { event.currentTarget.hidden = true }} />}
      <div className="hero-shade" />
      <div className="hero-content">
        <div className="hero-kicker"><Store size={17} />{branch?.name || (developer || user.role === 'admin' ? 'إدارة المنصة' : 'مساحة أجزخانة')}</div>
        <h1>نظرة عامة</h1>
        {branch && <div className="mt-3 flex flex-wrap items-center gap-3">
          <span className="flex items-center gap-1 text-sm"><MapPin size={16} />{branch.address}</span>
          <Badge value={pharmacyStatuses[branch.status]} />
        </div>}
        <div className="hero-actions">
          {onRegister && <button className="button button-hero-outline" onClick={onRegister}><Plus size={17} /> إضافة صيدليتي</button>}
          {go('inventory') && <button className="button button-white" onClick={go('inventory')}><Boxes size={17} /> إدارة الأدوية</button>}
          {orderShortcut && <button className="button button-hero-outline" onClick={orderShortcut}><ClipboardList size={17} /> عرض الطلبات</button>}
          {!branch && go('platform') && <button className="button button-white" onClick={go('platform')}><Store size={17} /> صيدليات المنصة</button>}
          {awaitingOwner && approval && !waitingForReview &&
            <button className="button button-white" onClick={confirm} disabled={confirming}><ShieldCheck size={17} /> {confirming ? 'جارٍ التأكيد…' : 'تأكيد الصيدلية'}</button>}
          {manager && waitingForReview && <button className="button button-white" onClick={go('settings')}>مستند الترخيص</button>}
        </div>
      </div>
    </section>
    {error && <Notice message={error} />}
    {profile.error && <Notice message={errorMessage(profile.error)} onRetry={profile.refresh} />}
    {developer && !branch && <ResourceBody resource={platform}>{data => <div className="metrics">
      <Metric icon={UsersRound} label="إجمالي الحسابات" value={data.total_users} />
      <Metric icon={Store} label="الصيدليات" value={data.total_pharmacies} />
      <Metric icon={Activity} label="عملاء متصلون" value={data.online_customers} tone="success" />
      <Metric icon={Boxes} label="منتجات الكتالوج" value={data.total_catalog_products} />
      <Metric icon={UsersRound} label="إجمالي العملاء" value={data.total_customers} />
      <Metric icon={Activity} label="عملاء نشطون" value={data.active_customers} tone="blue" />
    </div>}</ResourceBody>}
    {hasBranchRecords && <div className="metrics">
      <Metric icon={ClipboardList} label="إجمالي الطلبات" value={orders.data ? total(orders.data) : null} />
      <Metric icon={Clock3} label="بانتظار التأكيد" value={orders.data?.summary?.pending} tone="warning" />
      <Metric icon={PackageCheck} label="طلبات جاهزة" value={orders.data?.summary?.ready} tone="success" />
      <Metric icon={Boxes} label="أدوية مدرجة" value={listings.data ? total(listings.data) : null} />
    </div>}
    {hasBranchRecords && listings.error && <Notice message="تعذّر تحميل عدد الأدوية المدرجة." onRetry={listings.refresh} />}
    {(hasBranchRecords || customer) && <section className="surface">
      <div className="section-bar"><div className="flex items-center gap-3">
        <span className="icon-box size-10"><ReceiptText size={19} /></span><h2 className="font-extrabold">آخر الطلبات</h2>
      </div>{orderShortcut && <button className="button button-plain" onClick={orderShortcut}>عرض كل الطلبات</button>}</div>
      <ResourceBody resource={orders}>{data => data.data.length
        ? <OrderTable orders={data.data.slice(0, 5)} />
        : <Empty icon={ClipboardList} title="لا توجد طلبات بعد" />}</ResourceBody>
    </section>}
    {!active && branch && !developer && <section className="surface">
      <Empty icon={ShieldCheck} title="عمليات الصيدلية بانتظار التفعيل"
        text={waitingForReview ? 'تنتظر الصيدلية مراجعة المنصة قبل تأكيد المالك.' : 'تظهر إدارة الأدوية والطلبات عند تفعيل الصيدلية.'} />
      {branch.status === 'pending' && <div className="pb-4 text-center"><button className="button button-secondary" onClick={() => {
        profile.refresh()
        refreshBranches()
      }}>تحديث حالة الصيدلية</button></div>}
    </section>}
    {!branch && !developer && !customer && user.role !== 'admin' && <section className="surface">
      <Empty icon={Store} title="لا توجد صيدلية معيّنة لهذا الحساب" />
    </section>}
  </div>
}

function Metric({ icon: Icon, label, value, tone = 'blue' }) {
  return <article className="metric surface">
    <span className={`icon-box metric-${tone} size-11`}><Icon size={20} /></span>
    <p>{label}</p>
    <strong>{value == null ? '—' : number(value)}</strong>
  </article>
}
