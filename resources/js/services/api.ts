import axios, { AxiosError, InternalAxiosRequestConfig } from 'axios';
import type { ApiResponse, PaginatedResponse } from '../lib/types';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  withCredentials: true,
  withXSRFToken: true,
});

api.interceptors.request.use((config: InternalAxiosRequestConfig) => {
  const token = localStorage.getItem('token');
  if (token && config.headers) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError<ApiResponse<unknown>>) => {
    if (error.response) {
      const { status, data } = error.response;
      const message = data?.message || 'Error del servidor';

      switch (status) {
        case 401:
          localStorage.removeItem('token');
          window.location.href = '/login';
          break;
        case 403:
          console.error('Acceso denegado:', message);
          break;
        case 404:
          console.error('Recurso no encontrado:', message);
          break;
        case 422:
          console.error('Error de validación:', message);
          break;
        case 429:
          console.error('Demasiadas peticiones:', message);
          break;
        case 500:
          console.error('Error del servidor:', message);
          break;
      }
    } else if (error.request) {
      console.error('Sin respuesta del servidor. Verifique su conexión.');
    }
    return Promise.reject(error);
  }
);

export async function login(email: string, password: string) {
  const { data } = await api.post<ApiResponse<{ user: import('../lib/types').User; token: string }>>('/login', { email, password });
  if (data.data.token) {
    localStorage.setItem('token', data.data.token);
  }
  return data.data;
}

export async function logout() {
  await api.post('/logout');
  localStorage.removeItem('token');
}

export async function getUser() {
  const { data } = await api.get<ApiResponse<import('../lib/types').User>>('/user');
  return data.data;
}

function extractPaginated<T>(data: ApiResponse<PaginatedResponse<T>>): PaginatedResponse<T> {
  return data.data;
}

function extractData<T>(data: ApiResponse<T>): T {
  return data.data;
}

export const cashApi = {
  open: (payload: { opening_amount: number; shift: string }) =>
    api.post<ApiResponse<import('../lib/types').CashSession>>('/cash-sessions', payload).then(d => extractData(d.data)),
  close: (id: number, payload: { closing_amount: number }) =>
    api.post<ApiResponse<import('../lib/types').CashSession>>(`/cash-sessions/${id}/close`, payload).then(d => extractData(d.data)),
  forceClose: (id: number, payload: { closing_amount: number; force_close_notes: string }) =>
    api.post<ApiResponse<import('../lib/types').CashSession>>(`/cash-sessions/${id}/force-close`, payload).then(d => extractData(d.data)),
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').CashSession>>>('/cash-sessions', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').CashSession>>(`/cash-sessions/${id}`).then(d => extractData(d.data)),
  getMovements: (id: number) =>
    api.get<ApiResponse<import('../lib/types').CashMovement[]>>(`/cash-sessions/${id}/movements`).then(d => extractData(d.data)),
  addMovement: (id: number, payload: { type: string; module: string; amount: number; description: string }) =>
    api.post<ApiResponse<import('../lib/types').CashMovement>>(`/cash-sessions/${id}/movements`, payload).then(d => extractData(d.data)),
};

export const studentsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').Student>>>('/students', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').Student>>(`/students/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').Student>>('/students', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').Student>>(`/students/${id}`, payload).then(d => extractData(d.data)),
  suspend: (id: number) =>
    api.post<ApiResponse<import('../lib/types').Student>>(`/students/${id}/suspend`).then(d => extractData(d.data)),
  reactivate: (id: number) =>
    api.post<ApiResponse<import('../lib/types').Student>>(`/students/${id}/reactivate`).then(d => extractData(d.data)),
};

export const plansApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicPlan>>>('/plans', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').AcademicPlan>>(`/plans/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').AcademicPlan>>('/plans', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').AcademicPlan>>(`/plans/${id}`, payload).then(d => extractData(d.data)),
  remove: (id: number) =>
    api.delete(`/plans/${id}`),
};

export const groupsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicGroup>>>('/groups', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').AcademicGroup>>(`/groups/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').AcademicGroup>>('/groups', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').AcademicGroup>>(`/groups/${id}`, payload).then(d => extractData(d.data)),
  remove: (id: number) =>
    api.delete(`/groups/${id}`),
};

export const enrollmentsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicEnrollment>>>('/enrollments', { params }).then(d => extractPaginated(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').AcademicEnrollment>>('/enrollments', payload).then(d => extractData(d.data)),
  freeze: (id: number, payload: { start_date: string; end_date?: string; reason: string; is_retroactive: boolean }) =>
    api.post<ApiResponse<import('../lib/types').AcademicEnrollment>>(`/enrollments/${id}/freeze`, payload).then(d => extractData(d.data)),
  transfer: (id: number, payload: { new_group_id: number }) =>
    api.post<ApiResponse<import('../lib/types').AcademicEnrollment>>(`/enrollments/${id}/transfer`, payload).then(d => extractData(d.data)),
};

export const enrollmentWizardApi = {
  getSteps: () =>
    api.get<ApiResponse<unknown>>('/enrollment-wizard/steps').then(d => extractData(d.data)),
  getPlans: () =>
    api.get<ApiResponse<import('../lib/types').AcademicPlan[]>>('/enrollment-wizard/plans').then(d => extractData(d.data)),
  getAvailableGroups: (planId: number) =>
    api.get<ApiResponse<import('../lib/types').AcademicGroup[]>>(`/enrollment-wizard/plans/${planId}/groups`).then(d => extractData(d.data)),
  validate: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<{ valid: boolean; errors?: string[] }>>('/enrollment-wizard/validate', payload).then(d => extractData(d.data)),
  complete: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<{ enrollment_id: number; card_id: number }>>('/enrollment-wizard/complete', payload).then(d => extractData(d.data)),
};

export const attendanceApi = {
  scan: (barcode: string) =>
    api.post<ApiResponse<{ type: 'student' | 'employee'; record: import('../lib/types').StudentAttendance | import('../lib/types').StaffAttendance; message: string }>>('/attendance/scan', { barcode }).then(d => extractData(d.data)),
  bulkClose: (groupId: number) =>
    api.post<ApiResponse<{ closed: number }>>(`/attendance/bulk-close/${groupId}`).then(d => extractData(d.data)),
  studentHistory: (studentId: number, params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StudentAttendance>>>(`/attendance/student/${studentId}`, { params }).then(d => extractPaginated(d.data)),
  groupReport: (groupId: number, params?: Record<string, string | number>) =>
    api.get<ApiResponse<unknown>>(`/attendance/group/${groupId}/report`, { params }).then(d => extractData(d.data)),
  pending: () =>
    api.get<ApiResponse<import('../lib/types').AcademicGroup[]>>('/attendance/pending').then(d => extractData(d.data)),
};

export const staffAttendanceApi = {
  checkIn: (payload: { employee_id: number; method?: string }) =>
    api.post<ApiResponse<import('../lib/types').StaffAttendance>>('/staff-attendance/check-in', payload).then(d => extractData(d.data)),
  checkOut: (payload: { employee_id: number }) =>
    api.post<ApiResponse<import('../lib/types').StaffAttendance>>('/staff-attendance/check-out', payload).then(d => extractData(d.data)),
  pause: (payload: { employee_id: number }) =>
    api.post<ApiResponse<import('../lib/types').StaffAttendance>>('/staff-attendance/pause', payload).then(d => extractData(d.data)),
  resume: (payload: { employee_id: number }) =>
    api.post<ApiResponse<import('../lib/types').StaffAttendance>>('/staff-attendance/resume', payload).then(d => extractData(d.data)),
  activeStatus: (employeeId: number) =>
    api.get<ApiResponse<import('../lib/types').StaffAttendance>>('/staff-attendance/active-status', { params: { employee_id: employeeId } }).then(d => extractData(d.data)),
  massCheckout: () =>
    api.post<ApiResponse<{ closed: number }>>('/staff-attendance/mass-checkout').then(d => extractData(d.data)),
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StaffAttendance>>>('/staff-attendance', { params }).then(d => extractPaginated(d.data)),
};

export const paymentsApi = {
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').AcademicPayment>>('/payments', payload).then(d => extractData(d.data)),
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicPayment>>>('/payments', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').AcademicPayment>>(`/payments/${id}`).then(d => extractData(d.data)),
  getReceipt: (id: number) =>
    api.get(`/payments/${id}/receipt`, { responseType: 'blob' }),
  getStudentPayments: (studentId: number, params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicPayment>>>(`/students/${studentId}/payments`, { params }).then(d => extractPaginated(d.data)),
  applyPromotion: (id: number, payload: { promotion_id: number }) =>
    api.post<ApiResponse<import('../lib/types').AcademicPayment>>(`/payments/${id}/promotion`, payload).then(d => extractData(d.data)),
  overdue: () =>
    api.get<ApiResponse<import('../lib/types').AcademicPayment[]>>('/payments/overdue').then(d => extractData(d.data)),
};

export const creditAdjustmentsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').CreditAdjustment>>>('/credit-adjustments', { params }).then(d => extractPaginated(d.data)),
  create: (payload: { student_id: number; amount: number; reason: string }) =>
    api.post<ApiResponse<import('../lib/types').CreditAdjustment>>('/credit-adjustments', payload).then(d => extractData(d.data)),
  getBalance: (studentId: number) =>
    api.get<ApiResponse<{ balance: number }>>(`/students/${studentId}/credit-balance`).then(d => extractData(d.data)),
};

export const productsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StoreProduct>>>('/products', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').StoreProduct>>(`/products/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreProduct>>('/products', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').StoreProduct>>(`/products/${id}`, payload).then(d => extractData(d.data)),
  remove: (id: number) =>
    api.delete(`/products/${id}`),
  addVariant: (id: number, payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreProductVariant>>(`/products/${id}/variants`, payload).then(d => extractData(d.data)),
  adjustStock: (payload: { product_id: number; variant_id?: number; quantity: number; reason: string }) =>
    api.post<ApiResponse<import('../lib/types').StoreInventoryMovement>>('/products/adjust-stock', payload).then(d => extractData(d.data)),
  lowStock: () =>
    api.get<ApiResponse<import('../lib/types').StoreProduct[]>>('/products/low-stock').then(d => extractData(d.data)),
};

export const categoriesApi = {
  list: () =>
    api.get<ApiResponse<import('../lib/types').StoreCategory[]>>('/products/categories').then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreCategory>>('/products/categories', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').StoreCategory>>(`/products/categories/${id}`, payload).then(d => extractData(d.data)),
  remove: (id: number) =>
    api.delete(`/products/categories/${id}`),
};

export const suppliersApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StoreSupplier>>>('/products/suppliers', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').StoreSupplier>>(`/suppliers/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreSupplier>>('/suppliers', payload).then(d => extractData(d.data)),
};

export const purchaseOrdersApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StorePurchaseOrder>>>('/purchase-orders', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').StorePurchaseOrder>>(`/purchase-orders/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StorePurchaseOrder>>('/purchase-orders', payload).then(d => extractData(d.data)),
  receive: (id: number) =>
    api.post<ApiResponse<import('../lib/types').StorePurchaseOrder>>(`/purchase-orders/${id}/receive`).then(d => extractData(d.data)),
  cancel: (id: number) =>
    api.put<ApiResponse<import('../lib/types').StorePurchaseOrder>>(`/purchase-orders/${id}/cancel`).then(d => extractData(d.data)),
};

export const inventoryApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StoreInventoryMovement>>>('/inventory', { params }).then(d => extractPaginated(d.data)),
  adjust: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreInventoryMovement>>('/inventory/adjust', payload).then(d => extractData(d.data)),
  stockValue: () =>
    api.get<ApiResponse<{ total_cost: number; total_retail: number }>>('/inventory/stock-value').then(d => extractData(d.data)),
  stockByCategory: () =>
    api.get<ApiResponse<Array<{ category: string; count: number; total_stock: number }>>>('/inventory/stock-by-category').then(d => extractData(d.data)),
};

export const salesApi = {
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').StoreSale>>('/sales', payload).then(d => extractData(d.data)),
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StoreSale>>>('/sales', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').StoreSale>>(`/sales/${id}`).then(d => extractData(d.data)),
  getTicket: (id: number) =>
    api.get(`/sales/${id}/ticket`, { responseType: 'blob' }),
  void: (id: number) =>
    api.post<ApiResponse<import('../lib/types').StoreSale>>(`/sales/${id}/void`).then(d => extractData(d.data)),
};

export const employeesApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').Employee>>>('/employees', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').Employee>>(`/employees/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').Employee>>('/employees', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').Employee>>(`/employees/${id}`, payload).then(d => extractData(d.data)),
  updatePermissions: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').Employee>>(`/employees/${id}/permissions`, payload).then(d => extractData(d.data)),
};

export const schedulesApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').TeacherSchedule>>>('/schedules', { params }).then(d => extractPaginated(d.data)),
  get: (id: number) =>
    api.get<ApiResponse<import('../lib/types').TeacherSchedule>>(`/schedules/${id}`).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').TeacherSchedule>>('/schedules', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').TeacherSchedule>>(`/schedules/${id}`, payload).then(d => extractData(d.data)),
  students: (id: number) =>
    api.get<ApiResponse<import('../lib/types').Student[]>>(`/schedules/${id}/students`).then(d => extractData(d.data)),
  updateStatus: (id: number, payload: { status: string }) =>
    api.put<ApiResponse<import('../lib/types').AcademicGroup>>(`/schedules/${id}/status`, payload).then(d => extractData(d.data)),
  createTeacherBlock: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').TeacherSchedule>>('/teacher-blocks', payload).then(d => extractData(d.data)),
  updateTeacherBlock: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').TeacherSchedule>>(`/teacher-blocks/${id}`, payload).then(d => extractData(d.data)),
  deleteTeacherBlock: (id: number) =>
    api.delete(`/teacher-blocks/${id}`),
  teacherBlocks: (employeeId: number) =>
    api.get<ApiResponse<import('../lib/types').TeacherSchedule[]>>(`/employees/${employeeId}/teacher-blocks`).then(d => extractData(d.data)),
  continuousShifts: (employeeId: number) =>
    api.get<ApiResponse<Array<{ start: string; end: string; groups: Array<{ group_id: number; group_name: string }> }>>>(`/employees/${employeeId}/continuous-shifts`).then(d => extractData(d.data)),
};

export const payrollApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').PayrollRecord>>>('/payroll', { params }).then(d => extractPaginated(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').PayrollRecord>>('/payroll', payload).then(d => extractData(d.data)),
  approve: (id: number) =>
    api.post<ApiResponse<import('../lib/types').PayrollRecord>>(`/payroll/${id}/approve`).then(d => extractData(d.data)),
};

export const promotionsApi = {
  list: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').AcademicPromotion>>>('/promotions', { params }).then(d => extractPaginated(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').AcademicPromotion>>('/promotions', payload).then(d => extractData(d.data)),
  update: (id: number, payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').AcademicPromotion>>(`/promotions/${id}`, payload).then(d => extractData(d.data)),
  remove: (id: number) =>
    api.delete(`/promotions/${id}`),
  validate: (id: number, context: { student_id?: number; enrollment_count?: number; bring_friend?: boolean }) =>
    api.post<ApiResponse<{ valid: boolean; errors: string[] }>>(`/promotions/${id}/validate`, context).then(d => extractData(d.data)),
  apply: (id: number, context: { student_id?: number; enrollment_count?: number; bring_friend?: boolean }) =>
    api.post<ApiResponse<{ discount_amount: number; discount_percentage: number }>>(`/promotions/${id}/apply`, context).then(d => extractData(d.data)),
};

export const backupApi = {
  exportBackup: (notes?: string) =>
    api.post<ApiResponse<import('../lib/types').BackupLog>>('/backups', { notes }).then(d => extractData(d.data)),
  importBackup: (file: File, notes?: string) => {
    const formData = new FormData();
    formData.append('file', file);
    if (notes) formData.append('notes', notes);
    return api.post<ApiResponse<import('../lib/types').BackupLog>>('/backups/import', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    }).then(d => extractData(d.data));
  },
  restore: (id: number) =>
    api.post<ApiResponse<{ message: string }>>(`/backups/${id}/restore`).then(d => extractData(d.data)),
  logs: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').BackupLog>>>('/backups', { params }).then(d => extractPaginated(d.data)),
};

export const expensesApi = {
  list: (params: { module: string; category?: string; start_date?: string; end_date?: string }) =>
    api.get<ApiResponse<import('../lib/types').Expense[]>>('/expenses', { params }).then(d => extractData(d.data)),
  create: (payload: Record<string, unknown>) =>
    api.post<ApiResponse<import('../lib/types').Expense>>('/expenses', payload).then(d => extractData(d.data)),
  summary: (params: { module: string; start_date?: string; end_date?: string }) =>
    api.get<ApiResponse<Record<string, number>>>('/expenses/summary', { params }).then(d => extractData(d.data)),
};

export const dashboardApi = {
  stats: () =>
    api.get<ApiResponse<{
      academy: { 
        today_classes: number; 
        pending_attendance: number; 
        total_students: number; 
        monthly_payments: number; 
        pending_enrollments: number;
        new_students_this_month: number;
        payments_today: number;
        active_groups: number;
        attendance_today: number;
      };
      store: { 
        daily_sales: number; 
        weekly_sales: number; 
        monthly_sales: number; 
        low_stock_products: number;
        daily_sales_count: number;
        weekly_sales_count: number;
        monthly_sales_count: number;
        sales_yesterday: number;
        sales_last_week: number;
        sales_last_month: number;
        total_products: number;
        out_of_stock_products: number;
      };
      cash: { 
        has_open_session: boolean; 
        open_session: import('../lib/types').CashSession | null;
        cash_today: number;
        cash_sessions_today: number;
      };
      kpi_trends: {
        sales_growth_daily: number;
        sales_growth_weekly: number;
        sales_growth_monthly: number;
        payments_growth_daily: number;
        payments_growth_monthly: number;
        students_growth_monthly: number;
      };
    }>>('/dashboard').then(d => extractData(d.data)),
  birthdays: () =>
    api.get<ApiResponse<Array<{ student: import('../lib/types').Student; age: number; days_until: number }>>>('/dashboard/birthdays').then(d => extractData(d.data)),
  expirations: () =>
    api.get<ApiResponse<Array<{ student: import('../lib/types').Student; enrollment: import('../lib/types').AcademicEnrollment; days_remaining: number; has_pending_payment: boolean; last_payment_date?: string }>>>('/dashboard/expirations').then(d => extractData(d.data)),
  pendingPayments: () =>
    api.get<ApiResponse<Array<{ 
      student: import('../lib/types').Student; 
      enrollment: import('../lib/types').AcademicEnrollment; 
      group: import('../lib/types').AcademicGroup;
      plan: import('../lib/types').AcademicPlan;
      pending_amount: number;
      pending_count: number;
      oldest_pending_date?: string;
      days_overdue: number;
      whatsapp_phone?: string;
    }>>>('/dashboard/pending-payments').then(d => extractData(d.data)),
  employeesInside: () =>
    api.get<ApiResponse<Array<{ employee: import('../lib/types').Employee; checked_in_at: string; hours_inside: number }>>>('/dashboard/employees-inside').then(d => extractData(d.data)),
  pendingDiscrepancies: () =>
    api.get<ApiResponse<Array<{ cash_session_id: number; expected: number; actual: number; difference: number }>>>('/dashboard/pending-discrepancies').then(d => extractData(d.data)),
  forceClosedSessions: () =>
    api.get<ApiResponse<Array<import('../lib/types').CashSession>>>('/dashboard/force-closed-sessions').then(d => extractData(d.data)),
  whatsapp: (payload: { type: string; phone: string; params: Record<string, string> }) =>
    api.post<ApiResponse<{ url: string }>>('/dashboard/whatsapp-url', payload).then(d => extractData(d.data)),
};

export const settingsApi = {
  list: (group?: string) =>
    api.get<ApiResponse<import('../lib/types').Setting[]>>('/settings', { params: group ? { group } : undefined }).then(d => extractData(d.data)),
  update: (payload: Array<{ key: string; value: string }>) =>
    api.put<ApiResponse<{ updated: number }>>('/settings', { settings: payload }).then(d => extractData(d.data)),
};

export const profileApi = {
  get: () =>
    api.get<ApiResponse<import('../lib/types').User>>('/profile').then(d => extractData(d.data)),
  update: (payload: Record<string, unknown>) =>
    api.put<ApiResponse<import('../lib/types').User>>('/profile', payload).then(d => extractData(d.data)),
  changePassword: (payload: { current_password: string; password: string; password_confirmation: string }) =>
    api.post<ApiResponse<{ message: string }>>('/profile/change-password', payload).then(d => extractData(d.data)),
  attendance: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<PaginatedResponse<import('../lib/types').StaffAttendance>>>('/profile/attendance', { params }).then(d => extractPaginated(d.data)),
  schedules: () =>
    api.get<ApiResponse<import('../lib/types').TeacherSchedule[]>>('/profile/schedules').then(d => extractData(d.data)),
};

export const accessApi = {
  validate: (barcode: string) =>
    api.post<ApiResponse<{ type: 'student' | 'employee'; record_id: number; name: string; status: string; message: string }>>('/access/validate', { barcode }).then(d => extractData(d.data)),
};

export const cardsApi = {
  getByPerson: (personId: number) =>
    api.get<ApiResponse<import('../lib/types').Card>>(`/cards/${personId}`).then(d => extractData(d.data)),
  reprint: (personId: number) =>
    api.post<ApiResponse<import('../lib/types').Card>>(`/cards/${personId}/reprint`).then(d => extractData(d.data)),
};

export const reportsApi = {
  groupOccupancy: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<Array<{ group_id: number; group_name: string; capacity: number; enrolled: number; occupancy_pct: number }>>>('/reports/group-occupancy', { params }).then(d => extractData(d.data)),
  overduePayments: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<Array<{ student_id: number; student_name: string; amount: number; days_overdue: number }>>>('/reports/overdue-payments', { params }).then(d => extractData(d.data)),
  attendanceByGroup: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<Array<{ group_id: number; group_name: string; total: number; present: number; rate: number }>>>('/reports/attendance-by-group', { params }).then(d => extractData(d.data)),
  topProducts: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<Array<{ product_id: number; product_name: string; quantity_sold: number; revenue: number }>>>('/reports/top-products', { params }).then(d => extractData(d.data)),
  inventoryTurnover: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<Array<{ product_id: number; product_name: string; turnover_rate: number }>>>('/reports/inventory-turnover', { params }).then(d => extractData(d.data)),
  netProfit: (params?: Record<string, string | number>) =>
    api.get<ApiResponse<{ income: number; expenses: number; payroll: number; net: number }>>('/reports/net-profit', { params }).then(d => extractData(d.data)),
  exportCsv: (type: string, params?: Record<string, string | number>) =>
    api.get(`/reports/export/${type}/csv`, { params, responseType: 'blob' }),
  exportPdf: (type: string, params?: Record<string, string | number>) =>
    api.get(`/reports/export/${type}/pdf`, { params, responseType: 'blob' }),
};

export default api;
