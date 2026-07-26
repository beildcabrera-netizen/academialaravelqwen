import { useState, useEffect, useCallback } from 'react';
import { StaffAttendance, Employee, PaginatedResponse, employeeName } from '../lib/types';
import { staffAttendanceApi, employeesApi } from '../services/api';
import { useBarcodeListener, type BarcodeEvent } from '../hooks/useBarcodeListener';
import {
  Card, CardTitle, Button, Input, Select, Table, Modal, Spinner, Pagination,
} from '../components/ui';
import { useToast } from '../components/ui/Toast';

interface Props { userRole: string; }

export function AttendancePage({ userRole }: Props) {
  const { toast } = useToast();
  const [active, setActive] = useState<StaffAttendance[]>([]);
  const [loading, setLoading] = useState(true);
  const [checkInModal, setCheckInModal] = useState(false);
  const [employees, setEmployees] = useState<Employee[]>([]);
  const [selectedEmployee, setSelectedEmployee] = useState<number | null>(null);
  const [notes, setNotes] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [history, setHistory] = useState<PaginatedResponse<StaffAttendance> | null>(null);
  const [histPage, setHistPage] = useState(1);
  const [histLoading, setHistLoading] = useState(false);

  const fetchActive = useCallback(async () => {
    try {
      const res = await staffAttendanceApi.list({ status: 'inside', per_page: 100 });
      setActive(res.data);
    } catch { toast('error', 'Error al cargar asistencias activas'); }
    finally { setLoading(false); }
  }, [toast]);

  const fetchHistory = useCallback(async (page = 1) => {
    setHistLoading(true);
    try {
      const res = await staffAttendanceApi.list({ page, per_page: 15 });
      setHistory(res);
      setHistPage(page);
    } catch { toast('error', 'Error al cargar historial'); }
    finally { setHistLoading(false); }
  }, [toast]);

  useEffect(() => { fetchActive(); fetchHistory(); }, [fetchActive, fetchHistory]);

  useBarcodeListener(async (event: BarcodeEvent) => {
    if (event.type === 'employee') {
      try {
        await staffAttendanceApi.checkIn({ employee_id: event.record_id, method: 'barcode' });
        toast('success', `Entrada: ${event.name}`);
        fetchActive();
      } catch { toast('error', 'Error al registrar entrada'); }
    }
  });

  const handleCheckOut = async (id: number) => {
    try {
      await staffAttendanceApi.checkOut({ employee_id: id });
      toast('success', 'Salida registrada');
      fetchActive();
    } catch { toast('error', 'Error al registrar salida'); }
  };

  const handleMassCheckout = async () => {
    try {
      const res = await staffAttendanceApi.massCheckout();
      toast('success', `${res.closed} empleados registraron salida`);
      fetchActive();
    } catch { toast('error', 'Error en checkout masivo'); }
  };

  const openCheckInModal = async () => {
    setCheckInModal(true);
    if (employees.length === 0) {
      try {
        const res = await employeesApi.list({ per_page: 200, is_active: 1 });
        setEmployees(res.data);
      } catch { toast('error', 'Error al cargar empleados'); }
    }
  };

  const handleManualCheckIn = async () => {
    if (!selectedEmployee) return;
    setSubmitting(true);
    try {
      await staffAttendanceApi.checkIn({ employee_id: selectedEmployee, method: 'manual' });
      toast('success', 'Entrada registrada');
      setCheckInModal(false);
      setSelectedEmployee(null);
      fetchActive();
    } catch { toast('error', 'Error al registrar entrada'); }
    finally { setSubmitting(false); }
  };

  const calcHoursInside = (entry: string) => {
    const diff = (Date.now() - new Date(entry).getTime()) / 3600000;
    return diff.toFixed(1);
  };

  const activeColumns = [
    {
      key: 'employee', header: 'Empleado',
      render: (a: StaffAttendance) => employeeName(a.employee),
    },
    {
      key: 'entry_time', header: 'Hora de Entrada',
      render: (a: StaffAttendance) => new Date(a.entry_time).toLocaleTimeString(),
    },
    {
      key: 'status', header: 'Estado',
      render: (a: StaffAttendance) => (
        <span className={`inline-flex px-2 py-1 rounded-full text-xs font-medium ${
          a.status === 'inside' ? 'bg-green-100 text-green-700'
            : a.status === 'paused' ? 'bg-yellow-100 text-yellow-700'
              : 'bg-gray-100 text-gray-700'
        }`}>
          {a.status === 'inside' ? 'Dentro' : a.status === 'paused' ? 'Pausado' : a.status}
        </span>
      ),
    },
    {
      key: 'hours', header: 'Horas',
      render: (a: StaffAttendance) => a.status === 'inside' ? `${calcHoursInside(a.entry_time)}h` : '-',
    },
    {
      key: 'actions', header: 'Acciones',
      render: (a: StaffAttendance) => a.status === 'inside' ? (
        <Button variant="danger" size="sm" onClick={() => handleCheckOut(a.employee_id)}>
          Salida
        </Button>
      ) : null,
    },
  ];

  const histColumns = [
    {
      key: 'employee', header: 'Empleado',
      render: (a: StaffAttendance) => employeeName(a.employee),
    },
    {
      key: 'date', header: 'Fecha',
      render: (a: StaffAttendance) => new Date(a.date).toLocaleDateString(),
    },
    {
      key: 'entry', header: 'Entrada',
      render: (a: StaffAttendance) => new Date(a.entry_time).toLocaleTimeString(),
    },
    {
      key: 'exit', header: 'Salida',
      render: (a: StaffAttendance) => a.exit_time ? new Date(a.exit_time).toLocaleTimeString() : '-',
    },
    {
      key: 'method', header: 'Método',
      render: (a: StaffAttendance) => (
        <span className="text-xs uppercase">{a.method}</span>
      ),
    },
    {
      key: 'hours', header: 'Horas',
      render: (a: StaffAttendance) => a.payable_hours ? `${a.payable_hours}h` : '-',
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold text-gray-900">Control de Asistencia</h1>
        <div className="flex gap-2">
          <Button onClick={openCheckInModal} variant="primary">Entrada Manual</Button>
          {userRole === 'admin' && (
            <Button onClick={handleMassCheckout} variant="danger">Salida Masiva</Button>
          )}
        </div>
      </div>

      <Card>
        <CardTitle>Escanear Código de Barras</CardTitle>
        <p className="text-sm text-gray-500 mt-1 mb-4">
          Acerque la tarjeta del empleado al lector para registrar entrada o salida.
        </p>
        <div className="text-center py-8 border-2 border-dashed border-gray-300 rounded-[12px]">
          <svg className="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
              d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
          </svg>
          <p className="mt-2 text-sm text-gray-500">Esperando escaneo...</p>
        </div>
      </Card>

      <Card>
        <CardTitle>Asistencias Activas</CardTitle>
        {loading ? (
          <div className="py-8 flex justify-center"><Spinner size="lg" /></div>
        ) : (
          <Table columns={activeColumns} data={active} emptyMessage="No hay asistencias activas" />
        )}
      </Card>

      <Card>
        <CardTitle>Historial de Asistencia</CardTitle>
        {histLoading ? (
          <div className="py-8 flex justify-center"><Spinner size="lg" /></div>
        ) : history ? (
          <>
            <Table columns={histColumns} data={history.data} emptyMessage="Sin registros" />
            {history.last_page > 1 && (
              <Pagination
                currentPage={histPage}
                lastPage={history.last_page}
                total={history.total}
                perPage={history.per_page}
                onPageChange={fetchHistory}
              />
            )}
          </>
        ) : null}
      </Card>

      <Modal isOpen={checkInModal} onClose={() => setCheckInModal(false)} title="Entrada Manual">
        <div className="space-y-4">
          <Select
            label="Empleado"
            placeholder="Seleccionar empleado"
            value={selectedEmployee ?? ''}
            onChange={(e) => setSelectedEmployee(Number(e.target.value) || null)}
            options={employees.map((e) => ({ value: e.id, label: employeeName(e) }))}
          />
          <Input
            label="Notas"
            placeholder="Opcional"
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
          />
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="ghost" onClick={() => setCheckInModal(false)}>Cancelar</Button>
            <Button
              variant="primary"
              onClick={handleManualCheckIn}
              disabled={!selectedEmployee}
              loading={submitting}
            >
              Registrar Entrada
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
