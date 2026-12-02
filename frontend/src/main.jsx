import { StrictMode, useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'
import { Building2, ClipboardList, LayoutDashboard, LockKeyhole, Pill, ReceiptText, Settings2, UsersRound } from 'lucide-react'
import { api, endSession, errorMessage, request, signIn } from './api'
import { Brand, Layout } from './components/layout'
import { Field, Loading, Notice } from './components/ui'
import { Inventory } from './features/inventory'
import { Orders } from './features/orders'
import { Overview } from './features/overview'
import { PlatformPharmacies } from './features/platform'
import { PharmacyIdentityEditor, PharmacySettings } from './features/pharmacy-settings'
import { PharmacyTeam } from './features/team'
import { useResource } from './use-resource'
import './styles.css'

const navigation = {
  overview: { key: 'overview', label: 'نظرة عامة', icon: LayoutDashboard },
  inventory: { key: 'inventory', label: 'الأدوية والعروض', icon: Pill },
  orders: { key: 'orders', label: 'طلبات الصيدلية', icon: ClipboardList },
  team: { key: 'team', label: 'فريق الصيدلية', icon: UsersRound },
  platform: { key: 'platform', label: 'صيدليات المنصة', icon: Building2 },
  settings: { key: 'settings', label: 'إعدادات الصيدلية', icon: Settings2 },
  'customer-orders': { key: 'customer-orders', label: 'طلباتي', icon: ReceiptText },
}

function App() {
  const [session, setSession] = useState({ loading: true })
  const [logoutError, setLogoutError] = useState(null)

  useEffect(() => {
    const controller = new AbortController()
    api('/user', { signal: controller.signal })
      .then(({ user }) => {
        if (!controller.signal.aborted) setSession({ user })
      })
      .catch(error => {
        if (!controller.signal.aborted) setSession({ error: error.status === 401 ? null : errorMessage(error) })
      })
    return () => controller.abort()
  }, [])

  async function signOut() {
    try {
      await endSession()
      setSession({ user: null })
      setLogoutError(null)
      history.replaceState(null, '', location.pathname + location.search)
    } catch (error) {
      setLogoutError(errorMessage(error))
    }
  }

  if (session.loading) return <Loading />
  return session.user
    ? <Dashboard user={session.user} signOut={signOut} logoutError={logoutError}
      onRefresh={async () => { const { user } = await api('/user'); setSession({ user }) }} />
    : <Login onSignedIn={user => setSession({ user })} initialError={session.error} />
}

function Login({ onSignedIn, initialError }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState(initialError)
  const [working, setWorking] = useState(false)
  const [recovery, setRecovery] = useState(false)
  const [sent, setSent] = useState(false)

  async function submit(event) {
    event.preventDefault()
    setWorking(true)
    setError(null)
    try {
      if (recovery) {
        await request('/sanctum/csrf-cookie')
        await api('/forgot-password', { method: 'POST', body: { email: email.trim() } })
        setSent(true)
      } else {
        onSignedIn(await signIn(email.trim().toLowerCase(), password))
      }
    } catch (failure) {
      setError(failure.status === 422 ? 'تحقق من البريد الإلكتروني وكلمة المرور.' : errorMessage(failure))
    } finally {
      setWorking(false)
    }
  }

  return <main className="login-page">
    <div className="login-photo" aria-hidden="true" />
    <section className="login-content">
      <Brand />
      <div className="login-form">
        <div><span className="icon-box mb-4 size-13"><LockKeyhole size={23} /></span>
          <h1 className="text-3xl font-black">{recovery ? 'استعادة كلمة المرور' : 'تسجيل الدخول'}</h1>
        </div>
        <form onSubmit={submit} className="space-y-4">
          <Field label="البريد الإلكتروني"><input dir="ltr" type="email" autoComplete="username" required value={email} onChange={event => setEmail(event.target.value)} placeholder="name@example.com" /></Field>
          {!recovery && <Field label="كلمة المرور"><input dir="ltr" type="password" autoComplete="current-password" required value={password} onChange={event => setPassword(event.target.value)} /></Field>}
          {error && <Notice message={error} />}
          {recovery && sent && <p role="status">إذا كان البريد مرتبطًا بحساب نشط، فسيصلك رابط الاستعادة.</p>}
          <button className="button button-primary w-full" disabled={working}>{working ? 'جارٍ الإرسال…' : recovery ? 'إرسال رابط الاستعادة' : 'دخول'}</button>
          <button type="button" className="button button-plain w-full" disabled={working} onClick={() => {
            setRecovery(!recovery)
            setPassword('')
            setError(null)
            setSent(false)
          }}>{recovery ? 'العودة إلى تسجيل الدخول' : 'نسيت كلمة المرور؟'}</button>
        </form>
      </div>
    </section>
  </main>
}

function Dashboard({ user, signOut, logoutError, onRefresh }) {
  const [branchId, setBranchId] = useState(null)
  const [requested, setRequested] = useState(() => location.hash.slice(1))
  const [registeringBranch, setRegisteringBranch] = useState(false)
  const developer = user.role === 'developer'
  const assigned = useResource(developer ? null : '/my-pharmacies')
  const branches = assigned.data?.data ?? []
  const branch = branches.find(item => item.id === branchId)
    ?? branches.find(item => item.status === 'active') ?? branches[0]
  const canRegisterBranch = user.role === 'owner' || branches.some(item => item.pivot?.role === 'owner')

  useEffect(() => {
    function onHashChange() { setRequested(location.hash.slice(1)) }
    window.addEventListener('hashchange', onHashChange)
    return () => window.removeEventListener('hashchange', onHashChange)
  }, [])

  const sections = [
    navigation.overview,
    ...(branch?.status === 'active' ? [navigation.inventory, navigation.orders] : []),
    ...(branch?.pivot?.role === 'owner' ? [navigation.team] : []),
    ...(branch?.pivot?.role ? [navigation.settings] : []),
    ...(developer || user.role === 'admin' ? [navigation.platform] : []),
    ...(user.role === 'customer' ? [navigation['customer-orders']] : []),
  ]
  const section = sections.find(item => item.key === requested) ?? navigation.overview

  function navigate(key) {
    setRequested(key)
    location.hash = key
  }

  const pages = {
    overview: <Overview key={branch?.id} user={user} branch={branch} sections={sections} navigate={navigate}
      refreshBranches={assigned.refresh} onRegister={canRegisterBranch ? () => setRegisteringBranch(true) : undefined} />,
    inventory: <Inventory key={branch?.id} pharmacy={branch?.id} />,
    orders: <Orders key={branch?.id} pharmacy={branch?.id} />,
    team: <PharmacyTeam key={branch?.id} pharmacy={branch?.id} />,
    settings: <PharmacySettings key={branch?.id} pharmacy={branch?.id} owner={branch?.pivot?.role === 'owner'}
      onIdentitySaved={assigned.refresh} />,
    platform: <PlatformPharmacies developer={developer} />,
    'customer-orders': <Orders customer />,
  }
  return <Layout user={user} sections={sections} section={section} selectSection={navigate}
    branches={branches} branch={branch} selectBranch={setBranchId} signOut={signOut}>
    {logoutError && <Notice message={logoutError} />}
    {!user.email_verified_at && section.key === 'overview' && <EmailVerification onRefresh={onRefresh} />}
    {assigned.error && <Notice message={errorMessage(assigned.error)} onRetry={assigned.refresh} />}
    {assigned.busy ? <Loading /> : pages[section.key]}
    {registeringBranch && <PharmacyIdentityEditor onClose={() => setRegisteringBranch(false)} onSaved={created => {
      setRegisteringBranch(false)
      setBranchId(created.id)
      assigned.refresh()
      navigate('settings')
    }} />}
  </Layout>
}

function EmailVerification({ onRefresh }) {
  const [status, setStatus] = useState('')
  const [error, setError] = useState(null)
  const [working, setWorking] = useState(false)

  async function run(send) {
    setWorking(true)
    setError(null)
    try {
      if (send) {
        await api('/email/verification-notification', { method: 'POST' })
        setStatus('أرسلنا رابط التأكيد إلى بريدك الإلكتروني.')
      } else {
        await onRefresh()
        setStatus('افتح رابط التأكيد في بريدك الإلكتروني ثم حدّث الحالة.')
      }
    } catch (failure) {
      setError(errorMessage(failure))
    } finally {
      setWorking(false)
    }
  }

  return <section className="surface mb-4 flex flex-wrap items-center gap-2 p-3">
    <p className="font-bold">تأكيد البريد الإلكتروني</p>
    <button className="button button-secondary" disabled={working} onClick={() => run(true)}>إرسال رابط التأكيد</button>
    <button className="button button-plain" disabled={working} onClick={() => run(false)}>تحديث الحالة</button>
    {error && <Notice message={error} />}
    {status && <p role="status" className="w-full text-sm text-muted">{status}</p>}
  </section>
}

createRoot(document.getElementById('root')).render(<StrictMode><App /></StrictMode>)
