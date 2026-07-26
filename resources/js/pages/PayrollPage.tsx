import { useState, useEffect, useMemo } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { payrollApi, employeesApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { PayrollRecord, Employee } from '../lib/types';
import { employeeName } from '../lib/types';

interface PayrollPageProps {
  userRole: string;
}

export function PayrollPage({ userRole }: PayrollPageProps) {
  const [records, setRecords] = useState<PayrollRecord[]>([]);
  const [employees, setEmployees] = useState<Employee[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showGenerate, setShowGenerate] = useState(false);
  const { toast } = useToast();
  const [page, setPage] = useState(1);
  const [filters, setFilters] = useState({ employee_id: '', status: '', period_start_from: '', period_start_to: '' });

  const [form, setForm] = useState({
    employee_id: '',
    period_start: '',
    period_end: '',
    notes: '',
  });

  const [confirmModal, setConfirmModal] = useState<{ open: boolean; record: PayrollRecord | null }>({ open: false, record: null });

  const fetchData = async (p = 1) => {
    setLoading(true);
    try {
      const params: Record<string, string | number> = { page: p, per_page: 15 };
      if (filters.employee_id) params.employee_id = filters.employee_id;
      if (filters.status) params.status = filters.status;
      if (filters.period_start_from) params.period_start_from = filters.period_start_from;
      if (filters.period_start_to) params.period_start_to = filters.period_start_to;
      const result = await payrollApi.list(params);
      setRecords(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  const fetchEmployees = async () => {
    try {
      const result = await employeesApi.list({ per_page: 100 });
      setEmployees(result.data);
    } catch { /* silent */ }
  };

  useEffect(() => { fetchData(page); }, [page, filters]);
  useEffect(() => { fetchEmployees(); }, []);

  const handleGenerate = async () => {
    if (!form.employee_id || !form.period_start || !form.period_end) {
      toast('error', 'Complete todos los campos obligatorios');
      return;
    }
    try {
      await payrollApi.create({
        employee_id: Number(form.employee_id),
        period_start: form.period_start,
        period_end: form.period_end,
        notes: form.notes || null,
      });
      toast('success', 'Nómina generada exitosamente');
      setShowGenerate(false);
      setForm({ employee_id: '', period_start: '', period_end: '', notes: '' });
      fetchData(page);
    } catch {
      toast('error', 'Error al generar nómina');
    }
  };

  const handleApprove = async (id: number) => {
    try {
      await payrollApi.approve(id);
      toast('success', 'Nómina aprobada');
      setConfirmModal({ open: false, record: null });
      fetchData(page);
    } catch {
      toast('error', 'Error al aprobar');
    }
  };

  const formatCurrency = (amount: number) => new Intl.NumberFormat('es-VE', { style: 'currency', currency: 'VES' }).format(amount);

  const stats = useMemo(() => ({
    total: pagination?.total ?? records.length,
    approvedAmount: records.filter(r => r.status === 'approved').reduce((s, r) => s + r.suggested_amount, 0),
    paidAmount: records.filter(r => r.status === 'paid').reduce((s, r) => s + r.paid_amount, 0),
    pending: records.filter(r => r.status === 'draft').length,
  }), [records, pagination]);

  const columns = [
    {
      key: 'employee',
      header: 'Empleado',
      render: (r: PayrollRecord) => employeeName(r.employee),
    },
    { key: 'period', header: 'Periodo', render: (r: PayrollRecord) => `${new Date(r.period_start).toLocaleDateString('es-VE')} - ${new Date(r.period_end).toLocaleDateString('es-VE')}` },
    { key: 'suggested_amount', header: 'Sugerido', render: (r: PayrollRecord) => formatCurrency(r.suggested_amount) },
    { key: 'paid_amount', header: 'Pagado', render: (r: PayrollRecord) => formatCurrency(r.paid_amount) },
    { key: 'payment_method', header: 'Método', render: (r: PayrollRecord) => r.payment_method || '-' },
    {
      key: 'status',
      header: 'Estado',
      render: (r: PayrollRecord) => (
        <span className={`px-2 py-1 rounded-full text-xs font-medium ${
          r.status === 'approved' ? 'bg-[#36D99C]/10 text-[#36D99C]' :
          r.status === 'paid' ? 'bg-[#80CFFF]/10 text-[#0077B6]' :
          'bg-yellow-100 text-yellow-700'
        }`}>
          {r.status === 'approved' ? 'Aprobado' : r.status === 'paid' ? 'Pagado' : 'Borrador'}
        </span>
      ),
    },
    {
      key: 'actions',
      header: '',
      render: (r: PayrollRecord) => r.status === 'draft' && userRole === 'admin' ? (
        <Button size="sm" variant="ghost" onClick={() => setConfirmModal({ open: true, record: r })}>Aprobar</Button>
      ) : null,
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Nómina</CardTitle>
        {userRole === 'admin' && (
          <Button onClick={() => setShowGenerate(true)}>Generar Nómina</Button>
        )}
      </div>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
        {[
          { label: 'Total registros', value: stats.total },
          { label: 'Aprobados', value: formatCurrency(stats.approvedAmount) },
          { label: 'Pagados', value: formatCurrency(stats.paidAmount) },
          { label: 'Pendientes', value: stats.pending },
        ].map(s => (
          <Card key={s.label}>
            <p className="text-xs text-gray-500">{s.label}</p>
            <p className="text-lg font-semibold mt-1">{s.value}</p>
          </Card>
        ))}
      </div>

      <Card>
        <div className="flex flex-wrap gap-3 mb-4">
          <Select
            label="Empleado"
            value={filters.employee_id}
            onChange={e => setFilters(f => ({ ...f, employee_id: e.target.value }))}
            options={[
              { value: '', label: 'Todos' },
              ...employees.map(e => ({ value: String(e.id), label: employeeName(e) })),
            ]}
          />
          <Select
            label="Estado"
            value={filters.status}
            onChange={e => setFilters(f => ({ ...f, status: e.target.value }))}
            options={[
              { value: '', label: 'Todos' },
              { value: 'draft', label: 'Borrador' },
              { value: 'approved', label: 'Aprobado' },
              { value: 'paid', label: 'Pagado' },
            ]}
          />
          <Input
            label="Desde"
            type="date"
            value={filters.period_start_from}
            onChange={e => setFilters(f => ({ ...f, period_start_from: e.target.value }))}
          />
          <Input
            label="Hasta"
            type="date"
            value={filters.period_start_to}
            onChange={e => setFilters(f => ({ ...f, period_start_to: e.target.value }))}
          />
        </div>

        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={records} emptyMessage="No hay registros de nómina" />
            {pagination && <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />}
          </>
        )}
      </Card>

      <Modal isOpen={showGenerate} onClose={() => setShowGenerate(false)} title="Generar Nómina" size="md">
        <div className="space-y-4">
          <Select
            label="Empleado"
            required
            value={form.employee_id}
            onChange={e => setForm(f => ({ ...f, employee_id: e.target.value }))}
            options={employees.map(e => ({ value: String(e.id), label: employeeName(e) }))}
          />
          <div className="grid grid-cols-2 gap-4">
            <Input label="Periodo inicio" type="date" required value={form.period_start} onChange={e => setForm(f => ({ ...f, period_start: e.target.value }))} />
            <Input label="Periodo fin" type="date" required value={form.period_end} onChange={e => setForm(f => ({ ...f, period_end: e.target.value }))} />
          </div>
          <Input label="Notas" value={form.notes} onChange={e => setForm(f => ({ ...f, notes: e.target.value }))} />
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowGenerate(false)}>Cancelar</Button>
            <Button onClick={handleGenerate}>Generar</Button>
          </div>
        </div>
      </Modal>

      <Modal
        isOpen={confirmModal.open}
        onClose={() => setConfirmModal({ open: false, record: null })}
        title="Confirmar Aprobación"
        size="sm"
      >
        {confirmModal.record && (
          <div className="space-y-4">
            <p className="text-sm text-gray-600">¿Aprobar este registro de nómina?</p>
            <div className="bg-gray-50 rounded-lg p-4 space-y-2 text-sm">
              <p><span className="font-medium">Empleado:</span> {employeeName(confirmModal.record.employee)}</p>
              <p><span className="font-medium">Periodo:</span> {new Date(confirmModal.record.period_start).toLocaleDateString('es-VE')} - {new Date(confirmModal.record.period_end).toLocaleDateString('es-VE')}</p>
              <p><span className="font-medium">Monto:</span> {formatCurrency(confirmModal.record.suggested_amount)}</p>
            </div>
            <div className="flex justify-end gap-3 pt-4 border-t">
              <Button variant="secondary" onClick={() => setConfirmModal({ open: false, record: null })}>Cancelar</Button>
              <Button onClick={() => handleApprove(confirmModal.record!.id)}>Aprobar</Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  );
}
