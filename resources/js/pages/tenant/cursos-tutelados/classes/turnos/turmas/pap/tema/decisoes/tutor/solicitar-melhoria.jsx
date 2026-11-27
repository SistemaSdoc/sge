import PapGroupLayout from '@/layouts/pap-group-layout';
import FormularioDecisaoPap from '../components/formulario-decisao-pap';

export default function SolicitarMelhoria(props) {
  return <FormularioDecisaoPap {...props} tipo="melhoria" />;
}

SolicitarMelhoria.layout = (page) => (
  <PapGroupLayout
    grupo={{
      id: page.props?.grupoPap?.id,
      nome: page.props?.grupoPap?.nome_grupo,
      turma: page.props?.turma,
    }}
  >
    {page}
  </PapGroupLayout>
);
