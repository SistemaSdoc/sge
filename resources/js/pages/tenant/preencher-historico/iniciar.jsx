import { router, usePage } from '@inertiajs/react';
import Preencher from './components/preencher-modal';

export default function IniciarHistorico() {
  const {
    aluno,
    classesFaltando = [],
    anosLectivos = [],
  } = usePage().props;

  return (
    <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">
          Preparar histórico académico
        </h1>
        <p className="text-muted-foreground text-sm">
          Seleccione o ano lectivo, a classe, o turno e a turma que
          correspondem ao percurso escolar anterior do aluno.
        </p>
      </div>

      <Preencher
        aluno={aluno}
        classesFaltando={classesFaltando}
        anosLectivos={anosLectivos}
        onCancel={() => router.visit(`/dashboard/alunos/${aluno.id}`)}
      />
    </div>
  );
}
