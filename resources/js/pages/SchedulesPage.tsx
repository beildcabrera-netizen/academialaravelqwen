import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { schedulesApi, employeesApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { TeacherSchedule, Employee } from '../lib/types';
import { employeeName, DAY_NAMES } from '../lib/types';

export function SchedulesPage() {
  const [schedules, setSchedules] = useState<TeacherSchedule[]>([]);
  const [employees, setEmployees] = useState<Employee[]>([]);
  const [continuousShifts, setContinuousShifts] = useState<Array<{ start: string; end: string; groups: Array<{ group_id: number; group_name: string }> }>>([]);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [showBlockForm, setShowBlockForm] = useState(false);
  const [view, setView] = useState<'list' | 'blocks'>('list');
  const [selectedEmployee, setSelectedEmployee] = useState('');
  const { toast } = useToast();

  const [form, setForm] = useState({
    employee_id: '',
    day_of_week: '1',
    start_time: '08:00',
    end_time: '10:00',
    group_id: '',
  });

  const [blockForm, setBlockForm] = useState({
    employee_id: '',
    day_of_week: '1',
    start_time: '08:00',
    end_time: '12:00',
  });

  const fetchData = async () => {
    setLoading(true);
    try {
      const [schedulesResult, employeesResult] = await Promise.all([
        schedulesApi.list({ per_page: 100 }),
        employeesApi.list({ per_page: 100 }),
      ]);
      setSchedules(schedulesResult.data);
      setEmployees(employeesResult.data);
    } finally {
      setLoading(false);
    }
  };

  const fetchContinuousShifts = async (employeeId: number) => {
    try {
      const shifts = await schedulesApi.continuousShifts(employeeId);
      setContinuousShifts(shifts);
    } catch {
      setContinuousShifts([]);
    }
  };

  useEffect(() => { fetchData(); }, []);

  useEffect(() => {
    if (selectedEmployee) {
      fetchContinuousShifts(Number(selectedEmployee));
    } else {
      setContinuousShifts([]);
    }
  }, [selectedEmployee]);

  const handleCreateSchedule = async () => {
    if (!form.employee_id || !form.start_time || !form.end_time) {
      toast('error', 'Complete todos los campos obligatorios');
      return;
    }
    try {
      await schedulesApi.create({
        employee_id: Number(form.employee_id),
        day_of_week: Number(form.day_of_week),
        start_time: form.start_time,
        end_time: form.end_time,
        group_id: form.group_id ? Number(form.group_id) : null,
      });
      toast('success', 'Horario creado');
      setShowForm(false);
      setForm({ employee_id: '', day_of_week: '1', start_time: '08:00', end_time: '10:00', group_id: '' });
      fetchData();
    } catch {
      toast('error', 'Error al crear horario');
    }
  };

  const handleCreateBlock = async () => {
    if (!blockForm.employee_id || !blockForm.start_time || !blockForm.end_time) {
      toast('error', 'Complete todos los campos obligatorios');
      return;
    }
    try {
      await schedulesApi.createTeacherBlock({
        employee_id: Number(blockForm.employee_id),
        day_of_week: Number(blockForm.day_of_week),
        start_time: blockForm.start_time,
        end_time: blockForm.end_time,
      });
      toast('success', 'Bloque de profesor creado');
      setShowBlockForm(false);
      setBlockForm({ employee_id: '', day_of_week: '1', start_time: '08:00', end_time: '12:00' });
      fetchData();
    } catch {
      toast('error', 'Error al crear bloque');
    }
  };

  const handleDelete = async (id: number) => {
    if (!confirm('Eliminar este horario?')) return;
    try {
      await schedulesApi.deleteTeacherBlock(id);
      toast('success', 'Horario eliminado');
      fetchData();
    } catch {
      toast('error', 'Error al eliminar');
    }
  };

  const filteredSchedules = selectedEmployee
    ? schedules.filter(s => s.employee_id === Number(selectedEmployee))
    : schedules;

  const columns = [
    {
      key: 'employee',
      header: 'Profesor',
      render: (s: TeacherSchedule) => employeeName(s.employee),
    },
    {
      key: 'day',
      header: 'Dia',
      render: (s: TeacherSchedule) => DAY_NAMES[s.day_of_week] || String(s.day_of_week),
    },
    { key: 'start_time', header: 'Entrada', render: (s: TeacherSchedule) => s.start_time?.substring(0, 5) || '-' },
    { key: 'end_time', header: 'Salida', render: (s: TeacherSchedule) => s.end_time?.substring(0, 5) || '-' },
    {
      key: 'group',
      header: 'Grupo',
      render: (s: TeacherSchedule) => s.group?.name || '-',
    },
    {
      key: 'actions',
      header: '',
      render: (s: TeacherSchedule) => (
        <Button size="sm" variant="danger" onClick={() => handleDelete(s.id)}>Eliminar</Button>
      ),
    },
  ];

  const employeeOptions = employees.map(e => ({ value: String(e.id), label: employeeName(e) }));

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Horarios de Profesores</CardTitle>
        <div className="flex gap-2">
          <Button variant="secondary" onClick={() => setShowBlockForm(true)}>Crear Bloque</Button>
          <Button onClick={() => setShowForm(true)}>Crear Horario</Button>
        </div>
      </div>

      <div className="flex gap-4 items-end">
        <div className="w-72">
          <Select
            label="Filtrar por profesor"
            value={selectedEmployee}
            onChange={e => setSelectedEmployee(e.target.value)}
            options={[{ value: '', label: 'Todos los profesores' }, ...employeeOptions]}
          />
        </div>
        <div className="flex gap-1 bg-gray-100 rounded-lg p-1">
          <button
            onClick={() => setView('list')}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${view === 'list' ? 'bg-white shadow text-[#6236FF]' : 'text-gray-600 hover:text-gray-900'}`}
          >
            Lista
          </button>
          <button
            onClick={() => setView('blocks')}
            className={`px-4 py-2 rounded-lg text-sm font-medium transition-colors ${view === 'blocks' ? 'bg-white shadow text-[#6236FF]' : 'text-gray-600 hover:text-gray-900'}`}
          >
            Turnos Continuos
          </button>
        </div>
      </div>

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : view === 'list' ? (
          <Table columns={columns} data={filteredSchedules} emptyMessage="No hay horarios registrados" />
        ) : (
          <div className="space-y-4">
            {continuousShifts.length === 0 ? (
              <p className="text-sm text-gray-500 text-center py-8">
                {selectedEmployee ? 'No hay turnos continuos para este profesor' : 'Seleccione un profesor para ver turnos continuos'}
              </p>
            ) : (
              continuousShifts.map((shift, idx) => (
                <div key={idx} className="border rounded-lg p-4 hover:shadow-sm transition-shadow">
                  <div className="flex items-center justify-between mb-2">
                    <div className="flex items-center gap-3">
                      <span className="px-3 py-1 bg-[#6236FF]/10 text-[#6236FF] rounded-full text-sm font-medium">
                        {DAY_NAMES[Number(shift.start.split(' ')[0]?.split(':')[0]) - 1] || 'N/A'}
                      </span>
                      <span className="text-sm font-medium text-gray-900">
                        {shift.start.split(' ')[1]?.substring(0, 5)} - {shift.end.split(' ')[1]?.substring(0, 5)}
                      </span>
                    </div>
                    <span className="text-xs text-gray-500">
                      {shift.groups.length} grupo{shift.groups.length !== 1 ? 's' : ''}
                    </span>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {shift.groups.map(g => (
                      <span key={g.group_id} className="px-2 py-1 bg-gray-100 rounded text-xs text-gray-700">
                        {g.group_name}
                      </span>
                    ))}
                  </div>
                </div>
              ))
            )}
          </div>
        )}
      </Card>

      {/* Create Schedule Modal */}
      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="Crear Horario" size="md">
        <div className="space-y-4">
          <Select
            label="Profesor"
            required
            value={form.employee_id}
            onChange={e => setForm(f => ({ ...f, employee_id: e.target.value }))}
            options={employeeOptions}
            placeholder="Seleccionar profesor"
          />
          <Select
            label="Dia de la semana"
            value={form.day_of_week}
            onChange={e => setForm(f => ({ ...f, day_of_week: e.target.value }))}
            options={DAY_NAMES.map((name, i) => ({ value: String(i), label: name }))}
          />
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Hora de entrada"
              type="time"
              required
              value={form.start_time}
              onChange={e => setForm(f => ({ ...f, start_time: e.target.value }))}
            />
            <Input
              label="Hora de salida"
              type="time"
              required
              value={form.end_time}
              onChange={e => setForm(f => ({ ...f, end_time: e.target.value }))}
            />
          </div>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForm(false)}>Cancelar</Button>
            <Button onClick={handleCreateSchedule}>Crear Horario</Button>
          </div>
        </div>
      </Modal>

      {/* Create Block Modal */}
      <Modal isOpen={showBlockForm} onClose={() => setShowBlockForm(false)} title="Crear Bloque de Profesor" size="md">
        <div className="space-y-4">
          <Select
            label="Profesor"
            required
            value={blockForm.employee_id}
            onChange={e => setBlockForm(f => ({ ...f, employee_id: e.target.value }))}
            options={employeeOptions}
            placeholder="Seleccionar profesor"
          />
          <Select
            label="Dia de la semana"
            value={blockForm.day_of_week}
            onChange={e => setBlockForm(f => ({ ...f, day_of_week: e.target.value }))}
            options={DAY_NAMES.map((name, i) => ({ value: String(i), label: name }))}
          />
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="Hora de inicio"
              type="time"
              required
              value={blockForm.start_time}
              onChange={e => setBlockForm(f => ({ ...f, start_time: e.target.value }))}
            />
            <Input
              label="Hora de fin"
              type="time"
              required
              value={blockForm.end_time}
              onChange={e => setBlockForm(f => ({ ...f, end_time: e.target.value }))}
            />
          </div>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowBlockForm(false)}>Cancelar</Button>
            <Button onClick={handleCreateBlock}>Crear Bloque</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
