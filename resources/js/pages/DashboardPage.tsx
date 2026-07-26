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
  const [loading, setLoading] = useState(true);
  const { toast } = useToast();

  useEffect(() => {
    fetchAll();
  }, []);

  const fetchAll = async () => {
    try {
      const [s, b, e] = await Promise.all([
        dashboardApi.stats(),
        dashboardApi.birthdays().catch(() => []),
        dashboardApi.expirations().catch(() => []),
      ]);
      setStats(s);
      setBirthdays(b);
      setExpirations(e);
    } catch (error) {
      console.error('Error fetching dashboard:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleWhatsApp = async (type: 'birthday' | 'expiration', student: Student) => {
    try {
      const result = await dashboardApi.whatsapp({
        type,
        phone: student.person?.whatsapp_phone || student.person?.phone || '',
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

  if (loading) {
    return <div className="flex justify-center py-12"><Spinner size="lg" /></div>;
  }

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold text-gray-900">Dashboard</h1>

      {/* Stats grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {[
          { label: 'Clases Hoy', value: stats?.academy?.today_classes || 0, icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253' },
          { label: 'Estudiantes Activos', value: stats?.academy?.total_students || 0, icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z' },
          { label: 'Ventas Mensuales', value: `Bs ${Number(stats?.store?.monthly_sales || 0).toFixed(2)}`, icon: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z' },
          { label: 'Pagos del Mes', value: `Bs ${Number(stats?.academy?.monthly_payments || 0).toFixed(2)}`, icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z' },
          { label: 'Stock Bajo', value: stats?.store?.low_stock_products || 0, icon: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z', color: 'text-yellow-500' },
          { label: 'Sesion de Caja', value: stats?.cash?.has_open_session ? 'Abierta' : 'Cerrada', icon: 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', color: 'text-green-500' },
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
    </div>
  );
}
