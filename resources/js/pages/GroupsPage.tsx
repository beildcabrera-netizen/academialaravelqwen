import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { groupsApi, employeesApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { AcademicGroup, Employee } from '../lib/types';
import { DAY_NAMES } from '../lib/types';

export function GroupsPage() {
  const [groups, setGroups] = useState<AcademicGroup[]>([]);
  const [employees, setEmployees] = useState<Employee[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editingGroup, setEditingGroup] = useState<AcademicGroup | null>(null);
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [form, setForm] = useState({
    name: '',
    professor_id: '',
    capacity: '',
    start_time: '',
    end_time: '',
    days_of_week: '',
    tolerance_minutes: '15',
  });

  const fetchGroups = async (p = 1) => {
    setLoading(true);
    try {
      const result = await groupsApi.list({ page: p, per_page: 15 });
      setGroups(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchGroups(page);
    employeesApi.list({ per_page: 100 }).then(r => setEmployees(r.data)).catch(() => {});
  }, [page]);

  const openCreate = () => {
    setEditingGroup(null);
    setForm({ name: '', professor_id: '', capacity: '', start_time: '', end_time: '', days_of_week: '', tolerance_minutes: '15' });
    setShowForm(true);
  };

  const openEdit = (g: AcademicGroup) => {
    setEditingGroup(g);
    setForm({
      name: g.name,
      professor_id: g.professor_id ? String(g.professor_id) : '',
      capacity: String(g.capacity),
      start_time: g.start_time,
      end_time: g.end_time,
      days_of_week: g.days_of_week,
      tolerance_minutes: String(g.tolerance_minutes),
    });
    setShowForm(true);
  };

  const handleSave = async () => {
    if (!form.name || !form.capacity || !form.start_time || !form.end_time || !form.days_of_week) {
      toast('error', 'Complete todos los campos obligatorios');
      return;
    }
    try {
      const payload = {
        name: form.name,
        professor_id: form.professor_id ? Number(form.professor_id) : null,
        capacity: Number(form.capacity),
        start_time: form.start_time,
        end_time: form.end_time,
        days_of_week: form.days_of_week,
        tolerance_minutes: Number(form.tolerance_minutes),
      };
      if (editingGroup) {
        await groupsApi.update(editingGroup.id, payload);
        toast('success', 'Grupo actualizado');
      } else {
        await groupsApi.create(payload);
        toast('success', 'Grupo creado');
      }
      setShowForm(false);
      fetchGroups(page);
    } catch {
      toast('error', 'Error al guardar el grupo');
    }
  };

  const handleDelete = async (id: number) => {
    if (!confirm('Eliminar este grupo?')) return;
    try {
      await groupsApi.remove(id);
      toast('success', 'Grupo eliminado');
      fetchGroups(page);
    } catch {
      toast('error', 'Error al eliminar. Verifique que no tenga inscripciones activas.');
    }
  };

  const toggleDay = (dayIdx: number) => {
    const days = form.days_of_week ? form.days_of_week.split(',').map(Number) : [];
    const newDays = days.includes(dayIdx) ? days.filter(d => d !== dayIdx) : [...days, dayIdx].sort();
    setForm(f => ({ ...f, days_of_week: newDays.join(',') }));
  };

  const columns = [
    { key: 'name', header: 'Grupo' },
    {
      key: 'professor',
      header: 'Profesor',
      render: (g: AcademicGroup) => g.professor?.person ? `${g.professor.person.first_name} ${g.professor.person.last_name}` : 'Sin asignar',
    },
    { key: 'capacity', header: 'Cupo', render: (g: AcademicGroup) => `${g.enrolled_count}/${g.capacity}` },
    { key: 'start_time', header: 'Horario', render: (g: AcademicGroup) => `${g.start_time} - ${g.end_time}` },
    {
      key: 'days_of_week',
      header: 'Dias',
      render: (g: AcademicGroup) => g.days_of_week.split(',').map(d => DAY_NAMES[Number(d)]).join(', '),
    },
    { key: 'tolerance_minutes', header: 'Tolerancia', render: (g: AcademicGroup) => `${g.tolerance_minutes} min` },
    {
      key: 'actions',
      header: '',
      render: (g: AcademicGroup) => (
        <div className="flex gap-1">
          <Button size="sm" variant="ghost" onClick={() => openEdit(g)}>Editar</Button>
          <Button size="sm" variant="danger" onClick={() => handleDelete(g.id)}>Eliminar</Button>
        </div>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Grupos Academicos</CardTitle>
        <Button onClick={openCreate}>Crear Grupo</Button>
      </div>

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={groups} emptyMessage="No hay grupos" />
            {pagination && (
              <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />
            )}
          </>
        )}
      </Card>

      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editingGroup ? 'Editar Grupo' : 'Crear Grupo'} size="lg">
        <div className="space-y-4">
          <Input label="Nombre" required value={form.name} onChange={e => setForm(f => ({ ...f, name: e.target.value }))} placeholder="Ej: Natacion Kids A" />

          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Profesor</label>
              <select
                className="w-full px-3 py-2 border rounded-lg text-sm"
                value={form.professor_id}
                onChange={e => setForm(f => ({ ...f, professor_id: e.target.value }))}
              >
                <option value="">Sin asignar</option>
                {employees.map(e => (
                  <option key={e.id} value={e.id}>{e.person?.first_name} {e.person?.last_name}</option>
                ))}
              </select>
            </div>
            <Input label="Capacidad" type="number" required value={form.capacity} onChange={e => setForm(f => ({ ...f, capacity: e.target.value }))} />
          </div>

          <div className="grid grid-cols-2 gap-4">
            <Input label="Hora inicio" type="time" required value={form.start_time} onChange={e => setForm(f => ({ ...f, start_time: e.target.value }))} />
            <Input label="Hora fin" type="time" required value={form.end_time} onChange={e => setForm(f => ({ ...f, end_time: e.target.value }))} />
          </div>

          <Input label="Tolerancia (minutos)" type="number" value={form.tolerance_minutes} onChange={e => setForm(f => ({ ...f, tolerance_minutes: e.target.value }))} hint="Ventana de asistencia antes/despues del horario" />

          <div>
            <label className="block text-sm font-medium text-gray-700 mb-2">Dias de la semana</label>
            <div className="flex gap-2">
              {DAY_NAMES.map((name, idx) => (
                <button
                  key={idx}
                  type="button"
                  onClick={() => toggleDay(idx)}
                  className={`w-10 h-10 rounded-lg text-sm font-medium transition-colors ${
                    form.days_of_week.split(',').includes(String(idx))
                      ? 'bg-[#6236FF] text-white'
                      : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                  }`}
                >
                  {name}
                </button>
              ))}
            </div>
          </div>

          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForm(false)}>Cancelar</Button>
            <Button onClick={handleSave}>{editingGroup ? 'Actualizar' : 'Crear'}</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
