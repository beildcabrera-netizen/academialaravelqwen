import { useState, useEffect } from 'react';
import { enrollmentWizardApi, studentsApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Spinner } from '../components/ui/Spinner';
import type { AcademicPlan, AcademicGroup, Student } from '../lib/types';

interface EnrollmentWizardProps {
  userRole: string;
}

export function EnrollmentWizard({ userRole: _userRole }: EnrollmentWizardProps) {
  const [currentStep, setCurrentStep] = useState(1);
  const [plans, setPlans] = useState<AcademicPlan[]>([]);
  const [groups, setGroups] = useState<AcademicGroup[]>([]);
  const [selectedPlan, setSelectedPlan] = useState<number | null>(null);
  const [selectedGroup, setSelectedGroup] = useState<number | null>(null);
  const [studentSearch, setStudentSearch] = useState('');
  const [selectedStudent, setSelectedStudent] = useState<Student | null>(null);
  const [studentSearchResults, setStudentSearchResults] = useState<Student[]>([]);
  const [loading, setLoading] = useState(false);
  const { toast } = useToast();

  useEffect(() => {
    fetchPlans();
  }, []);

  const fetchPlans = async () => {
    try {
      const data = await enrollmentWizardApi.getPlans();
      setPlans(data as AcademicPlan[]);
    } catch {
      toast('error', 'Error al cargar planes');
    }
  };

  const fetchGroups = async (planId: number) => {
    try {
      const data = await enrollmentWizardApi.getAvailableGroups(planId);
      setGroups(data as AcademicGroup[]);
    } catch {
      toast('error', 'Error al cargar grupos');
    }
  };

  const searchStudents = async (query: string) => {
    if (query.length < 2) {
      setStudentSearchResults([]);
      return;
    }
    try {
      const result = await studentsApi.list({ search: query, per_page: 10 });
      setStudentSearchResults(result.data);
    } catch {
      toast('error', 'Error al buscar estudiantes');
    }
  };

  const handlePlanSelect = (planId: number) => {
    setSelectedPlan(planId);
    setSelectedGroup(null);
    fetchGroups(planId);
    setCurrentStep(2);
  };

  const handleGroupSelect = (groupId: number) => {
    setSelectedGroup(groupId);
    setCurrentStep(3);
  };

  const handleStudentSelect = (student: Student) => {
    setSelectedStudent(student);
    setStudentSearch('');
    setStudentSearchResults([]);
  };

  const handleCompleteEnrollment = async () => {
    if (!selectedStudent || !selectedGroup) return;
    setLoading(true);
    try {
      await enrollmentWizardApi.complete({
        student_id: selectedStudent.id,
        group_id: selectedGroup,
        start_date: new Date().toISOString().split('T')[0],
      });
      toast('success', 'Inscripcion completada correctamente');
      setCurrentStep(4);
    } catch (error: any) {
      toast('error', error.response?.data?.message || 'Error al completar inscripcion');
    } finally {
      setLoading(false);
    }
  };

  const steps = [
    { number: 1, title: 'Estudiante' },
    { number: 2, title: 'Plan' },
    { number: 3, title: 'Grupo' },
    { number: 4, title: 'Confirmar' },
  ];

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-bold text-gray-900">Inscripcion de Alumno</h1>

      {/* Step indicators */}
      <div className="flex items-center justify-between">
        {steps.map((step, index) => (
          <div key={step.number} className="flex items-center">
            <div className={`flex items-center justify-center w-10 h-10 rounded-full font-medium text-sm ${
              currentStep >= step.number ? 'bg-[#6236FF] text-white' : 'bg-gray-200 text-gray-600'
            }`}>
              {currentStep > step.number ? (
                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" /></svg>
              ) : step.number}
            </div>
            <span className="ml-2 text-sm font-medium text-gray-700">{step.title}</span>
            {index < steps.length - 1 && <div className={`w-16 h-0.5 mx-3 ${currentStep > step.number ? 'bg-[#6236FF]' : 'bg-gray-200'}`} />}
          </div>
        ))}
      </div>

      {/* Step 1: Student */}
      {currentStep === 1 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Buscar Estudiante</h2>
          <div className="relative">
            <Input
              placeholder="Buscar por nombre, apellido o cedula..."
              value={studentSearch}
              onChange={(e) => { setStudentSearch(e.target.value); searchStudents(e.target.value); }}
            />
            {studentSearchResults.length > 0 && (
              <div className="absolute z-10 w-full bg-white border border-gray-300 rounded-lg mt-1 max-h-60 overflow-auto shadow-lg">
                {studentSearchResults.map((student) => (
                  <button key={student.id} onClick={() => handleStudentSelect(student)} className="w-full px-4 py-3 text-left hover:bg-gray-50 border-b last:border-b-0">
                    <div className="font-medium text-sm text-gray-900">{student.person?.first_name} {student.person?.last_name}</div>
                    <div className="text-xs text-gray-500">CI: {student.person?.ci}</div>
                  </button>
                ))}
              </div>
            )}
          </div>
          {selectedStudent && (
            <div className="mt-4 p-4 bg-[#36D99C]/10 border border-[#36D99C]/30 rounded-lg">
              <p className="text-sm font-medium text-gray-900">{selectedStudent.person?.first_name} {selectedStudent.person?.last_name}</p>
              <p className="text-xs text-gray-500">CI: {selectedStudent.person?.ci}</p>
              <Button size="sm" className="mt-2" onClick={() => setCurrentStep(2)}>Continuar</Button>
            </div>
          )}
        </div>
      )}

      {/* Step 2: Plan */}
      {currentStep === 2 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Seleccionar Plan</h2>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
            {plans.map((plan) => (
              <button key={plan.id} onClick={() => handlePlanSelect(plan.id)} className={`p-4 border-2 rounded-lg text-left transition-colors ${selectedPlan === plan.id ? 'border-[#6236FF] bg-[#DBCFFF]/20' : 'border-gray-200 hover:border-gray-300'}`}>
                <h3 className="font-medium text-gray-900">{plan.name}</h3>
                <p className="text-sm text-gray-500 mt-1">{plan.description}</p>
                <div className="mt-2">
                  <span className="text-lg font-bold text-[#6236FF]">Bs {plan.price.toFixed(2)}</span>
                  <span className="text-sm text-gray-500 ml-2">/ {plan.duration_days} dias</span>
                </div>
              </button>
            ))}
          </div>
          <Button variant="ghost" className="mt-4" onClick={() => setCurrentStep(1)}>Volver</Button>
        </div>
      )}

      {/* Step 3: Group */}
      {currentStep === 3 && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Seleccionar Grupo</h2>
          {groups.length === 0 ? (
            <p className="text-sm text-gray-500">No hay grupos disponibles para este plan.</p>
          ) : (
            <div className="space-y-3">
              {groups.map((group) => (
                <div key={group.id} onClick={() => handleGroupSelect(group.id)} className={`p-4 border-2 rounded-lg cursor-pointer transition-colors ${selectedGroup === group.id ? 'border-[#6236FF] bg-[#DBCFFF]/20' : 'border-gray-200 hover:border-gray-300'}`}>
                  <div className="flex justify-between items-start">
                    <div>
                      <h3 className="font-medium text-gray-900">{group.name}</h3>
                      <p className="text-sm text-gray-500">Profesor: {group.professor?.person?.first_name} {group.professor?.person?.last_name}</p>
                      <p className="text-sm text-gray-500">{group.days_of_week} {group.start_time} - {group.end_time}</p>
                    </div>
                    <span className={`px-2 py-1 text-xs font-semibold rounded-full ${group.enrolled_count < group.capacity ? 'bg-[#36D99C]/20 text-[#36D99C]' : 'bg-[#FF4D4D]/20 text-[#FF4D4D]'}`}>
                      {group.enrolled_count}/{group.capacity}
                    </span>
                  </div>
                </div>
              ))}
            </div>
          )}
          <Button variant="ghost" className="mt-4" onClick={() => setCurrentStep(2)}>Volver</Button>
        </div>
      )}

      {/* Step 4: Confirm */}
      {currentStep === 4 && !loading && (
        <div className="bg-white shadow rounded-lg p-6 text-center">
          <div className="w-16 h-16 bg-[#36D99C]/20 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg className="w-8 h-8 text-[#36D99C]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M5 13l4 4L19 7" /></svg>
          </div>
          <h2 className="text-lg font-semibold text-gray-900 mb-2">Inscripcion Completada</h2>
          <p className="text-sm text-gray-500 mb-4">El estudiante ha sido inscrito correctamente.</p>
          <Button onClick={() => { setCurrentStep(1); setSelectedStudent(null); setSelectedPlan(null); setSelectedGroup(null); }}>Nueva Inscripcion</Button>
        </div>
      )}

      {currentStep === 4 && loading && (
        <div className="flex justify-center py-12"><Spinner size="lg" /></div>
      )}

      {/* Confirm step before completion */}
      {currentStep === 3 && selectedGroup && (
        <div className="bg-white shadow rounded-lg p-6">
          <h2 className="text-lg font-semibold text-gray-900 mb-4">Confirmar Inscripcion</h2>
          <div className="space-y-3">
            <div className="p-3 bg-gray-50 rounded-lg"><p className="text-sm text-gray-500">Estudiante</p><p className="font-medium">{selectedStudent?.person?.first_name} {selectedStudent?.person?.last_name}</p></div>
            <div className="p-3 bg-gray-50 rounded-lg"><p className="text-sm text-gray-500">Grupo</p><p className="font-medium">{groups.find(g => g.id === selectedGroup)?.name}</p></div>
          </div>
          <div className="flex justify-end gap-3 mt-4 pt-4 border-t">
            <Button variant="ghost" onClick={() => setCurrentStep(2)}>Volver</Button>
            <Button onClick={handleCompleteEnrollment} loading={loading}>Confirmar Inscripcion</Button>
          </div>
        </div>
      )}
    </div>
  );
}
