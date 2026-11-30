import { StrictMode, useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'
import { Building2, ClipboardList, LayoutDashboard, LockKeyhole, Pill, ReceiptText, UsersRound } from 'lucide-react'
import { api, endSession, errorMessage, signIn } from './api'
import { Brand, Layout } from './components/layout'
import { Field, Loading, Notice } from './components/ui'
import { Inventory } from './features/inventory'
import { Orders } from './features/orders'
import { Overview } from './features/overview'
import { PlatformPharmacies } from './features/platform'
import { PharmacyTeam } from './features/team'
import { useResource } from './use-resource'
import './styles.css'

const navigation = {
  overview: { key: 'overview', label: 'نظرة عامة', icon: LayoutDashboard },
  inventory: { key: 'inventory', label: 'الأدوية والعروض', icon: Pill },
  orders: { key: 'orders', label: 'طلبات الصيدلية', icon: ClipboardList },
  team: { key: 'team', label: 'فريق الصيدلية', icon: UsersRound },
  platform: { key: 'platform', label: 'صيدليات المنصة', icon: Building2 },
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
    ? <Dashboard user={session.user} signOut={signOut} logoutError={logoutError} />
    : <Login onSignedIn={user => setSession({ user })} initialError={session.error} />
}

function Login({ onSignedIn, initialError }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState(initialError)
  const [working, setWorking] = useState(false)

  async function submit(event) {
    event.preventDefault()
    setWorking(true)
    setError(null)
    try {
      onSignedIn(await signIn(email.trim().toLowerCase(), password))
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
          <h1 className="text-3xl font-black">تسجيل الدخول</h1>
          <p className="mt-2 text-muted">سجّل الدخول إلى حسابك في أجزخانة.</p>
        </div>
        <form onSubmit={submit} className="space-y-4">
          <Field label="البريد الإلكتروني"><input dir="ltr" type="email" autoComplete="username" required value={email} onChange={event => setEmail(event.target.value)} placeholder="name@example.com" /></Field>
          <Field label="كلمة المرور"><input dir="ltr" type="password" autoComplete="current-password" required value={password} onChange={event => setPassword(event.target.value)} /></Field>
          {error && <Notice message={error} />}
          <button className="button button-primary w-full" disabled={working}>{working ? 'جارٍ تسجيل الدخول…' : 'دخول'}</button>
        </form>
      </div>
    </section>
  </main>
}

function Dashboard({ user, signOut, logoutError }) {
  const [branchId, setBranchId] = useState(null)
  const [requested, setRequested] = useState(() => location.hash.slice(1))
  const developer = user.role === 'developer'
  const assigned = useResource(developer ? null : '/my-pharmacies')
  const branches = assigned.data?.data ?? []
  const branch = branches.find(item => item.id === branchId)
    ?? branches.find(item => item.status === 'active') ?? branches[0]

  useEffect(() => {
    function onHashChange() { setRequested(location.hash.slice(1)) }
    window.addEventListener('hashchange', onHashChange)
    return () => window.removeEventListener('hashchange', onHashChange)
  }, [])

  const sections = [
    navigation.overview,
    ...(branch?.status === 'active' ? [navigation.inventory, navigation.orders] : []),
    ...(branch?.pivot?.role === 'owner' ? [navigation.team] : []),
    ...(developer || user.role === 'admin' ? [navigation.platform] : []),
    ...(user.role === 'customer' ? [navigation['customer-orders']] : []),
  ]
  const section = sections.find(item => item.key === requested) ?? navigation.overview

  function navigate(key) {
    setRequested(key)
    location.hash = key
  }

  const pages = {
    overview: <Overview key={branch?.id} user={user} branch={branch} sections={sections} navigate={navigate} refreshBranches={assigned.refresh} />,
    inventory: <Inventory key={branch?.id} pharmacy={branch?.id} />,
    orders: <Orders key={branch?.id} pharmacy={branch?.id} />,
    team: <PharmacyTeam key={branch?.id} pharmacy={branch?.id} />,
    platform: <PlatformPharmacies developer={developer} />,
    'customer-orders': <Orders customer />,
  }
  return <Layout user={user} sections={sections} section={section} selectSection={navigate}
    branches={branches} branch={branch} selectBranch={setBranchId} signOut={signOut}>
    {logoutError && <Notice message={logoutError} />}
    {assigned.error && <Notice message={errorMessage(assigned.error)} onRetry={assigned.refresh} />}
    {assigned.busy ? <Loading /> : pages[section.key]}
  </Layout>
}

createRoot(document.getElementById('root')).render(<StrictMode><App /></StrictMode>)
