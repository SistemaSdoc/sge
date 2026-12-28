import { fmt, pctTxt } from './utils';

export function ResumoAnos({ dados = [] }) {
  if (dados.length === 0) {
    return (
      <p className="py-10 text-center text-sm text-muted-foreground">
        Sem matrículas registadas.
      </p>
    );
  }

  const cab =
    'px-3 py-2 text-right font-medium text-muted-foreground whitespace-nowrap';
  const cel = 'px-3 py-2.5 text-right tabular-nums';

  return (
    <div className="overflow-x-auto">
      <table className="w-full border-collapse text-sm">
        <thead>
          <tr className="border-b">
            <th className={`${cab} text-left`}>Ano</th>
            <th className={cab}>Masculino</th>
            <th className={cab}>Feminino</th>
            <th className={cab}>Total</th>
            <th className={cab}>Aprovados</th>
            <th className={cab}>Reprovados</th>
            <th className={cab}>Desistentes</th>
            <th className={cab}>Aprovação</th>
          </tr>
        </thead>
        <tbody>
          {dados.map((a) => (
            <tr key={a.id} className="border-b last:border-0">
              <td className={`${cel} text-left font-semibold`}>{a.ano}</td>
              <td className={cel}>{fmt(a.rapazes)}</td>
              <td className={cel}>{fmt(a.raparigas)}</td>
              <td className={cel}>{fmt(a.total)}</td>
              <td className={cel}>{fmt(a.aprovados)}</td>
              <td className={cel}>{fmt(a.reprovados)}</td>
              <td className={cel}>{fmt(a.desistentes)}</td>
              <td className={cel}>{pctTxt(a.aprovados, a.total)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
