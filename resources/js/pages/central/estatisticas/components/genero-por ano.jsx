import {
  Bar,
  BarChart,
  CartesianGrid,
  Legend,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { cores, fmt } from './utils';

export function GeneroPorAno({ dados = [] }) {
  if (dados.length === 0) {
    return (
      <p className="py-10 text-center text-sm text-muted-foreground">
        Sem matrículas registadas.
      </p>
    );
  }

  return (
    <ResponsiveContainer width="100%" height={270}>
      <BarChart data={dados}>
        <CartesianGrid vertical={false} strokeOpacity={0.2} />
        <XAxis dataKey="ano" tickLine={false} axisLine={false} />
        <YAxis
          tickLine={false}
          axisLine={false}
          width={44}
          tickFormatter={fmt}
        />
        <Tooltip
          cursor={false}
          formatter={(v) => fmt(v)}
          contentStyle={{ borderRadius: 0 }}
        />
        <Legend verticalAlign="bottom" iconType="circle" />
        <Bar
          dataKey="rapazes"
          name="Masculino"
          fill={cores.rapazes}
          maxBarSize={28}
        />
        <Bar
          dataKey="raparigas"
          name="Feminino"
          fill={cores.raparigas}
          maxBarSize={28}
        />
      </BarChart>
    </ResponsiveContainer>
  );
}
