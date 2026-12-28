import { FieldGroup } from '@/components/ui/field';
import { DropdownFiltro } from '@/pages/tenant/pap/components/filtros/dropdown-filtro';

export function FiltrosTurmaTutor({
  turmas = [],
  tutores = [],
  filters,
  onTurmaChange,
  onTutorChange,
}) {
  const turmaOptions = [
    { value: 'todas', label: 'Todas as turmas' },
    ...turmas.map((turma) => ({
      value: String(turma.id),
      label: turma.nome,
    })),
  ];
  const tutorOptions = [
    { value: 'todos', label: 'Todos os tutores' },
    ...tutores.map((tutor) => ({
      value: String(tutor.id),
      label: tutor.nome,
    })),
  ];

  return (
    <FieldGroup className="gap-5">
      <DropdownFiltro
        id="pap-filtro-turma"
        label="Turma"
        options={turmaOptions}
        value={filters.turma_id || 'todas'}
        placeholder="Turma"
        emptyMessage="Nenhuma turma encontrada."
        onChange={onTurmaChange}
      />

      <DropdownFiltro
        id="pap-filtro-tutor"
        label="Tutor"
        options={tutorOptions}
        value={filters.tutor_id || 'todos'}
        placeholder="Tutor"
        emptyMessage="Nenhum tutor encontrado."
        onChange={onTutorChange}
      />
    </FieldGroup>
  );
}
