import { useState } from 'react'
import { Cross, LogOut, Menu, Store, X } from 'lucide-react'
import { membershipRoles, roles } from '../model'
import { Select } from './ui'

export function Brand() {
  return <div className="brand"><span className="brand-mark"><Cross size={23} strokeWidth={2.5} /></span>
    <div><span className="brand-title">أجزخانة</span><span className="brand-caption">لوحة التحكم</span></div>
  </div>
}

export function Layout({ user, workspaceSections, accountSections, section, sectionHash, branches, branch, selectBranch, signOut, children }) {
  const [menuOpen, setMenuOpen] = useState(false)
  const firstLetter = user.name?.trim()?.[0] || 'أ'
  const label = branch?.pivot?.role ? membershipRoles[branch.pivot.role] : roles[user.role]

  function sectionLink(item) {
    const active = section.key === item.key
    return <a key={item.key} href={`#${sectionHash(item.key)}`}
      className={`nav-link ${active ? 'nav-active' : ''}`} aria-current={active ? 'page' : undefined}
      onClick={() => setMenuOpen(false)}>
      <item.icon size={21} /><span>{item.label}</span>
    </a>
  }

  return <div className="workspace">
    {menuOpen && <button className="drawer-backdrop" onClick={() => setMenuOpen(false)} aria-label="إغلاق القائمة" />}
    <aside className={`sidebar ${menuOpen ? 'sidebar-open' : ''}`}>
      <div className="sidebar-brand"><Brand /><button className="icon-button mobile-close" onClick={() => setMenuOpen(false)} aria-label="إغلاق القائمة"><X size={20} /></button></div>
      <nav aria-label="القائمة الرئيسية" className="menu">
        {workspaceSections.map(sectionLink)}
        {accountSections.length > 0 && <>
          <hr className="my-4 border-outline" />
          {accountSections.map(sectionLink)}
        </>}
      </nav>
      <div className="sidebar-foot">
        <button className="nav-link sign-out" onClick={signOut}><LogOut size={19} /><span>تسجيل الخروج</span></button>
      </div>
    </aside>
    <div className="workspace-body">
      <header className="app-header">
        <div className="header-start">
          <button className="icon-button menu-toggle" aria-label="فتح القائمة" onClick={() => setMenuOpen(true)}><Menu size={23} /></button>
          {branch ? <div className="header-branch">
            <span className="icon-box size-10"><Store size={19} aria-hidden="true" /></span>
            <div className="min-w-0">
              <span className="block truncate font-black" title={branch.name}>{branch.name}</span>
              <span className="block truncate text-xs font-semibold text-muted" title={branch.address}>{branch.address}</span>
            </div>
          </div> : <span className="header-section">{section.label}</span>}
        </div>
        <div className="header-end">
          {(branches.length > 1 || (!branch && branches.length === 1)) && <div className="branch-picker">
            <Select aria-label="اختر الصيدلية" value={branch?.id ?? ''} onChange={event => selectBranch(event.target.value)}>
              {!branch && <option value="" disabled>اختر الصيدلية</option>}
              {branches.map(item => <option value={item.id} key={item.id}>{item.name} · {item.address}</option>)}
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
