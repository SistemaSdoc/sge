import {
  CartesianGrid,
  Legend,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { cores, fmt } from './utils';

export function EvolucaoResultados({ dados = [] }) {
  if (dados.length === 0) {
    return (
      <p className="py-10 text-center text-sm text-muted-foreground">
        Sem resultados registados.
      </p>
    );
  }

  const linha = (chave, nome, cor) => (
    <Line
      type="monotone"
      dataKey={chave}
      name={nome}
      stroke={cor}
      strokeWidth={2.5}
      dot={{ r: 3 }}
    />
  );

  return (
    <ResponsiveContainer width="100%" height={270}>
      <LineChart data={dados}>
        <CartesianGrid vertical={false} strokeOpacity={0.2} />
        <XAxis dataKey="ano" tickLine={false} axisLine={false} />
        <YAxis
          tickLine={false}
          axisLine={false}
          width={44}
          tickFormatter={fmt}
        />
        <Tooltip formatter={(v) => fmt(v)} contentStyle={{ borderRadius: 0 }} />
        <Legend verticalAlign="bottom" iconType="circle" />
        {linha('aprovados', 'Aprovados', cores.aprovados)}
        {linha('reprovados', 'Reprovados', cores.reprovados)}
        {linha('desistentes', 'Desistentes', cores.desistentes)}
      </LineChart>
    </ResponsiveContainer>
  );
}
