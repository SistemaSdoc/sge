import { Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { ArrowUpRight } from 'lucide-react';
import { index as horariosIndex } from '@/actions/App/Http/Controllers/Tenant/HorarioController';
import { GreetingHeader } from './components/greeting-header';
import { getGreeting, getTodayFormatted } from '@/utils/greeting';
import { DashboardSummary } from './components/dashboard-summary';
import { ProximasAulas } from './components/proximas-aulas';
import { AvisosEventos } from './components/avisos-eventos';
import { DashboardPanel } from '@/components/dashboard-panel';
import { PrazosAlertaProfessor } from '@/components/prazos-alerta-professor';
import { setMobileHeader } from '@/utils/mobile-header';

export default function ProfessorDashboard({
  prazosAlerta = [],
  proximasAulas = [],
  avisos = [],
}) {
  const { auth } = usePage().props;
  const greeting = getGreeting();
  const todayFormatted = getTodayFormatted();

  const alertas = Array.isArray(prazosAlerta) ? prazosAlerta : [];

  setMobileHeader({ title: 'Dashboard' });
  return (
    <div className="p-6 space-y-6">
      <GreetingHeader
        greeting={greeting}
        userName={auth?.user?.nome}
        todayFormatted={todayFormatted}
      />

      {/* ← Alerta de prazos: no topo, DENTRO dos DashboardPanel */}
      <PrazosAlertaProfessor prazos={alertas} /> 

      <DashboardSummary aulas={proximasAulas} />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <DashboardPanel
          title="Próximas Aulas"
          description="Aulas programadas para os próximos dias"
          colSpan="lg:col-span-3"
          headerAction={
            <Button asChild variant="outline" size="sm" className="shrink-0">
              <Link href={horariosIndex().url}>
                Ver horário <ArrowUpRight />
              </Link>
            </Button>
          }
        >
          <ProximasAulas data={proximasAulas} />
        </DashboardPanel>

        <DashboardPanel
          title="Avisos & Eventos"
          description="Avisos e eventos importantes"
          colSpan="lg:col-span-2"
        >
          <AvisosEventos data={avisos} />
        </DashboardPanel>
      </div>
    </div>
  );
}
