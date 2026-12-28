import { MetricItem } from './item';
import { METRICS_CONFIG } from '@/utils/metrics';

export function MetricsBar({ metrics, canViewProfessores = true }) {
  if (!metrics) return null;

  return (
    <div className="grid grid-cols-2 gap-2 md:grid-cols-2 md:gap-4 lg:grid-cols-4">
      {METRICS_CONFIG.map(({ id, label, href }) => (
        <MetricItem
          key={id}
          label={label}
          value={metrics[id] ?? 0}
          href={href}
          disabled={id === 'totalProfessores' && !canViewProfessores}
        />
      ))}
    </div>
  );
}
