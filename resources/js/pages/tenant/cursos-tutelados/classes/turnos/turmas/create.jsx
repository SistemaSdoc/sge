import { useForm, usePage } from '@inertiajs/react';
import { TurmaForm } from './components/turma-form';
import {
  store,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';
import { setMobileHeader } from '@/utils/mobile-header';
import { index as mobileHeaderDestination } from '@/routes/tenant/dashboard/instituicoes/cursos-tutelados/classes/turnos/turmas';

export default function Create({
  instituicao,
  cursoTutelado,
  cursoClasse,
  cursoClasseTurno,
  anosLectivos = [],
  anoLectivoId = null,
  can = {},
}) {
  const { data, setData, post, processing, errors } = useForm({
    nome: '',
    sala: '',
    max_alunos: '',
    ano_lectivo_id: anoLectivoId,
  });

  const params = {
    instituicao,
    cursoTutelado,
    cursoClasse,
    cursoClasseTurno,
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    post(store(params).url, { preserveScroll: true });
  };

  const mobileHeaderPage = usePage().props;
  setMobileHeader({
    title: 'Adicionar turma',
    backUrl: mobileHeaderDestination.url(
      mobileHeaderPage.params ?? mobileHeaderPage,
    ),
  });
  return (
    <TurmaForm
      title="Adicionar Turma"
      description="Preencha os dados abaixo para adicionar uma nova turma."
      submitLabel="Adicionar Turma"
      params={params}
      data={data}
      setData={setData}
      errors={errors}
      processing={processing}
      anosLectivos={anosLectivos}
      can={can}
      onSubmit={handleSubmit}
    />
  );
}
