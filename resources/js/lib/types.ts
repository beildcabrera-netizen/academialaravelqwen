export interface Person {
  id: number;
  ci: string | null;
  first_name: string;
  last_name: string;
  phone: string | null;
  whatsapp_phone: string | null;
  birth_date: string | null;
  emergency_contact: string | null;
  gender: 'M' | 'F' | 'O' | null;
  address: string | null;
  photo_url: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface User {
  id: number;
  person_id: number;
  person?: Person;
  email: string;
  role: 'admin' | 'receptionist' | 'professor_with_access' | 'attendance_only';
  is_active: boolean;
  can_login: boolean;
  can_force_close_cash: boolean;
  can_approve_discounts: boolean;
  last_login_at: string | null;
  created_at: string;
  updated_at: string;
}

export interface Employee {
  id: number;
  person_id: number;
  person?: Person;
  user_id: number | null;
  user?: User;
  attendance_required: boolean;
  salary_type: 'none' | 'hourly' | 'daily' | 'weekly' | 'biweekly' | 'monthly';
  payment_basis: 'per_hour' | 'per_day' | 'fixed' | null;
  hourly_rate: number | null;
  fixed_salary: number | null;
  attendance_policy: 'hourly_professor' | 'fixed_staff' | null;
  hire_date: string;
  termination_date: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface Student {
  id: number;
  person_id: number;
  person?: Person;
  tutor_person_id: number | null;
  tutor_person?: Person | null;
  tutor_name: string | null;
  tutor_phone: string | null;
  enrollment_date: string;
  is_active: boolean;
  enrollments?: AcademicEnrollment[];
  payments?: AcademicPayment[];
  credit_adjustments?: CreditAdjustment[];
  attendances?: StudentAttendance[];
  seniority_months?: number;
  credit_balance?: number;
  created_at: string;
  updated_at: string;
}

export interface Card {
  id: number;
  person_id: number;
  person?: Person;
  barcode: string;
  barcode_type: 'ci' | 'generated';
  is_active: boolean;
  issued_at: string;
  created_at: string;
  updated_at: string;
}

export interface CashSession {
  id: number;
  user_id: number;
  user?: User;
  shift: 'morning' | 'afternoon' | 'night';
  opening_amount: number;
  closing_amount: number | null;
  status: 'open' | 'closed';
  opened_at: string;
  closed_at: string | null;
  discrepancy_amount: number | null;
  discrepancy_pending_review: boolean;
  force_closed_by: number | null;
  force_close_notes: string | null;
  movements?: CashMovement[];
  created_at: string;
  updated_at: string;
}

export interface CashMovement {
  id: number;
  cash_session_id: number;
  cash_session?: CashSession;
  type: 'withdrawal' | 'expense' | 'adjustment';
  module: 'academy' | 'store' | 'general';
  amount: number;
  description: string;
  reference_type: string | null;
  reference_id: number | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface StaffAttendance {
  id: number;
  employee_id: number;
  employee?: Employee;
  date: string;
  entry_time: string;
  exit_time: string | null;
  status: 'inside' | 'completed' | 'auto_closed' | 'paused';
  pause_started_at: string | null;
  pause_minutes: number;
  raw_hours: number | null;
  payable_hours: number | null;
  late_minutes: number;
  policy_applied: string | null;
  method: 'barcode' | 'manual';
  registered_by: number;
  registered_by_user?: User;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

export interface StudentAttendance {
  id: number;
  student_id: number;
  student?: Student;
  date: string;
  entry_time: string;
  schedule_window_start: string;
  schedule_window_end: string;
  minutes_late: number;
  is_within_window: boolean;
  method: 'barcode' | 'manual';
  registered_by: number;
  registered_by_user?: User;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

export interface TeacherSchedule {
  id: number;
  employee_id: number;
  employee?: Employee;
  day_of_week: number;
  start_time: string;
  end_time: string;
  group_id: number | null;
  group?: AcademicGroup | null;
  created_at: string;
  updated_at: string;
}

export interface ReminderMessage {
  id: number;
  type: 'birthday' | 'expiration' | 'promotion' | 'custom';
  name: string;
  message_template: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface Setting {
  id: number;
  key: string;
  value: string;
  group: string;
  description: string | null;
  created_at: string;
  updated_at: string;
}

export interface BackupLog {
  id: number;
  action: 'export' | 'import';
  file_name: string;
  file_size: number | null;
  notes: string | null;
  status: 'success' | 'failed';
  error_message: string | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface Expense {
  id: number;
  module: 'academy' | 'store';
  category: string;
  amount: number;
  description: string | null;
  receipt_number: string | null;
  cash_session_id: number;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface PayrollRecord {
  id: number;
  employee_id: number;
  employee?: Employee;
  period_start: string;
  period_end: string;
  raw_hours: number | null;
  payable_hours: number | null;
  hourly_rate_snapshot: number | null;
  fixed_salary_snapshot: number | null;
  suggested_amount: number;
  paid_amount: number;
  payment_method: 'cash' | 'transfer' | 'other' | null;
  status: 'draft' | 'approved' | 'paid';
  justification: string | null;
  notes: string | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface AcademicPlan {
  id: number;
  name: string;
  type: 'regular' | 'special';
  subtype: string | null;
  price: number;
  duration_days: number;
  description: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface AcademicGroup {
  id: number;
  name: string;
  professor_id: number | null;
  professor?: Employee | null;
  capacity: number;
  enrolled_count: number;
  start_time: string;
  end_time: string;
  days_of_week: string;
  tolerance_minutes: number;
  is_active: boolean;
  enrollments?: AcademicEnrollment[];
  created_at: string;
  updated_at: string;
}

export interface AcademicEnrollment {
  id: number;
  student_id: number;
  student?: Student;
  group_id: number;
  group?: AcademicGroup;
  plan_id: number;
  plan?: AcademicPlan;
  start_date: string;
  end_date: string;
  price_paid: number;
  status: 'active' | 'frozen' | 'completed' | 'cancelled';
  freezes?: AcademicFreeze[];
  created_at: string;
  updated_at: string;
}

export interface AcademicFreeze {
  id: number;
  enrollment_id: number;
  enrollment?: AcademicEnrollment;
  start_date: string;
  end_date: string | null;
  reason: string | null;
  is_retroactive: boolean;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface AcademicPayment {
  id: number;
  student_id: number;
  student?: Student;
  enrollment_id: number;
  enrollment?: AcademicEnrollment;
  cash_session_id: number;
  cash_session?: CashSession;
  amount: number;
  original_amount: number;
  discount_amount: number;
  payment_method: 'cash' | 'card' | 'transfer' | 'other';
  promotion_id: number | null;
  promotion?: AcademicPromotion | null;
  receipt_number: string;
  notes: string | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface AcademicPromotion {
  id: number;
  name: string;
  code: string | null;
  type: 'percentage' | 'fixed';
  value: number;
  applies_to: 'enrollment' | 'plan' | 'product';
  valid_from: string;
  valid_until: string;
  max_uses: number | null;
  current_uses: number;
  min_seniority_months: number | null;
  max_seniority_months: number | null;
  conditions: Record<string, unknown> | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface CreditAdjustment {
  id: number;
  student_id: number;
  student?: Student;
  amount: number;
  reason: string;
  applied_to_payment_id: number | null;
  applied_to_payment?: AcademicPayment | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface StoreCategory {
  id: number;
  name: string;
  description: string | null;
  sort_order: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface StoreProduct {
  id: number;
  code: string;
  name: string;
  category_id: number;
  category?: StoreCategory;
  description: string | null;
  sale_price: number;
  cost_price: number | null;
  stock: number;
  minimum_stock: number;
  image_url: string | null;
  has_variants: boolean;
  is_active: boolean;
  variants?: StoreProductVariant[];
  created_at: string;
  updated_at: string;
}

export interface StoreProductVariant {
  id: number;
  product_id: number;
  product?: StoreProduct;
  sku: string;
  name: string;
  attributes: Record<string, string> | null;
  sale_price: number;
  cost_price: number | null;
  stock: number;
  minimum_stock: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface StoreSale {
  id: number;
  cash_session_id: number;
  cash_session?: CashSession;
  ticket_number: string;
  subtotal: number;
  discount_amount: number;
  discount_type: 'percentage' | 'fixed' | null;
  discount_value: number | null;
  discount_authorized_by: number | null;
  discount_justification: string | null;
  total: number;
  payment_method: 'cash' | 'card' | 'transfer' | 'other';
  notes: string | null;
  registered_by: number;
  registered_by_user?: User;
  items?: StoreSaleItem[];
  created_at: string;
  updated_at: string;
}

export interface StoreSaleItem {
  id: number;
  sale_id: number;
  sale?: StoreSale;
  product_id: number;
  product?: StoreProduct;
  variant_id: number | null;
  variant?: StoreProductVariant | null;
  quantity: number;
  unit_price: number;
  discount_amount: number;
  total: number;
  created_at: string;
  updated_at: string;
}

export interface StoreSupplier {
  id: number;
  name: string;
  contact_person: string | null;
  phone: string | null;
  email: string | null;
  address: string | null;
  notes: string | null;
  is_active: boolean;
  purchase_orders?: StorePurchaseOrder[];
  created_at: string;
  updated_at: string;
}

export interface StorePurchaseOrder {
  id: number;
  supplier_id: number;
  supplier?: StoreSupplier;
  order_number: string;
  status: 'pending' | 'partially_received' | 'received' | 'cancelled';
  total_amount: number;
  expected_date: string | null;
  received_at: string | null;
  notes: string | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface StoreInventoryMovement {
  id: number;
  product_id: number;
  product?: StoreProduct;
  variant_id: number | null;
  variant?: StoreProductVariant | null;
  type: 'sale' | 'purchase' | 'adjustment' | 'return';
  quantity: number;
  previous_stock: number;
  new_stock: number;
  reason: string | null;
  reference_type: string | null;
  reference_id: number | null;
  registered_by: number;
  registered_by_user?: User;
  created_at: string;
  updated_at: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  message?: string;
}

export type UserRole = 'admin' | 'receptionist' | 'professor_with_access' | 'attendance_only';

export type PaymentMethod = 'cash' | 'card' | 'transfer' | 'other';

export type CashShift = 'morning' | 'afternoon' | 'night';

export const DAY_NAMES = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

export const SHIFT_LABELS: Record<CashShift, string> = {
  morning: 'Mañana',
  afternoon: 'Tarde',
  night: 'Noche',
};

export const ROLE_LABELS: Record<UserRole, string> = {
  admin: 'Administrador',
  receptionist: 'Recepcionista',
  professor_with_access: 'Profesor con Acceso',
  attendance_only: 'Solo Asistencia',
};

export function personName(person?: Person | null): string {
  if (!person) return '-';
  return `${person.first_name} ${person.last_name}`.trim() || '-';
}

export function employeeName(employee?: Employee | null): string {
  if (!employee) return '-';
  return personName(employee.person);
}
