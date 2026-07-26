import { create } from 'zustand';
import type { StaffAttendance, StudentAttendance } from '../lib/types';
import { attendanceApi, staffAttendanceApi } from '../services/api';

interface ScanResult {
  type: 'student' | 'employee';
  record: StudentAttendance | StaffAttendance;
  message: string;
  timestamp: number;
}

interface AttendanceState {
  recentScans: ScanResult[];
  activeStaffAttendances: StaffAttendance[];
  loading: boolean;
  scan: (barcode: string) => Promise<ScanResult>;
  fetchActiveStaff: () => Promise<void>;
  checkIn: (employeeId: number) => Promise<void>;
  checkOut: (employeeId: number) => Promise<void>;
  pause: (employeeId: number) => Promise<void>;
  resume: (employeeId: number) => Promise<void>;
  massCheckout: () => Promise<number>;
}

export const useAttendanceStore = create<AttendanceState>((set, get) => ({
  recentScans: [],
  activeStaffAttendances: [],
  loading: false,

  scan: async (barcode: string) => {
    const result = await attendanceApi.scan(barcode);
    const scanResult: ScanResult = {
      ...result,
      timestamp: Date.now(),
    };
    set((state) => ({
      recentScans: [scanResult, ...state.recentScans].slice(0, 50),
    }));
    return scanResult;
  },

  fetchActiveStaff: async () => {
    set({ loading: true });
    try {
      const result = await staffAttendanceApi.list({ status: 'inside', per_page: 100 });
      set({ activeStaffAttendances: result.data.filter((a) => a.status === 'inside' || a.status === 'paused') });
    } finally {
      set({ loading: false });
    }
  },

  checkIn: async (employeeId) => {
    await staffAttendanceApi.checkIn({ employee_id: employeeId });
    await get().fetchActiveStaff();
  },

  checkOut: async (employeeId) => {
    await staffAttendanceApi.checkOut({ employee_id: employeeId });
    await get().fetchActiveStaff();
  },

  pause: async (employeeId) => {
    await staffAttendanceApi.pause({ employee_id: employeeId });
    await get().fetchActiveStaff();
  },

  resume: async (employeeId) => {
    await staffAttendanceApi.resume({ employee_id: employeeId });
    await get().fetchActiveStaff();
  },

  massCheckout: async () => {
    const result = await staffAttendanceApi.massCheckout();
    await get().fetchActiveStaff();
    return result.closed;
  },
}));
