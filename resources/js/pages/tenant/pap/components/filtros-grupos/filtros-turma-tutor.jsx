import { FieldGroup } from '@/components/ui/field';
import { DropdownFiltro } from '@/pages/tenant/pap/components/filtros/dropdown-filtro';

const normalizarValorFiltro = (value) =>
  value === null || value === undefined || value === '' ? '' : String(value);

/** Agrupa os filtros da turma e do tutor atribuído. */
export function FiltrosTurmaTutor({
  turmas,
  tutores,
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
        value={normalizarValorFiltro(filters.turma_id) || 'todas'}
        placeholder="Todas as turmas"
        emptyMessage="Nenhuma turma encontrada."
        onChange={onTurmaChange}
      />

      <DropdownFiltro
        id="pap-filtro-tutor"
        label="Tutor"
        options={tutorOptions}
        value={normalizarValorFiltro(filters.tutor_id) || 'todos'}
        placeholder="Todos os tutores"
        emptyMessage="Nenhum tutor encontrado."
        onChange={onTutorChange}
      />
    </FieldGroup>
  );
}
