import {
  GraduationCap,
  School,
  Building2,
  UserMinus,
  UserX,
  UserCheck,
} from 'lucide-react';
import { cores, fmt, pctTxt } from './utils';

export function KpiEstatisticas({ totais, ano, anterior }) {
  const total = ano?.total ?? 0;
  const rapazes = ano?.rapazes ?? 0;
  const raparigas = ano?.raparigas ?? 0;

  const cresc =
    anterior && anterior.total > 0
      ? ((total - anterior.total) / anterior.total) * 100
      : null;

  const subMatriculados = `${fmt(rapazes)} M · ${fmt(raparigas)} F${
    cresc === null
      ? ''
      : ` · ${cresc > 0 ? '+' : ''}${cresc.toLocaleString('pt-PT', {
          minimumFractionDigits: 1,
          maximumFractionDigits: 1,
        })}% vs ano anterior`
  }`;

  const itens = [
    {
      icon: School,
      label: 'Escolas públicas',
      valor: totais.escolas_publicas,
      sub: 'Total registado',
      cor: cores.brand,
    },
    {
      icon: Building2,
      label: 'Escolas privadas',
      valor: totais.escolas_privadas,
      sub: 'Total registado',
      cor: cores.raparigas,
    },
    {
      icon: GraduationCap,
      label: 'Alunos matriculados',
      valor: total,
      sub: subMatriculados,
      cor: cores.rapazes,
    },
    {
      icon: UserCheck,
      label: 'Aprovados',
      valor: ano?.aprovados ?? 0,
      sub: `${pctTxt(ano?.aprovados ?? 0, total)} dos matriculados`,
      cor: cores.aprovados,
    },
    {
      icon: UserX,
      label: 'Reprovados',
      valor: ano?.reprovados ?? 0,
      sub: `${pctTxt(ano?.reprovados ?? 0, total)} dos matriculados`,
      cor: cores.reprovados,
    },
    {
      icon: UserMinus,
      label: 'Desistentes',
      valor: ano?.desistentes ?? 0,
      sub: `${pctTxt(ano?.desistentes ?? 0, total)} dos matriculados`,
      cor: cores.desistentes,
    },
  ];

  return (
    <div className="grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
      {itens.map((k) => (
        <div
          key={k.label}
          className="bg-muted/50 p-4"
          style={{ borderLeft: `4px solid ${k.cor}` }}
        >
          <div className="flex items-center gap-2 text-sm text-muted-foreground">
            <k.icon className="size-4" />
            {k.label}
          </div>
          <p className="mt-2 text-3xl font-semibold tabular-nums">
            {fmt(k.valor)}
          </p>
          <p className="mt-1 text-xs text-muted-foreground">{k.sub}</p>
        </div>
      ))}
    </div>
  );
}
