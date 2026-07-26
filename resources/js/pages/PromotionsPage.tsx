import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { promotionsApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { AcademicPromotion } from '../lib/types';

export function PromotionsPage() {
  const [promotions, setPromotions] = useState<AcademicPromotion[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState<AcademicPromotion | null>(null);
  const [showDeleteModal, setShowDeleteModal] = useState<AcademicPromotion | null>(null);
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [filters, setFilters] = useState({ search: '', type: '', is_active: '', applies_to: '' });

  const [form, setForm] = useState({
    name: '', code: '', type: 'percentage' as 'percentage' | 'fixed', value: '', applies_to: 'enrollment',
    valid_from: '', valid_until: '', max_uses: '', min_seniority_months: '', max_seniority_months: '', is_active: true,
  });

  const fetchData = async (p = 1) => {
    setLoading(true);
    try {
      const params: Record<string, string | number> = { page: p, per_page: 15 };
      if (filters.search) params.search = filters.search;
      if (filters.type) params.type = filters.type;
      if (filters.is_active) params.is_active = filters.is_active;
      if (filters.applies_to) params.applies_to = filters.applies_to;
      const result = await promotionsApi.list(params);
      setPromotions(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { fetchData(page); }, [page, filters.search, filters.type, filters.is_active, filters.applies_to]);
  useEffect(() => { setPage(1); }, [filters.search, filters.type, filters.is_active, filters.applies_to]);

  const openCreate = () => {
    setEditing(null);
    setForm({ name: '', code: '', type: 'percentage', value: '', applies_to: 'enrollment', valid_from: '', valid_until: '', max_uses: '', min_seniority_months: '', max_seniority_months: '', is_active: true });
    setShowForm(true);
  };

  const openEdit = (p: AcademicPromotion) => {
    setEditing(p);
    setForm({
      name: p.name, code: p.code || '', type: p.type, value: String(p.value), applies_to: p.applies_to,
      valid_from: p.valid_from, valid_until: p.valid_until, max_uses: p.max_uses ? String(p.max_uses) : '',
      min_seniority_months: p.min_seniority_months ? String(p.min_seniority_months) : '',
      max_seniority_months: p.max_seniority_months ? String(p.max_seniority_months) : '', is_active: p.is_active,
    });
    setShowForm(true);
  };

  const handleSave = async () => {
    if (!form.name || !form.value || !form.valid_from || !form.valid_until) {
      toast('error', 'Complete los campos obligatorios');
      return;
    }
    try {
      const payload = {
        name: form.name, code: form.code || null, type: form.type, value: Number(form.value),
        applies_to: form.applies_to, valid_from: form.valid_from, valid_until: form.valid_until,
        max_uses: form.max_uses ? Number(form.max_uses) : null,
        min_seniority_months: form.min_seniority_months ? Number(form.min_seniority_months) : null,
        max_seniority_months: form.max_seniority_months ? Number(form.max_seniority_months) : null,
        is_active: form.is_active,
      };
      if (editing) { await promotionsApi.update(editing.id, payload); toast('success', 'Promocion actualizada'); }
      else { await promotionsApi.create(payload); toast('success', 'Promocion creada'); }
      setShowForm(false);
      fetchData(page);
    } catch { toast('error', 'Error al guardar'); }
  };

  const handleDelete = async () => {
    if (!showDeleteModal) return;
    try {
      await promotionsApi.remove(showDeleteModal.id);
      toast('success', 'Eliminada');
      setShowDeleteModal(null);
      fetchData(page);
    } catch { toast('error', 'Error al eliminar'); }
  };

  const handleToggleActive = async (p: AcademicPromotion) => {
    try {
      await promotionsApi.update(p.id, { is_active: !p.is_active });
      toast('success', p.is_active ? 'Desactivada' : 'Activada');
      fetchData(page);
    } catch { toast('error', 'Error al cambiar estado'); }
  };

  const minMonths = form.min_seniority_months ? Number(form.min_seniority_months) : null;
  const maxMonths = form.max_seniority_months ? Number(form.max_seniority_months) : null;
  const hasSeniorityFilter = minMonths !== null || maxMonths !== null;

  const columns = [
    { key: 'name', header: 'Nombre' },
    { key: 'code', header: 'Codigo', render: (p: AcademicPromotion) => p.code || '-' },
    { key: 'type', header: 'Tipo', render: (p: AcademicPromotion) => p.type === 'percentage' ? `${p.value}%` : `Bs ${p.value}` },
    { key: 'applies_to', header: 'Aplica a', render: (p: AcademicPromotion) => ({ enrollment: 'Inscripcion', plan: 'Plan', product: 'Producto' }[p.applies_to] || p.applies_to) },
    { key: 'valid_until', header: 'Vence', render: (p: AcademicPromotion) => new Date(p.valid_until).toLocaleDateString('es-VE') },
    { key: 'current_uses', header: 'Usos', render: (p: AcademicPromotion) => p.max_uses ? `${p.current_uses}/${p.max_uses}` : String(p.current_uses) },
    { key: 'is_active', header: 'Estado', render: (p: AcademicPromotion) => (
      <button onClick={() => handleToggleActive(p)} className={`px-2 py-1 rounded-full text-xs font-medium transition-colors ${p.is_active ? 'bg-[#36D99C]/10 text-[#36D99C] hover:bg-[#36D99C]/20' : 'bg-gray-100 text-gray-500 hover:bg-gray-200'}`}>
        {p.is_active ? 'Activa' : 'Inactiva'}
      </button>
    )},
    { key: 'actions', header: '', render: (p: AcademicPromotion) => (
      <div className="flex gap-1">
        <Button size="sm" variant="ghost" onClick={() => openEdit(p)}>Editar</Button>
        <Button size="sm" variant="danger" onClick={() => setShowDeleteModal(p)}>Eliminar</Button>
      </div>
    )},
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Promociones</CardTitle>
        <Button onClick={openCreate}>Crear Promocion</Button>
      </div>

      <Card>
        <div className="p-4 border-b border-gray-100">
          <div className="grid grid-cols-4 gap-3">
            <Input placeholder="Buscar nombre o codigo..." value={filters.search} onChange={e => setFilters(f => ({ ...f, search: e.target.value }))} />
            <Select value={filters.type} onChange={e => setFilters(f => ({ ...f, type: e.target.value }))}
              options={[{ value: '', label: 'Todos los tipos' }, { value: 'percentage', label: 'Porcentaje' }, { value: 'fixed', label: 'Monto fijo' }]} />
            <Select value={filters.is_active} onChange={e => setFilters(f => ({ ...f, is_active: e.target.value }))}
              options={[{ value: '', label: 'Todos los estados' }, { value: '1', label: 'Activa' }, { value: '0', label: 'Inactiva' }]} />
            <Select value={filters.applies_to} onChange={e => setFilters(f => ({ ...f, applies_to: e.target.value }))}
              options={[{ value: '', label: 'Todas las areas' }, { value: 'enrollment', label: 'Inscripcion' }, { value: 'plan', label: 'Plan' }, { value: 'product', label: 'Producto' }]} />
          </div>
        </div>
        {loading ? <div className="flex justify-center py-8"><Spinner /></div> : (
          <>
            <Table columns={columns} data={promotions} emptyMessage="No hay promociones" />
            {pagination && <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />}
          </>
        )}
      </Card>

      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editing ? 'Editar Promocion' : 'Crear Promocion'} size="lg">
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-4">
            <Input label="Nombre" required value={form.name} onChange={e => setForm(f => ({ ...f, name: e.target.value }))} />
            <Input label="Codigo (opcional)" value={form.code} onChange={e => setForm(f => ({ ...f, code: e.target.value }))} />
          </div>
          <div className="grid grid-cols-3 gap-4">
            <Select label="Tipo" value={form.type} onChange={e => setForm(f => ({ ...f, type: e.target.value as 'percentage' | 'fixed' }))}
              options={[{ value: 'percentage', label: 'Porcentaje (%)' }, { value: 'fixed', label: 'Monto fijo (Bs)' }]} />
            <Input label="Valor" type="number" step="0.01" required value={form.value} onChange={e => setForm(f => ({ ...f, value: e.target.value }))} />
            <Select label="Aplica a" value={form.applies_to} onChange={e => setForm(f => ({ ...f, applies_to: e.target.value }))}
              options={[{ value: 'enrollment', label: 'Inscripcion' }, { value: 'plan', label: 'Plan' }, { value: 'product', label: 'Producto' }]} />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input label="Valido desde" type="date" required value={form.valid_from} onChange={e => setForm(f => ({ ...f, valid_from: e.target.value }))} />
            <Input label="Valido hasta" type="date" required value={form.valid_until} onChange={e => setForm(f => ({ ...f, valid_until: e.target.value }))} />
          </div>
          <div className="grid grid-cols-3 gap-4">
            <Input label="Maximo de usos" type="number" value={form.max_uses} onChange={e => setForm(f => ({ ...f, max_uses: e.target.value }))} hint="Vacio = ilimitado" />
            <Input label="Antiguedad min (meses)" type="number" value={form.min_seniority_months} onChange={e => setForm(f => ({ ...f, min_seniority_months: e.target.value }))} />
            <Input label="Antiguedad max (meses)" type="number" value={form.max_seniority_months} onChange={e => setForm(f => ({ ...f, max_seniority_months: e.target.value }))} />
          </div>
          {hasSeniorityFilter && (
            <div className="p-3 rounded-lg bg-[#6236FF]/5 border border-[#6236FF]/20">
              <p className="text-sm font-medium text-[#6236FF]">Vista previa de validacion</p>
              <p className="text-xs text-gray-600 mt-1">
                Solo estudiantes con antiguedad
                {minMonths !== null && ` >= ${minMonths} meses`}
                {minMonths !== null && maxMonths !== null && ' y'}
                {maxMonths !== null && ` <= ${maxMonths} meses`}
                {' '}seran elegibles para esta promocion.
              </p>
            </div>
          )}
          <label className="flex items-center gap-2">
            <input type="checkbox" checked={form.is_active} onChange={e => setForm(f => ({ ...f, is_active: e.target.checked }))} className="rounded" />
            <span className="text-sm text-gray-700">Activa</span>
          </label>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForm(false)}>Cancelar</Button>
            <Button onClick={handleSave}>{editing ? 'Actualizar' : 'Crear'}</Button>
          </div>
        </div>
      </Modal>

      <Modal isOpen={!!showDeleteModal} onClose={() => setShowDeleteModal(null)} title="Eliminar promocion" size="sm">
        <p className="text-sm text-gray-600">
          Estas seguro de eliminar la promocion <strong>{showDeleteModal?.name}</strong>? Esta accion no se puede deshacer.
        </p>
        <div className="flex justify-end gap-3 pt-4">
          <Button variant="secondary" onClick={() => setShowDeleteModal(null)}>Cancelar</Button>
          <Button variant="danger" onClick={handleDelete}>Eliminar</Button>
        </div>
      </Modal>
    </div>
  );
}
