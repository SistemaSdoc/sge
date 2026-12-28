import { useForm, usePage } from '@inertiajs/react';
import { TurmaForm } from './components/turma-form';
import {
  update,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas';

export default function Edit({
  instituicao,
  cursoTutelado,
  cursoClasse,
  cursoClasseTurno,
  turma,
  origem,
  anoLectivoId,
  anosLectivos = [],
  can = {},
}) {
  const { data, setData, put, processing, errors } = useForm({
    nome: turma?.nome ?? '',
    sala: turma?.sala ?? '',
    max_alunos: turma?.max_alunos ?? '',
    origem: origem,
    ano_lectivo_id: anoLectivoId,
  });

  const params = {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
    turma: turma.id,
  };

  const handleSubmit = (e) => {
    e.preventDefault();

    put(update(params).url, { preserveScroll: true });
  };

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Editar turma',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <TurmaForm
      title="Editar Turma"
      description="Altere os dados da turma e salve as alterações."
      submitLabel="Salvar Alterações"
      params={params}
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      can={can}
      anosLectivos={anosLectivos}
      onSubmit={handleSubmit}
    />
  );
}
