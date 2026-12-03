export const roles = {
  owner: 'مالك صيدلية',
  pharmacy_staff: 'فريق الصيدلية',
  admin: 'مدير المنصة',
  developer: 'المطور',
  customer: 'العميل',
}

export const membershipRoles = { ...roles, admin: 'مدير الصيدلية' }

export const orderStatuses = {
  pending_confirmation: ['بانتظار التأكيد', 'warning'],
  accepted: ['تم القبول', 'blue'],
  preparing: ['جارٍ التجهيز', 'blue'],
  ready_for_pickup: ['تم التجهيز', 'success'],
  out_for_delivery: ['خرج للتوصيل', 'blue'],
  delivered: ['تم التوصيل', 'success'],
  completed: ['تم الاستلام', 'success'],
  rejected: ['مرفوض', 'danger'],
  expired: ['منتهي المهلة', 'neutral'],
}

export const orderActions = {
  accepted: 'قبول الطلب',
  rejected: 'رفض الطلب',
  preparing: 'بدء التجهيز',
  ready_for_pickup: 'تم التجهيز',
  completed: 'تأكيد استلام العميل من الفرع',
  out_for_delivery: 'خرج للتوصيل',
  delivered: 'تم التوصيل',
}

export const pharmacyStatuses = {
  active: ['نشطة', 'success'],
  pending: ['قيد المراجعة', 'warning'],
  suspended: ['موقوفة', 'danger'],
}

export const number = value => new Intl.NumberFormat('ar-EG').format(value)
export const money = value => new Intl.NumberFormat('ar-EG', {
  style: 'currency', currency: 'EGP',
}).format(Number(value))
export const date = value => new Intl.DateTimeFormat('ar-EG', {
  dateStyle: 'medium', timeStyle: 'short', timeZone: 'Africa/Cairo',
}).format(new Date(value))

export function catalogSubtitle(product) {
  return [
    product.package_quantity != null && product.package_unit
      ? `${Number(product.package_quantity)} ${product.package_unit}`
      : null,
    product.manufacturer,
  ].filter(Boolean).join(' · ')
}

export const total = response => response?.meta?.total ?? response?.total ?? 0
