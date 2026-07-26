import { useState } from 'react';
import { useAuth } from './hooks/useAuth';
import { useBarcodeListener } from './hooks/useBarcodeListener';
import { Layout } from './components/Layout';
import { LoadingOverlay } from './components/ui/Spinner';
import { LoginPage } from './pages/LoginPage';
import { DashboardPage } from './pages/DashboardPage';
import { CashSessionPage } from './pages/CashSessionPage';
import { StudentsPage } from './pages/StudentsPage';
import { EnrollmentWizard } from './pages/EnrollmentWizardPage';
import { ProductsPage } from './pages/ProductsPage';
import { AttendancePage } from './pages/AttendancePage';
import { GroupsPage } from './pages/GroupsPage';
import { PaymentsPage } from './pages/PaymentsPage';
import { PosTerminalPage } from './pages/PosTerminalPage';
import { InventoryPage } from './pages/InventoryPage';
import { SuppliersPage } from './pages/SuppliersPage';
import { ReportsPage } from './pages/ReportsPage';
import { EmployeesPage } from './pages/EmployeesPage';
import { PromotionsPage } from './pages/PromotionsPage';
import { PayrollPage } from './pages/PayrollPage';
import { BackupPage } from './pages/BackupPage';
import { SettingsPage } from './pages/SettingsPage';
import { SchedulesPage } from './pages/SchedulesPage';
import { EmployeeDetailPage } from './pages/EmployeeDetailPage';

function App() {
  const { user, loading, login, logout } = useAuth();
  const [currentPage, setCurrentPage] = useState('dashboard');
  const [selectedEmployeeId, setSelectedEmployeeId] = useState<number | null>(null);

  useBarcodeListener();

  if (loading) {
    return <LoadingOverlay message="Cargando sistema..." />;
  }

  if (!user) {
    return <LoginPage onLogin={login} />;
  }

  const handleNavigate = (page: string) => {
    setCurrentPage(page);
    setSelectedEmployeeId(null);
  };

  const handleViewEmployee = (employeeId: number) => {
    setSelectedEmployeeId(employeeId);
    setCurrentPage('employee-detail');
  };

  const renderPage = () => {
    switch (currentPage) {
      case 'dashboard':
        return <DashboardPage user={user} />;
      case 'cash':
        return <CashSessionPage userRole={user.role} />;
      case 'students':
        return <StudentsPage userRole={user.role} />;
      case 'enrollment':
        return <EnrollmentWizard userRole={user.role} />;
      case 'products':
        return <ProductsPage userRole={user.role} />;
      case 'attendance':
        return <AttendancePage userRole={user.role} />;
      case 'groups':
        return <GroupsPage />;
      case 'payments':
        return <PaymentsPage />;
      case 'pos':
        return <PosTerminalPage />;
      case 'inventory':
        return <InventoryPage />;
      case 'suppliers':
        return <SuppliersPage />;
      case 'reports':
        return <ReportsPage />;
      case 'employees':
        return <EmployeesPage onViewEmployee={handleViewEmployee} />;
      case 'employee-detail':
        return selectedEmployeeId ? (
          <EmployeeDetailPage employeeId={selectedEmployeeId} onBack={() => handleNavigate('employees')} />
        ) : (
          <EmployeesPage onViewEmployee={handleViewEmployee} />
        );
      case 'promotions':
        return <PromotionsPage />;
      case 'payroll':
        return <PayrollPage userRole={user.role} />;
      case 'schedules':
        return <SchedulesPage />;
      case 'backup':
        return <BackupPage userRole={user.role} />;
      case 'settings':
        return <SettingsPage />;
      default:
        return <DashboardPage user={user} />;
    }
  };

  return (
    <Layout user={user} onLogout={logout} currentPage={currentPage} onNavigate={handleNavigate}>
      {renderPage()}
    </Layout>
  );
}

export default App;
