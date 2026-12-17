import { FieldGroup } from '@/components/ui/field';
import { DropdownFiltro } from '@/pages/tenant/pap/components/filtros/dropdown-filtro';

const normalizarValorFiltro = (value) =>
  value === null || value === undefined || value === '' ? '' : String(value);

export function FiltrosContexto({
  can,
  instituicoes,
  cursosFiltro,
  anosLectivos,
  filters,
  onInstituicaoChange,
  onCursoChange,
  onAnoLectivoChange,
}) {
  const instituicaoOptions = [
    ...(can?.selecionarTodasInstituicoes
      ? [{ value: 'todas', label: 'Todas as instituições' }]
      : []),
    ...instituicoes.map((instituicao) => ({
      value: String(instituicao.id),
      label: instituicao.nome,
    })),
  ];
  const cursoOptions = [
    { value: 'todos', label: 'Todos os cursos' },
    ...cursosFiltro.map((curso) => ({
      value: String(curso.id),
      label: curso.nome,
    })),
  ];
  const anoLectivoOptions = [
    { value: 'todos', label: 'Todos os anos letivos' },
    ...anosLectivos.map((ano) => ({
      value: String(ano.id),
      label: ano.nome,
    })),
  ];

  return (
    <FieldGroup className="gap-5">
      {can?.selecionarInstituicao && (
        <DropdownFiltro
          id="pap-filtro-instituicao"
          label="Instituição"
          options={instituicaoOptions}
          value={
            normalizarValorFiltro(filters.instituicao_id) ||
            (can?.selecionarTodasInstituicoes ? 'todas' : '')
          }
          placeholder="Instituição"
          emptyMessage="Nenhuma instituição encontrada."
          onChange={onInstituicaoChange}
        />
      )}

      {cursosFiltro.length > 0 && (
        <DropdownFiltro
          id="pap-filtro-curso"
          label="Curso"
          options={cursoOptions}
          value={normalizarValorFiltro(filters.curso_id) || 'todos'}
          placeholder="Curso"
          emptyMessage="Nenhum curso encontrado."
          onChange={onCursoChange}
        />
      )}

      {can?.selecionarAnoLectivo && (
        <DropdownFiltro
          id="pap-filtro-ano-lectivo"
          label="Ano letivo"
          options={anoLectivoOptions}
          value={normalizarValorFiltro(filters.ano_lectivo_id) || 'todos'}
          placeholder="Ano letivo"
          emptyMessage="Nenhum ano letivo encontrado."
          onChange={onAnoLectivoChange}
        />
      )}
    </FieldGroup>
  );
}
