import { useState } from 'react'
import { Check, ClipboardList, Eye, PackageCheck, ReceiptText, Truck, X } from 'lucide-react'
import { api, errorMessage } from '../api'
import { date, money, number, orderActions, orderStatuses } from '../model'
import { useResource } from '../use-resource'
import { Badge, Empty, Modal, Notice, Paging, ReloadButton, ResourceBody } from '../components/ui'
import { PrescriptionRequests } from './prescriptions'

export function Orders({ pharmacy, customer = false, readOnly = false, showPrescriptions = false }) {
  const [page, setPage] = useState(1)
  const [expanded, setExpanded] = useState(null)
  const [changing, setChanging] = useState(false)
  const [error, setError] = useState(null)
  const [feedback, setFeedback] = useState('')
  const endpoint = customer ? '/orders' : '/pharmacy/orders'
  const resource = useResource(`${endpoint}?page=${page}`, pharmacy)
  const customerDetail = useResource(customer && expanded ? `/orders/${expanded.id}` : null)

  async function advance(order, status) {
    if (readOnly || changing) return
    setChanging(true)
    setError(null)
    setFeedback('')
    try {
      const { data } = await api(`/pharmacy/orders/${order.id}/status`, {
        method: 'PATCH', pharmacy, body: { status },
      })
      setExpanded(current => current?.id === order.id ? data : current)
      setFeedback(`طلب #${number(data.id)} · ${orderStatuses[data.status]?.[0] ?? data.status}`)
      resource.refresh()
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setChanging(false)
    }
  }

  function open(order) {
    setError(null)
    setFeedback('')
    setExpanded(order)
  }

  return <>
    <div className="section-heading">
      <div><h1>{customer ? 'طلباتي' : 'طلبات الصيدلية'}</h1>
        <p>{customer ? 'تابع حالة طلباتك.' : readOnly ? 'تقدر تراجع الطلبات وتفتح تفاصيل العميل.' : 'راجع الطلبات وحدّث حالتها حتى الاستلام أو التوصيل.'}</p></div>
      <ReloadButton onClick={resource.refresh} />
    </div>
    {!expanded && error && <Notice message={error} />}
    {!expanded && feedback && <p className="mb-3 text-sm font-bold text-success" role="status">{feedback}</p>}
    <section className="surface">
      <ResourceBody resource={resource}>{data => <>
        {data.data.length
          ? <OrderTable orders={data.data} onOpen={open} onAdvance={customer || readOnly ? undefined : advance} changing={changing} />
          : <Empty icon={ClipboardList} title="لا توجد طلبات بعد" />}
        <Paging data={data} page={page} setPage={setPage} />
      </>}</ResourceBody>
    </section>
    {showPrescriptions && <PrescriptionRequests key={pharmacy} pharmacy={pharmacy} />}
    {expanded && <Modal title={`طلب رقم ${number(expanded.id)}`} onClose={() => !changing && setExpanded(null)}>
      {customer
        ? <ResourceBody resource={customerDetail}>{response => <OrderDetail order={response.data} />}</ResourceBody>
        : <>
          <OrderDetail order={expanded} />
          {error && <Notice message={error} />}
          {feedback && <p className="mt-3 text-sm font-bold text-success" role="status">{feedback}</p>}
          {!readOnly && !!expanded.next_statuses?.length && <div className="mt-5 flex flex-wrap gap-2">
            {expanded.next_statuses.map(status => <OrderActionButton
              key={status} status={status} disabled={changing} onClick={() => advance(expanded, status)}
            />)}
          </div>}
        </>}
    </Modal>}
  </>
}

export function OrderTable({ orders, onOpen, onAdvance, changing = false }) {
  return <div className="table-scroll"><table>
    <thead><tr><th>الطلب</th><th>التاريخ</th><th>الحالة</th><th>الإجمالي</th>{onOpen && <th>الإجراء</th>}</tr></thead>
    <tbody>{orders.map(order => <tr key={order.id}>
      <td><div className="row-identity"><span className="icon-box size-9"><ReceiptText size={16} /></span><div>
        <span className="font-extrabold">طلب #{number(order.id)}</span>
        <span className="block text-[13px] text-muted">{order.customer?.name ?? order.pharmacy_name}</span>
      </div></div></td>
      <td className="text-muted">{date(order.created_at)}</td>
      <td><Badge value={orderStatuses[order.status] ?? [order.status, 'neutral']} /></td>
      <td className="font-bold whitespace-nowrap">{money(order.total_minor / 100)}</td>
      {onOpen && <td><div className="flex flex-wrap items-center gap-2">
        {onAdvance && order.status === 'pending_confirmation' &&
          ['accepted', 'rejected'].filter(status => order.next_statuses?.includes(status))
            .map(status => <OrderActionButton
              key={status} status={status} disabled={changing} onClick={() => onAdvance(order, status)}
              label={`${orderActions[status]} رقم ${number(order.id)}`}
            />)}
        <button className="button button-secondary" disabled={changing} onClick={() => onOpen(order)}><Eye size={16} /> التفاصيل</button>
      </div></td>}
    </tr>)}</tbody>
  </table></div>
}

function OrderActionButton({ status, disabled, label, onClick }) {
  return <button
    className={`button ${status === 'rejected' ? 'button-danger' : 'button-primary'}`}
    aria-label={label} disabled={disabled} onClick={onClick}
  >{status === 'rejected' ? <X size={16} /> : <Check size={16} />}{orderActions[status]}</button>
}

function OrderDetail({ order }) {
  const delivery = ['out_for_delivery', 'delivered'].includes(order.status)
  return <>
    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
      <p className="font-bold">{order.pharmacy_name}</p>
      <Badge value={orderStatuses[order.status] ?? [order.status, 'neutral']} />
    </div>
    {order.customer && <section className="mb-4 rounded-2xl border border-outline p-3">
      <h3 className="mb-2 font-extrabold">بيانات العميل</h3>
      <dl className="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt className="text-muted">اسم العميل</dt><dd>{order.customer.name}</dd></div>
        <div><dt className="text-muted">رقم العميل</dt><dd>{number(order.customer.id)}</dd></div>
        <div className="min-w-0"><dt className="text-muted">البريد الإلكتروني</dt><dd className="break-all"><bdi>{order.customer.email}</bdi></dd></div>
        <div><dt className="text-muted">رقم الهاتف</dt><dd><bdi>{order.customer.phone ?? 'غير مسجّل'}</bdi></dd></div>
      </dl>
    </section>}
    <div className="rounded-2xl border border-outline">
      {order.items?.map(item => <div key={item.catalog_product_id} className="flex justify-between gap-3 border-b border-outline p-3 last:border-0">
        <div><p className="font-bold">{item.product_name}</p><p className="text-sm text-muted">{item.package_label} · الكمية {number(item.quantity)}</p></div>
        <span className="font-bold whitespace-nowrap">{money(item.unit_price_minor * item.quantity / 100)}</span>
      </div>)}
    </div>
    <div className="mt-4 flex items-center justify-between gap-3 rounded-xl bg-soft p-3 font-extrabold">
      <span className="flex items-center gap-2">
        {delivery ? <><Truck size={18} /> توصيل للعميل</> : <><PackageCheck size={18} /> استلام من الصيدلية</>}
      </span><span>{money(order.total_minor / 100)}</span>
    </div>
    {!!order.history?.length && <ol className="mt-4 space-y-2 text-sm text-muted">
      {order.history.map((entry, index) => <li key={index} className="flex flex-wrap justify-between gap-2">
        <span>{orderStatuses[entry.status]?.[0] || entry.status}</span><time dateTime={entry.at}>{date(entry.at)}</time>
      </li>)}
    </ol>}
  </>
}
