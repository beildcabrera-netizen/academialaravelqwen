import { useState, useEffect } from 'react';
import { Card, CardTitle, CardHeader } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Table } from '../components/ui/Table';
import { Spinner } from '../components/ui/Spinner';
import { employeesApi, payrollApi, schedulesApi, staffAttendanceApi } from '../services/api';
import type { Employee, PayrollRecord, TeacherSchedule, StaffAttendance } from '../lib/types';
import { employeeName, ROLE_LABELS, DAY_NAMES } from '../lib/types';

interface EmployeeDetailPageProps {
  employeeId: number;
  onBack: () => void;
}

export function EmployeeDetailPage({ employeeId, onBack }: EmployeeDetailPageProps) {
  const [employee, setEmployee] = useState<Employee | null>(null);
  const [payrollRecords, setPayrollRecords] = useState<PayrollRecord[]>([]);
  const [schedules, setSchedules] = useState<TeacherSchedule[]>([]);
  const [attendances, setAttendances] = useState<StaffAttendance[]>([]);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState<'info' | 'attendance' | 'schedules' | 'payroll'>('info');

  useEffect(() => {
    const fetchData = async () => {
      setLoading(true);
      try {
        const [empResult, payrollResult, schedulesResult] = await Promise.all([
          employeesApi.get(employeeId),
          payrollApi.list({ employee_id: employeeId, per_page: 50 }),
          schedulesApi.teacherBlocks(employeeId).catch(() => []),
        ]);
        setEmployee(empResult);
        setPayrollRecords(payrollResult.data);
        setSchedules(schedulesResult);

        try {
          const attResult = await staffAttendanceApi.list({ employee_id: employeeId, per_page: 50 });
          setAttendances(attResult.data);
        } catch {
          setAttendances([]);
        }
      } finally {
        setLoading(false);
      }
    };
    fetchData();
  }, [employeeId]);

  const formatCurrency = (amount: number) => new Intl.NumberFormat('es-VE', { style: 'currency', currency: 'VES' }).format(amount);

  const tabs = [
    { id: 'info' as const, label: 'Informacion' },
    { id: 'attendance' as const, label: 'Asistencia' },
    { id: 'schedules' as const, label: 'Horarios' },
    { id: 'payroll' as const, label: 'Nomina' },
  ];

  if (loading) {
    return <div className="flex justify-center py-20"><Spinner /></div>;
  }

  if (!employee) {
    return (
      <div className="text-center py-20">
        <p className="text-gray-500">Empleado no encontrado</p>
        <Button variant="secondary" onClick={onBack} className="mt-4">Volver</Button>
      </div>
    );
  }

  const p = employee.person;

  return (
    <div className="space-y-6">
      <div className="flex items-center gap-4">
        <Button variant="ghost" onClick={onBack}>
          <svg className="w-5 h-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
          </svg>
          Volver
        </Button>
        <CardTitle>{employeeName(employee)}</CardTitle>
        <span className={`px-3 py-1 rounded-full text-xs font-medium ${employee.is_active ? 'bg-[#36D99C]/10 text-[#36D99C]' : 'bg-gray-100 text-gray-500'}`}>
          {employee.is_active ? 'Activo' : 'Inactivo'}
        </span>
      </div>

      {/* Tabs */}
      <div className="flex gap-1 bg-gray-100 rounded-lg p-1 w-fit">
        {tabs.map(tab => (
          <button
            key={tab.id}
            onClick={() => setActiveTab(tab.id)}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${
              activeTab === tab.id ? 'bg-white shadow text-[#6236FF]' : 'text-gray-600 hover:text-gray-900'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {/* Tab Content */}
      {activeTab === 'info' && (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          <Card>
            <CardHeader><CardTitle className="text-base">Datos Personales</CardTitle></CardHeader>
            <div className="space-y-3">
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Nombre completo</span>
                <span className="font-medium">{p?.first_name} {p?.last_name}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">CI</span>
                <span className="font-medium">{p?.ci || '-'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Telefono</span>
                <span className="font-medium">{p?.phone || '-'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Email</span>
                <span className="font-medium">{employee.user?.email || '-'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Genero</span>
                <span className="font-medium">{{ M: 'Masculino', F: 'Femenino', O: 'Otro' }[p?.gender || 'O'] || '-'}</span>
              </div>
            </div>
          </Card>
          <Card>
            <CardHeader><CardTitle className="text-base">Datos Laborales</CardTitle></CardHeader>
            <div className="space-y-3">
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Rol</span>
                <span className="font-medium">{employee.user ? ROLE_LABELS[employee.user.role] || employee.user.role : 'Sin usuario'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Fecha de ingreso</span>
                <span className="font-medium">{new Date(employee.hire_date).toLocaleDateString('es-VE')}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Tipo de salario</span>
                <span className="font-medium">{{ none: 'N/A', hourly: 'Por hora', daily: 'Por dia', weekly: 'Semanal', biweekly: 'Quincenal', monthly: 'Mensual' }[employee.salary_type]}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Tarifa por hora</span>
                <span className="font-medium">{employee.hourly_rate ? formatCurrency(employee.hourly_rate) : '-'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Salario fijo</span>
                <span className="font-medium">{employee.fixed_salary ? formatCurrency(employee.fixed_salary) : '-'}</span>
              </div>
              <div className="flex justify-between text-sm">
                <span className="text-gray-500">Politica de asistencia</span>
                <span className="font-medium">{employee.attendance_policy === 'hourly_professor' ? 'Profesor por hora' : employee.attendance_policy === 'fixed_staff' ? 'Personal fijo' : '-'}</span>
              </div>
            </div>
          </Card>
        </div>
      )}

      {activeTab === 'attendance' && (
        <Card>
          <Table
            columns={[
              { key: 'date', header: 'Fecha', render: (a: StaffAttendance) => new Date(a.date).toLocaleDateString('es-VE') },
              { key: 'entry_time', header: 'Entrada', render: (a: StaffAttendance) => new Date(a.entry_time).toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' }) },
              { key: 'exit_time', header: 'Salida', render: (a: StaffAttendance) => a.exit_time ? new Date(a.exit_time).toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit' }) : '-' },
              { key: 'payable_hours', header: 'Horas', render: (a: StaffAttendance) => a.payable_hours ? `${a.payable_hours}h` : '-' },
              { key: 'status', header: 'Estado', render: (a: StaffAttendance) => (
                <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                  a.status === 'completed' ? 'bg-[#36D99C]/10 text-[#36D99C]' :
                  a.status === 'inside' ? 'bg-[#80CFFF]/10 text-[#0077B6]' :
                  a.status === 'auto_closed' ? 'bg-yellow-100 text-yellow-700' :
                  'bg-gray-100 text-gray-500'
                }`}>
                  {{ completed: 'Completado', inside: 'Dentro', auto_closed: 'Auto-cerrado', paused: 'Pausado' }[a.status]}
                </span>
              )},
              { key: 'late_minutes', header: 'Tardanza', render: (a: StaffAttendance) => a.late_minutes > 0 ? `${a.late_minutes} min` : '-' },
            ]}
            data={attendances}
            emptyMessage="No hay registros de asistencia"
          />
        </Card>
      )}

      {activeTab === 'schedules' && (
        <Card>
          <Table
            columns={[
              { key: 'day', header: 'Dia', render: (s: TeacherSchedule) => DAY_NAMES[s.day_of_week] || String(s.day_of_week) },
              { key: 'start_time', header: 'Entrada', render: (s: TeacherSchedule) => s.start_time?.substring(0, 5) || '-' },
              { key: 'end_time', header: 'Salida', render: (s: TeacherSchedule) => s.end_time?.substring(0, 5) || '-' },
              { key: 'group', header: 'Grupo', render: (s: TeacherSchedule) => s.group?.name || '-' },
            ]}
            data={schedules}
            emptyMessage="No hay horarios asignados"
          />
        </Card>
      )}

      {activeTab === 'payroll' && (
        <Card>
          <Table
            columns={[
              { key: 'period', header: 'Periodo', render: (r: PayrollRecord) => `${new Date(r.period_start).toLocaleDateString('es-VE')} - ${new Date(r.period_end).toLocaleDateString('es-VE')}` },
              { key: 'suggested_amount', header: 'Sugerido', render: (r: PayrollRecord) => formatCurrency(r.suggested_amount) },
              { key: 'paid_amount', header: 'Pagado', render: (r: PayrollRecord) => formatCurrency(r.paid_amount) },
              { key: 'payable_hours', header: 'Horas', render: (r: PayrollRecord) => r.payable_hours ? `${r.payable_hours}h` : '-' },
              { key: 'status', header: 'Estado', render: (r: PayrollRecord) => (
                <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                  r.status === 'approved' ? 'bg-[#36D99C]/10 text-[#36D99C]' :
                  r.status === 'paid' ? 'bg-[#80CFFF]/10 text-[#0077B6]' :
                  'bg-yellow-100 text-yellow-700'
                }`}>
                  {{ draft: 'Borrador', approved: 'Aprobado', paid: 'Pagado' }[r.status]}
                </span>
              )},
            ]}
            data={payrollRecords}
            emptyMessage="No hay registros de nomina"
          />
        </Card>
      )}
    </div>
  );
}
