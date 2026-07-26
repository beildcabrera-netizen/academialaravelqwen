import { useState, useEffect, useCallback, useRef } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Pagination } from '../components/ui/Pagination';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { useToast } from '../components/ui/Toast';
import { usePaymentsStore } from '../stores/paymentsStore';
import { useStudentsStore } from '../stores/studentsStore';
import { promotionsApi } from '../services/api';
import { personName } from '../lib/types';
import type { AcademicPayment, AcademicPromotion, Student } from '../lib/types';

const PAYMENT_METHODS = [
  { value: 'cash', label: 'Efectivo' },
  { value: 'card', label: 'Tarjeta' },
  { value: 'transfer', label: 'Transferencia' },
  { value: 'other', label: 'Otro' },
];

const METHOD_LABELS: Record<string, string> = {
  cash: 'Efectivo', card: 'Tarjeta', transfer: 'Transferencia', other: 'Otro',
};

export function PaymentsPage() {
  const { payments, pagination, loading, fetchPayments, createPayment, getReceipt } = usePaymentsStore();
  const { students, fetchStudents } = useStudentsStore();
  const { toast } = useToast();

  const [showForm, setShowForm] = useState(false);
  const [filters, setFilters] = useState({ search: '', date_from: '', date_to: '', payment_method: '' });
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const debounceRef = useRef<ReturnType<typeof setTimeout>>();

  const [selectedStudent, setSelectedStudent] = useState<Student | null>(null);
  const [promotions, setPromotions] = useState<AcademicPromotion[]>([]);
  const [receiptUrl, setReceiptUrl] = useState<string | null>(null);
  const [receiptId, setReceiptId] = useState<number | null>(null);
  const [creating, setCreating] = useState(false);

  const [form, setForm] = useState<{
    student_id: string; enrollment_id: string; amount: string; original_amount: string;
    payment_method: 'cash' | 'card' | 'transfer' | 'other'; promotion_id: string;
  }>({
    student_id: '', enrollment_id: '', amount: '', original_amount: '',
    payment_method: 'cash', promotion_id: '',
  });

  const loadPayments = useCallback(() => {
    const params: Record<string, string | number> = { page, per_page: 15 };
    if (filters.search) params.search = filters.search;
    if (filters.date_from) params.date_from = filters.date_from;
    if (filters.date_to) params.date_to = filters.date_to;
    if (filters.payment_method) params.payment_method = filters.payment_method;
    fetchPayments(params);
  }, [page, filters, fetchPayments]);

  useEffect(() => { loadPayments(); }, [loadPayments]);
  useEffect(() => { fetchStudents({ per_page: 100 }); }, [fetchStudents]);

  const handleStudentSearch = (value: string) => {
    setSearch(value);
    clearTimeout(debounceRef.current);
    debounceRef.current = setTimeout(() => {
      if (value.trim()) fetchStudents({ search: value, per_page: 20 });
    }, 350);
  };

  const handleSelectStudent = (student: Student) => {
    setSelectedStudent(student);
    setForm(f => ({ ...f, student_id: String(student.id), enrollment_id: '', promotion_id: '' }));
    promotionsApi.list({ per_page: 100 }).then(r => setPromotions(r.data)).catch(() => {});
  };

  const filteredPromotions = promotions.filter(p => {
    if (!selectedStudent?.seniority_months) return false;
    const months = selectedStudent.seniority_months;
    if (p.min_seniority_months != null && months < p.min_seniority_months) return false;
    if (p.max_seniority_months != null && months > p.max_seniority_months) return false;
    return p.is_active;
  });

  const activeEnrollments = selectedStudent?.enrollments?.filter(e => e.status === 'active') ?? [];

  const handleCreate = async () => {
    if (!form.student_id || !form.amount) {
      toast('error', 'Complete todos los campos obligatorios');
      return;
    }
    setCreating(true);
    try {
      const payment = await createPayment({
        student_id: Number(form.student_id),
        enrollment_id: form.enrollment_id ? Number(form.enrollment_id) : undefined,
        amount: Number(form.amount),
        original_amount: form.original_amount ? Number(form.original_amount) : Number(form.amount),
        payment_method: form.payment_method,
        promotion_id: form.promotion_id ? Number(form.promotion_id) : undefined,
      });
      toast('success', 'Pago registrado correctamente');
      setShowForm(false);
      resetForm();
      loadPayments();
      await loadReceipt(payment.id);
    } catch {
      toast('error', 'Error al registrar el pago');
    } finally {
      setCreating(false);
    }
  };

  const resetForm = () => {
    setForm({ student_id: '', enrollment_id: '', amount: '', original_amount: '', payment_method: 'cash', promotion_id: '' });
    setSelectedStudent(null);
    setSearch('');
  };

  const loadReceipt = async (id: number) => {
    try {
      const blob = await getReceipt(id);
      const url = URL.createObjectURL(blob);
      setReceiptUrl(url);
      setReceiptId(id);
    } catch {
      toast('error', 'Error al cargar recibo');
    }
  };

  const handleDownloadReceipt = async (id: number) => {
    try {
      const blob = await getReceipt(id);
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `recibo-${id}.pdf`;
      a.click();
      URL.revokeObjectURL(url);
    } catch {
      toast('error', 'Error al descargar recibo');
    }
  };

  useEffect(() => {
    return () => { if (receiptUrl) URL.revokeObjectURL(receiptUrl); };
  }, [receiptUrl]);

  const columns = [
    { key: 'receipt_number', header: 'Recibo' },
    {
      key: 'student',
      header: 'Alumno',
      render: (p: AcademicPayment) => (
        <span className="flex items-center gap-1.5">
          {personName(p.student?.person)}
          {p.student?.seniority_months != null && (
            <span className="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
              {p.student.seniority_months}m
            </span>
          )}
        </span>
      ),
    },
    { key: 'amount', header: 'Monto', render: (p: AcademicPayment) => `Bs ${Number(p.amount).toFixed(2)}` },
    { key: 'discount_amount', header: 'Descuento', render: (p: AcademicPayment) => p.discount_amount > 0 ? `-Bs ${Number(p.discount_amount).toFixed(2)}` : '-' },
    { key: 'payment_method', header: 'Método', render: (p: AcademicPayment) => METHOD_LABELS[p.payment_method] || p.payment_method },
    { key: 'created_at', header: 'Fecha', render: (p: AcademicPayment) => new Date(p.created_at).toLocaleDateString('es-VE') },
    {
      key: 'actions', header: '',
      render: (p: AcademicPayment) => (
        <Button size="sm" variant="ghost" onClick={() => handleDownloadReceipt(p.id)}>PDF</Button>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Pagos de Mensualidad</CardTitle>
        <Button onClick={() => setShowForm(true)}>Registrar Pago</Button>
      </div>

      <Card>
        <div className="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-4">
          <Input
            placeholder="Buscar recibo o alumno..."
            value={filters.search}
            onChange={e => { setFilters(f => ({ ...f, search: e.target.value })); setPage(1); }}
          />
          <Input
            type="date"
            label="Desde"
            value={filters.date_from}
            onChange={e => { setFilters(f => ({ ...f, date_from: e.target.value })); setPage(1); }}
          />
          <Input
            type="date"
            label="Hasta"
            value={filters.date_to}
            onChange={e => { setFilters(f => ({ ...f, date_to: e.target.value })); setPage(1); }}
          />
          <Select
            label="Método"
            value={filters.payment_method}
            onChange={e => { setFilters(f => ({ ...f, payment_method: e.target.value })); setPage(1); }}
            options={[{ value: '', label: 'Todos' }, ...PAYMENT_METHODS]}
          />
        </div>

        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={payments} emptyMessage="No hay pagos registrados" />
            {pagination && (
              <Pagination
                currentPage={pagination.current_page}
                lastPage={pagination.last_page}
                total={pagination.total}
                perPage={pagination.per_page}
                onPageChange={setPage}
              />
            )}
          </>
        )}
      </Card>

      {receiptUrl && receiptId && (
        <Card>
          <div className="flex items-center justify-between mb-3">
            <h3 className="text-sm font-semibold text-gray-700">Recibo #{receiptId}</h3>
            <div className="flex gap-2">
              <Button size="sm" variant="secondary" onClick={() => { URL.revokeObjectURL(receiptUrl); setReceiptUrl(null); setReceiptId(null); }}>
                Cerrar
              </Button>
              <Button size="sm" onClick={() => handleDownloadReceipt(receiptId)}>Descargar</Button>
            </div>
          </div>
          <iframe src={receiptUrl} className="w-full h-96 border rounded-lg" title={`Recibo ${receiptId}`} />
        </Card>
      )}

      <Modal isOpen={showForm} onClose={() => { setShowForm(false); resetForm(); }} title="Registrar Pago" size="lg">
        <div className="space-y-4">
          <Input
            placeholder="Buscar alumno por nombre, CI o teléfono..."
            value={search}
            onChange={e => handleStudentSearch(e.target.value)}
          />

          {students.length > 0 && (
            <div className="border rounded-lg max-h-40 overflow-y-auto">
              {students.map(s => (
                <button
                  key={s.id}
                  onClick={() => handleSelectStudent(s)}
                  className={`w-full text-left px-4 py-2 text-sm hover:bg-gray-50 border-b last:border-b-0 ${selectedStudent?.id === s.id ? 'bg-[#DBCFFF]' : ''}`}
                >
                  <span className="flex items-center gap-1.5">
                    {personName(s.person)}
                    {s.seniority_months != null && (
                      <span className="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
                        {s.seniority_months}m
                      </span>
                    )}
                  </span>
                  <span className="text-xs text-gray-500 ml-0">CI: {s.person?.ci || 'N/A'}</span>
                </button>
              ))}
            </div>
          )}

          {selectedStudent && (
            <div className="bg-gray-50 rounded-lg p-4 space-y-3">
              <div className="flex items-center gap-2">
                <p className="text-sm font-medium text-gray-900">{personName(selectedStudent.person)}</p>
                {selectedStudent.seniority_months != null && (
                  <span className="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700">
                    {selectedStudent.seniority_months} meses de antigüedad
                  </span>
                )}
              </div>

              {activeEnrollments.length > 0 && (
                <Select
                  label="Inscripción"
                  value={form.enrollment_id}
                  onChange={e => setForm(f => ({ ...f, enrollment_id: e.target.value }))}
                  options={activeEnrollments.map(e => ({
                    value: e.id,
                    label: `${e.group?.name} - ${e.plan?.name} (vence: ${e.end_date})`,
                  }))}
                />
              )}
            </div>
          )}

          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Monto original"
              type="number"
              step="0.01"
              value={form.original_amount}
              onChange={e => setForm(f => ({ ...f, original_amount: e.target.value }))}
            />
            <Input
              label="Monto a pagar"
              type="number"
              step="0.01"
              required
              value={form.amount}
              onChange={e => setForm(f => ({ ...f, amount: e.target.value }))}
            />
          </div>

          <Select
            label="Método de pago"
            value={form.payment_method}
            onChange={e => setForm(f => ({ ...f, payment_method: e.target.value as 'cash' | 'card' | 'transfer' | 'other' }))}
            options={PAYMENT_METHODS}
          />

          {selectedStudent && filteredPromotions.length > 0 && (
            <Select
              label="Promoción (opcional)"
              value={form.promotion_id}
              onChange={e => setForm(f => ({ ...f, promotion_id: e.target.value }))}
              options={[
                { value: '', label: 'Sin promoción' },
                ...filteredPromotions.map(p => ({
                  value: String(p.id),
                  label: `${p.name} - ${p.type === 'percentage' ? `${p.value}%` : `Bs ${p.value}`}`,
                })),
              ]}
            />
          )}

          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => { setShowForm(false); resetForm(); }}>Cancelar</Button>
            <Button onClick={handleCreate} disabled={creating}>
              {creating ? <><Spinner size="sm" className="inline mr-1" /> Registrando...</> : 'Registrar Pago'}
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
