import { useState } from 'react'
import { Cross, LogOut, Menu, Store, X } from 'lucide-react'
import { membershipRoles, roles } from '../model'
import { Select } from './ui'

export function Brand() {
  return <div className="brand"><span className="brand-mark"><Cross size={23} strokeWidth={2.5} /></span>
    <div><span className="brand-title">أجزخانة</span><span className="brand-caption">لوحة التحكم</span></div>
  </div>
}

export function Layout({ user, sections, section, selectSection, branches, branch, selectBranch, signOut, children }) {
  const [menuOpen, setMenuOpen] = useState(false)
  const firstLetter = user.name?.trim()?.[0] || 'أ'
  const label = branch?.pivot?.role && !['platform', 'customer-orders'].includes(section.key)
    ? membershipRoles[branch.pivot.role] : roles[user.role]
  return <div className="workspace">
    {menuOpen && <button className="drawer-backdrop" onClick={() => setMenuOpen(false)} aria-label="إغلاق القائمة" />}
    <aside className={`sidebar ${menuOpen ? 'sidebar-open' : ''}`}>
      <div className="sidebar-brand"><Brand /><button className="icon-button mobile-close" onClick={() => setMenuOpen(false)} aria-label="إغلاق القائمة"><X size={20} /></button></div>
      <nav aria-label="القائمة الرئيسية" className="menu">
        {sections.map(item => <button key={item.key}
          className={`nav-link ${section.key === item.key ? 'nav-active' : ''}`}
          aria-current={section.key === item.key ? 'page' : undefined}
          onClick={() => { selectSection(item.key); setMenuOpen(false) }}>
          <item.icon size={21} /><span>{item.label}</span>
        </button>)}
      </nav>
      <div className="sidebar-foot">
        <button className="nav-link sign-out" onClick={signOut}><LogOut size={19} /><span>تسجيل الخروج</span></button>
      </div>
    </aside>
    <div className="workspace-body">
      <header className="app-header">
        <div className="header-start">
          <button className="icon-button menu-toggle" aria-label="فتح القائمة" onClick={() => setMenuOpen(true)}><Menu size={23} /></button>
          <span className="header-section">{section.label}</span>
        </div>
        <div className="header-end">
          {branches.length > 0 && <div className="branch-picker"><Store size={16} aria-hidden="true" />
            <Select aria-label="اختر الصيدلية" value={branch?.id ?? ''} onChange={event => selectBranch(Number(event.target.value))}>
              {branches.map(item => <option value={item.id} key={item.id}>{item.name}</option>)}
            </Select>
          </div>}
          <div className="header-user"><span className="avatar">{firstLetter}</span>
            <div className="header-user-text"><span>{user.name}</span><small>{label || user.role}</small></div>
          </div>
        </div>
      </header>
      <main className="page-content">{children}</main>
    </div>
  </div>
}
