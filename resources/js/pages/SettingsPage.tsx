import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Spinner } from '../components/ui/Spinner';
import { Modal } from '../components/ui/Modal';
import { useToast } from '../components/ui/Toast';
import { settingsApi } from '../services/api';
import type { Setting } from '../lib/types';

const GROUP_LABELS: Record<string, string> = {
  academia: 'Academia',
  store: 'Tienda',
  general: 'General',
  notifications: 'Notificaciones',
  appearance: 'Apariencia',
};

const SELECT_OPTIONS: Record<string, { value: string; label: string }[]> = {
  payment_method: [
    { value: 'cash', label: 'Efectivo' },
    { value: 'card', label: 'Tarjeta' },
    { value: 'transfer', label: 'Transferencia' },
  ],
  shift: [
    { value: 'morning', label: 'Mañana' },
    { value: 'afternoon', label: 'Tarde' },
    { value: 'evening', label: 'Noche' },
  ],
};

function isBooleanValue(v: string) {
  return v === 'true' || v === 'false';
}

function Toggle({ checked, onChange }: { checked: boolean; onChange: () => void }) {
  return (
    <button
      type="button"
      onClick={onChange}
      className={`relative inline-flex h-6 w-11 items-center rounded-full transition-colors ${
        checked ? 'bg-[#36D99C]' : 'bg-gray-300'
      }`}
    >
      <span
        className={`inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform ${
          checked ? 'translate-x-6' : 'translate-x-1'
        }`}
      />
    </button>
  );
}

export function SettingsPage() {
  const [settings, setSettings] = useState<Setting[]>([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [editedValues, setEditedValues] = useState<Record<string, string>>({});
  const [collapsed, setCollapsed] = useState<Record<string, boolean>>({});
  const [resetModalOpen, setResetModalOpen] = useState(false);
  const { toast } = useToast();

  const fetchSettings = async () => {
    setLoading(true);
    try {
      const result = await settingsApi.list();
      setSettings(result);
      const initial: Record<string, string> = {};
      result.forEach(s => { initial[s.key] = s.value; });
      setEditedValues(initial);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { fetchSettings(); }, []);

  const grouped = settings.reduce<Record<string, Setting[]>>((acc, s) => {
    const g = s.group || 'general';
    if (!acc[g]) acc[g] = [];
    acc[g].push(s);
    return acc;
  }, {});

  const handleChange = (key: string, value: string) =>
    setEditedValues(prev => ({ ...prev, [key]: value }));

  const handleSave = async () => {
    setSaving(true);
    try {
      const changed = settings
        .filter(s => editedValues[s.key] !== s.value)
        .map(s => ({ key: s.key, value: editedValues[s.key] }));
      if (changed.length === 0) {
        toast('info', 'No hay cambios para guardar');
        return;
      }
      await settingsApi.update(changed);
      toast('success', `${changed.length} ajuste(s) actualizado(s)`);
      fetchSettings();
    } catch {
      toast('error', 'Error al guardar ajustes');
    } finally {
      setSaving(false);
    }
  };

  const handleReset = async () => {
    setSaving(true);
    try {
      const defaults = settings.map(s => ({ key: s.key, value: '' }));
      await settingsApi.update(defaults);
      toast('success', 'Ajustes restablecidos');
      setResetModalOpen(false);
      fetchSettings();
    } catch {
      toast('error', 'Error al restablecer ajustes');
    } finally {
      setSaving(false);
    }
  };

  const toggleGroup = (group: string) =>
    setCollapsed(prev => ({ ...prev, [group]: !prev[group] }));

  const hasChanges = settings.some(s => editedValues[s.key] !== s.value);

  if (loading) {
    return <div className="flex justify-center py-20"><Spinner /></div>;
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Ajustes del Sistema</CardTitle>
        <div className="flex gap-2">
          <Button variant="secondary" onClick={() => setResetModalOpen(true)}>
            Restablecer
          </Button>
          <Button onClick={handleSave} disabled={!hasChanges || saving}>
            {saving ? 'Guardando...' : 'Guardar Cambios'}
          </Button>
        </div>
      </div>

      {Object.entries(grouped).map(([group, items]) => (
        <Card key={group}>
          <button
            onClick={() => toggleGroup(group)}
            className="flex w-full items-center justify-between text-left"
          >
            <h3 className="text-lg font-semibold text-gray-900">
              {GROUP_LABELS[group] || group}
            </h3>
            <svg
              className={`h-5 w-5 text-gray-500 transition-transform ${
                collapsed[group] ? '' : 'rotate-180'
              }`}
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
            </svg>
          </button>

          {!collapsed[group] && (
            <div className="space-y-4 mt-4">
              {items.map(setting => {
                const val = editedValues[setting.key] ?? setting.value;
                return (
                  <div key={setting.key} className="grid grid-cols-3 gap-4 items-center">
                    <div>
                      <label className="block text-sm font-medium text-gray-700">
                        {setting.key}
                      </label>
                      {setting.description && (
                        <p className="text-xs text-gray-500 mt-0.5">{setting.description}</p>
                      )}
                    </div>
                    <div className="col-span-2">
                      {isBooleanValue(val) ? (
                        <Toggle
                          checked={val === 'true'}
                          onChange={() =>
                            handleChange(setting.key, val === 'true' ? 'false' : 'true')
                          }
                        />
                      ) : SELECT_OPTIONS[setting.key] ? (
                        <Select
                          options={SELECT_OPTIONS[setting.key]}
                          value={val}
                          onChange={e =>
                            handleChange(setting.key, e.target.value)
                          }
                        />
                      ) : (
                        <Input
                          value={val}
                          onChange={e => handleChange(setting.key, e.target.value)}
                        />
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </Card>
      ))}

      {settings.length === 0 && (
        <Card>
          <p className="text-gray-500 text-center py-8">No hay ajustes configurados</p>
        </Card>
      )}

      <Modal isOpen={resetModalOpen} onClose={() => setResetModalOpen(false)} title="Restablecer ajustes">
        <p className="text-sm text-gray-600 mb-6">
          Esto restablecerá todos los ajustes a sus valores predeterminados. Esta acción no se puede deshacer.
        </p>
        <div className="flex justify-end gap-2">
          <Button variant="secondary" onClick={() => setResetModalOpen(false)}>
            Cancelar
          </Button>
          <Button variant="danger" loading={saving} onClick={handleReset}>
            Restablecer
          </Button>
        </div>
      </Modal>
    </div>
  );
}
