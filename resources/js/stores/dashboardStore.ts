import { create } from 'zustand';
import { dashboardApi } from '../services/api';

interface Birthday {
  student: import('../lib/types').Student;
  age: number;
  days_until: number;
}

interface Expiration {
  student: import('../lib/types').Student;
  enrollment: import('../lib/types').AcademicEnrollment;
  days_remaining: number;
}

interface DashboardStats {
  academy: {
    today_classes: number;
    pending_attendance: number;
    total_students: number;
    monthly_payments: number;
    pending_enrollments: number;
  };
  store: {
    daily_sales: number;
    weekly_sales: number;
    monthly_sales: number;
    low_stock_products: number;
  };
  cash: {
    has_open_session: boolean;
    open_session: import('../lib/types').CashSession | null;
  };
}

interface DashboardState {
  stats: DashboardStats | null;
  birthdays: Birthday[];
  expirations: Expiration[];
  loading: boolean;
  fetchStats: () => Promise<void>;
  fetchBirthdays: () => Promise<void>;
  fetchExpirations: () => Promise<void>;
  openWhatsApp: (type: string, phone: string, params: Record<string, string>) => Promise<void>;
}

export const useDashboardStore = create<DashboardState>((set) => ({
  stats: null,
  birthdays: [],
  expirations: [],
  loading: false,

  fetchStats: async () => {
    set({ loading: true });
    try {
      const stats = await dashboardApi.stats();
      set({ stats });
    } finally {
      set({ loading: false });
    }
  },

  fetchBirthdays: async () => {
    const birthdays = await dashboardApi.birthdays();
    set({ birthdays });
  },

  fetchExpirations: async () => {
    const expirations = await dashboardApi.expirations();
    set({ expirations });
  },

  openWhatsApp: async (type, phone, params) => {
    const { url } = await dashboardApi.whatsapp({ type, phone, params });
    window.open(url, '_blank');
  },
}));
