import { useState, useEffect } from 'react';
import { User, Student, AcademicEnrollment } from '../types';
import { dashboardApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import { Spinner } from '../components/ui/Spinner';

interface DashboardPageProps {
  user: User;
}

interface BirthdayItem { student: Student; age: number; days_until: number; }
interface ExpirationItem { student: Student; enrollment: AcademicEnrollment; days_remaining: number; }

export function DashboardPage({ user: _user }: DashboardPageProps) {
  const [stats, setStats] = useState<any>(null);
  const [birthdays, setBirthdays] = useState<BirthdayItem[]>([]);
  const [expirations, setExpirations] = useState<ExpirationItem[]>([]);
  const [pendingPayments, setPendingPayments] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const { toast } = useToast();

  useEffect(() => {
    fetchAll();
  }, []);

  const fetchAll = async () => {
    try {
      const [s, b, e, pp] = await Promise.all([
        dashboardApi.stats(),
        dashboardApi.birthdays().catch(() => []),
        dashboardApi.expirations().catch(() => []),
        dashboardApi.pendingPayments().catch(() => []),
      ]);
      setStats(s);
      setBirthdays(b);
      setExpirations(e);
      setPendingPayments(pp);
    } catch (error) {
      console.error('Error fetching dashboard:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleWhatsApp = async (type: 'birthday' | 'expiration' | 'payment_reminder', student: Student, phone?: string) => {
    try {
      const personId = student.person?.id;
      if (!personId) {
        toast('error', 'No se pudo obtener el ID de la persona');
        return;
      }
      const result = await dashboardApi.whatsapp({
        type,
        phone: phone || student.person?.whatsapp_phone || student.person?.phone || '',
        params: {
          nombre: student.person?.first_name || '',
          apellido: student.person?.last_name || '',
        },
      });
      window.open(result.url, '_blank');
    } catch {
      toast('error', 'Error al generar enlace de WhatsApp');
    }
  };

  const formatCurrency = (amount: number) => {
    return `Bs ${amount.toFixed(2)}`;
  };

  const getGrowthColor = (value: number) => {
    if (value > 0) return 'text-green-600';
    if (value < 0) return 'text-red-600';
    return 'text-gray-500';
  };

  const getGrowthIcon = (value: number) => {
    if (value > 0) return '↑';
    if (value < 0) return '↓';
    return '→';
  };

  if (loading) {
    return <div className="flex justify-center py-12"><Spinner size="lg" /></div>;
  }

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold text-gray-900">Dashboard</h1>

      {/* KPI Trends */}
      {stats?.kpi_trends && (
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {[
            { label: 'Ventas vs Ayer', value: stats.kpi_trends.sales_growth_daily, suffix: '%' },
            { label: 'Ventas vs Semana Ant.', value: stats.kpi_trends.sales_growth_weekly, suffix: '%' },
            { label: 'Ventas vs Mes Ant.', value: stats.kpi_trends.sales_growth_monthly, suffix: '%' },
            { label: 'Pagos vs Ayer', value: stats.kpi_trends.payments_growth_daily, suffix: '%' },
            { label: 'Pagos vs Mes Ant.', value: stats.kpi_trends.payments_growth_monthly, suffix: '%' },
            { label: 'Estudiantes Nuevos vs Mes Ant.', value: stats.kpi_trends.students_growth_monthly, suffix: '%' },
          ].map((kpi, i) => (
            <div key={i} className="bg-white p-4 rounded-lg shadow">
              <p className="text-xs text-gray-500">{kpi.label}</p>
              <p className={`text-xl font-bold ${getGrowthColor(kpi.value)}`}>
                {getGrowthIcon(kpi.value)} {Math.abs(kpi.value).toFixed(1)}{kpi.suffix}
              </p>
            </div>
          ))}
        </div>
      )}

      {/* Stats grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {[
          { label: 'Clases Hoy', value: stats?.academy?.today_classes || 0, icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253' },
          { label: 'Estudiantes Activos', value: stats?.academy?.total_students || 0, icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z' },
          { label: 'Nuevos Este Mes', value: stats?.academy?.new_students_this_month || 0, icon: 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z' },
          { label: 'Asistencias Hoy', value: stats?.academy?.attendance_today || 0, icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2' },
        ].map((item, i) => (
          <div key={i} className="bg-white overflow-hidden shadow rounded-lg">
            <div className="p-5">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <svg className={`h-6 w-6 ${item.color || 'text-blue-500'}`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d={item.icon} />
                  </svg>
                </div>
                <div className="ml-5 w-0 flex-1">
                  <dl>
                    <dt className="text-sm font-medium text-gray-500 truncate">{item.label}</dt>
                    <dd className="text-lg font-semibold text-gray-900">{item.value}</dd>
                  </dl>
                </div>
              </div>
            </div>
          </div>
        ))}
      </div>

      {/* Store & Cash Stats */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {[
          { label: 'Ventas Hoy', value: formatCurrency(stats?.store?.daily_sales || 0), sub: `${stats?.store?.daily_sales_count || 0} ventas`, icon: 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', color: 'text-green-500' },
          { label: 'Ventas Mes', value: formatCurrency(stats?.store?.monthly_sales || 0), sub: `${stats?.store?.monthly_sales_count || 0} ventas`, icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z', color: 'text-blue-500' },
          { label: 'Pagos Hoy', value: formatCurrency(stats?.academy?.payments_today || 0), icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', color: 'text-purple-500' },
          { label: 'Caja Hoy', value: formatCurrency(stats?.cash?.cash_today || 0), sub: `${stats?.cash?.cash_sessions_today || 0} sesiones`, icon: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', color: 'text-green-500' },
        ].map((item, i) => (
          <div key={i} className="bg-white overflow-hidden shadow rounded-lg">
            <div className="p-5">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <svg className={`h-6 w-6 ${item.color || 'text-gray-400'}`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d={item.icon} />
                  </svg>
                </div>
                <div className="ml-5 w-0 flex-1">
                  <dl>
                    <dt className="text-sm font-medium text-gray-500 truncate">{item.label}</dt>
                    <dd className="text-lg font-semibold text-gray-900">{item.value}</dd>
                    {item.sub && <dd className="text-xs text-gray-500">{item.sub}</dd>}
                  </dl>
                </div>
              </div>
            </div>
          </div>
        ))}
      </div>

      {/* Inventory & Alerts */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        {[
          { label: 'Stock Bajo', value: stats?.store?.low_stock_products || 0, icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', color: 'text-yellow-500' },
          { label: 'Sin Stock', value: stats?.store?.out_of_stock_products || 0, icon: 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636', color: 'text-red-500' },
          { label: 'Estado Caja', value: stats?.cash?.has_open_session ? 'Abierta' : 'Cerrada', icon: 'M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z', color: stats?.cash?.has_open_session ? 'text-green-500' : 'text-gray-500' },
        ].map((item, i) => (
          <div key={i} className="bg-white overflow-hidden shadow rounded-lg">
            <div className="p-5">
              <div className="flex items-center">
                <div className="flex-shrink-0">
                  <svg className={`h-6 w-6 ${item.color || 'text-gray-400'}`} fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d={item.icon} />
                  </svg>
                </div>
                <div className="ml-5 w-0 flex-1">
                  <dl>
                    <dt className="text-sm font-medium text-gray-500 truncate">{item.label}</dt>
                    <dd className={`text-lg font-semibold ${item.color === 'text-red-500' ? 'text-red-600' : item.color === 'text-yellow-500' ? 'text-yellow-600' : 'text-gray-900'}`}>{item.value}</dd>
                  </dl>
                </div>
              </div>
            </div>
          </div>
        ))}
      </div>

      {/* Birthdays */}
      {birthdays.length > 0 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Cumpleanos de la Semana</h2>
          <div className="space-y-3">
            {birthdays.map((b) => (
              <div key={b.student.id} className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div>
                  <p className="text-sm font-medium text-gray-900">
                    {b.student.person?.first_name} {b.student.person?.last_name}
                  </p>
                  <p className="text-xs text-gray-500">
                    {b.days_until === 0 ? 'Hoy cumple' : `En ${b.days_until} dia(s)`} {b.age} anos
                  </p>
                </div>
                <button
                  onClick={() => handleWhatsApp('birthday', b.student)}
                  className="px-3 py-1.5 bg-[#25D366] text-white text-xs font-medium rounded-lg hover:bg-[#20BD5A] transition-colors"
                >
                  WhatsApp
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Expirations */}
      {expirations.length > 0 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Matriculas por Vencer</h2>
          <div className="space-y-3">
            {expirations.map((e) => (
              <div key={e.enrollment.id} className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                <div>
                  <p className="text-sm font-medium text-gray-900">
                    {e.student.person?.first_name} {e.student.person?.last_name}
                  </p>
                  <p className="text-xs text-gray-500">
                    Vence en {e.days_remaining} dia(s) - {e.enrollment.group?.name || 'Grupo'}
                    {e.has_pending_payment && <span className="ml-2 text-red-500 font-medium">(Pago Pendiente)</span>}
                  </p>
                </div>
                <button
                  onClick={() => handleWhatsApp('expiration', e.student)}
                  className="px-3 py-1.5 bg-[#25D366] text-white text-xs font-medium rounded-lg hover:bg-[#20BD5A] transition-colors"
                >
                  WhatsApp
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Pending Payments - NEW SECTION */}
      {pendingPayments.length > 0 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-red-700 mb-4 flex items-center">
            <svg className="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            Pagos Pendientes ({pendingPayments.length})
          </h2>
          <div className="space-y-3">
            {pendingPayments.map((p, idx) => (
              <div key={`${p.student.id}-${idx}`} className="flex items-center justify-between p-3 bg-red-50 border border-red-200 rounded-lg">
                <div className="flex-1">
                  <p className="text-sm font-medium text-gray-900">
                    {p.student.person?.first_name} {p.student.person?.last_name}
                  </p>
                  <p className="text-xs text-gray-600">
                    Grupo: {p.group?.name || 'N/A'} | Plan: {p.plan?.name || 'N/A'}
                  </p>
                  <p className="text-xs text-red-600 font-medium mt-1">
                    {p.pending_count} pago(s) pendiente(s) - {formatCurrency(p.pending_amount)}
                    {p.days_overdue > 0 ? ` (Vencido hace ${p.days_overdue} dia(s))` : ' (Por vencer)'}
                  </p>
                </div>
                <button
                  onClick={() => handleWhatsApp('payment_reminder', p.student, p.whatsapp_phone)}
                  className="px-3 py-1.5 bg-[#25D366] text-white text-xs font-medium rounded-lg hover:bg-[#20BD5A] transition-colors flex items-center"
                >
                  <svg className="h-4 w-4 mr-1" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                  </svg>
                  WhatsApp
                </button>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
