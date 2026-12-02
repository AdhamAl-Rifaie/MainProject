import { useState } from 'react'
import { Plus, Trash2, UserRound, UsersRound } from 'lucide-react'
import { api, errorMessage } from '../api'
import { Badge, Empty, Field, Modal, Notice, Paging, ResourceBody, Select } from '../components/ui'
import { date, membershipRoles, number } from '../model'
import { useResource } from '../use-resource'

export function PharmacyTeam({ pharmacy, developer = false }) {
  const [page, setPage] = useState(1)
  const [email, setEmail] = useState('')
  const [userId, setUserId] = useState('')
  const [role, setRole] = useState('admin')
  const [pending, setPending] = useState(false)
  const [error, setError] = useState(null)
  const [confirm, setConfirm] = useState(null)
  const [status, setStatus] = useState('')
  const [showActivity, setShowActivity] = useState(false)
  const root = developer ? `/developer/pharmacies/${pharmacy}/staff` : '/pharmacy/team'
  const resource = useResource(`${root}?page=${page}`, pharmacy)
  const activityRoot = developer ? `/developer/pharmacies/${pharmacy}/team-activity` : '/pharmacy/team/activity'

  async function change(path, method, body, message = '') {
    setPending(true)
    setError(null)
    setStatus('')
    try {
      await api(path, { pharmacy, method, body })
      setEmail('')
      setUserId('')
      setConfirm(null)
      resource.refresh()
      setStatus(message)
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setPending(false)
    }
  }

  const appoint = event => {
    event.preventDefault()
    if (!developer && event.nativeEvent.submitter?.value === 'invite') {
      return change(root + '/invitations', 'POST', { email: email.trim(), role }, 'أُرسلت دعوة الانضمام إلى فريق الصيدلية.')
    }
    if (developer) change(root, 'PUT', { user_id: Number(userId), role })
    else change(root + (role === 'admin' ? '/manager' : '/staff'), 'PUT', { email: email.trim() })
  }

  return <>
    <div className="section-heading"><div><h1>فريق الصيدلية</h1></div>
      <button className="button button-secondary" onClick={() => setShowActivity(!showActivity)}>{showActivity ? 'أعضاء الفريق' : 'سجل الفريق'}</button>
    </div>
    {showActivity ? <TeamActivity endpoint={activityRoot} pharmacy={pharmacy} /> : <>
    <form className="surface mb-5 flex flex-wrap items-end gap-3 p-5" onSubmit={appoint}>
      {developer ?
        <div className="min-w-40 flex-1"><Field label="رقم المستخدم"><input dir="ltr" type="number" min="1" required value={userId} onChange={event => setUserId(event.target.value)} /></Field></div>
        : <div className="min-w-55 flex-1"><Field label="البريد الإلكتروني">
          <input type="email" dir="ltr" placeholder="name@example.com" required value={email} onChange={event => setEmail(event.target.value)} />
        </Field></div>}
      <Field label="الصلاحية"><Select value={role} onChange={event => setRole(event.target.value)}>
        <option value="admin">مدير الصيدلية</option>
        <option value="pharmacy_staff">موظف الصيدلية</option>
        {developer && <option value="owner">مالك صيدلية</option>}
      </Select></Field>
      <button className="button button-primary" disabled={pending}><Plus size={16} />{developer ? 'إضافة عضو' : role === 'admin' ? 'تعيين مدير' : 'تعيين موظف'}</button>
      {!developer && <button className="button button-secondary" value="invite" disabled={pending}>إرسال دعوة بالبريد</button>}
    </form>
    {error && !confirm && <Notice message={error} />}
    {status && <p className="mb-3" role="status">{status}</p>}
    <section className="surface">
      <ResourceBody resource={resource}>{data => <>
        {data.data.length ? <div className="table-scroll"><table>
          <thead><tr><th>الاسم</th><th>البريد الإلكتروني</th><th>الصلاحية</th><th>الحالة</th><th>الإجراء</th></tr></thead>
          <tbody>{data.data.map(member => <tr key={member.id}>
            <td><div className="row-identity"><span className="icon-box size-9"><UserRound size={16} /></span>
              <div><span className="font-extrabold">{member.name}</span><small className="block text-muted">#{number(member.id)}</small></div>
            </div></td>
            <td><bdi className="text-muted">{member.email}</bdi></td>
            <td>{membershipRoles[member.pivot?.role] || '—'}</td>
            <td><Badge value={member.suspended_at ? ['موقوف', 'danger'] : ['نشط', 'success']} /></td>
            <td><div className="flex flex-wrap gap-2">
              {developer && <button className="button button-secondary" disabled={pending}
                onClick={() => change(`${root}/${member.id}/status`, 'PATCH', { suspended: !member.suspended_at })}>
                {member.suspended_at ? 'إعادة التفعيل' : 'إيقاف الحساب'}
              </button>}
              {(developer || ['admin', 'pharmacy_staff'].includes(member.pivot?.role)) && <button className="icon-button text-danger" aria-label={`إزالة ${member.name}`}
                onClick={() => { setError(null); setConfirm(member) }}><Trash2 size={17} /></button>}
            </div></td>
          </tr>)}</tbody>
        </table></div> : <Empty icon={UsersRound} title="لا يوجد أعضاء" />}
        <Paging data={data} page={page} setPage={setPage} />
      </>}</ResourceBody>
    </section>
    {confirm && <Modal title="إزالة صلاحية الصيدلية" onClose={() => !pending && setConfirm(null)}>
      <p>ستزال صلاحية {confirm.name} في هذه الصيدلية.</p>
      {error && <Notice message={error} />}
      <div className="modal-actions"><button className="button button-secondary" onClick={() => setConfirm(null)} disabled={pending}>إلغاء</button>
        <button className="button button-danger" onClick={() => change(
          developer ? `${root}/${confirm.id}` : `${root}/${confirm.pivot.role === 'admin' ? 'manager' : 'staff'}/${confirm.id}`, 'DELETE',
        )} disabled={pending}>إزالة الصلاحية</button></div>
    </Modal>}
    </>}
  </>
}

const activityLabels = {
  assigned: 'تعيين الصلاحية', removed: 'إزالة الصلاحية', invited: 'إرسال دعوة',
  accepted: 'قبول الدعوة', suspended: 'إيقاف الحساب', enabled: 'إعادة التفعيل',
}

function TeamActivity({ endpoint, pharmacy }) {
  const [page, setPage] = useState(1)
  const resource = useResource(`${endpoint}?page=${page}`, pharmacy)
  return <section className="surface"><ResourceBody resource={resource}>{data => <>
    {data.data.length ? <div className="table-scroll"><table>
      <thead><tr><th>الإجراء</th><th>المسؤول</th><th>العضو</th><th>التاريخ</th></tr></thead>
      <tbody>{data.data.map(entry => <tr key={entry.id}>
        <td>{activityLabels[entry.action]}</td><td>{entry.actor_name || '—'}</td>
        <td>{entry.member_name || '—'}</td><td>{date(entry.created_at)}</td>
      </tr>)}</tbody>
    </table></div> : <Empty icon={UsersRound} title="لا توجد تغييرات مسجلة" />}
    <Paging data={data} page={page} setPage={setPage} />
  </>}</ResourceBody></section>
}
