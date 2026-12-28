import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { store as aprovarTemaTutorColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Tutor/AprovarTemaPapController';
import { store as aprovarTemaTutorInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Tutor/AprovarTemaPapController';
import { Button } from '@/components/ui/button';
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';
import { PapStatusBadge } from '@/pages/tenant/pap/components/pap-status-badge';
import { DecisaoTemaAcoes } from './decisao-tema-acoes';
import { getTemaStatus } from './tema-status';

export function AprovacaoAcoes({
  statusAtual,
  params,
  can,
  isStacked = false,
}) {
  const { papStatuses } = usePage().props;
  const statusConfig = getTemaStatus(statusAtual, papStatuses.tema);
  const [dialogAberto, setDialogAberto] = useState(false);
  const rotaAprovarTema = params?.colegio
    ? aprovarTemaTutorColegio
    : aprovarTemaTutorInstituicao;
  const { data, setData, post, processing, errors, reset } = useForm({
    comentario: '',
  });

  const submeterParaCoordenacao = () => {
    if (!params) {
      throw new Error(
        'Os parâmetros da rota de submissão à coordenação não foram fornecidos.',
      );
    }

    post(rotaAprovarTema.url(params), {
      onSuccess: () => {
        setDialogAberto(false);
        reset();
      },
    });
  };

  if (statusAtual === papStatuses.tema.rascunho.value) {
    return (
      <p className="text-sm text-muted-foreground">
        Os alunos ainda não submeteram o tema.
      </p>
    );
  }

  if (statusAtual === papStatuses.tema.submetido.value) {
    return (
      <div className="space-y-4">
        {!can?.aprovarComoTutor && (
          <PapStatusBadge
            config={{
              ...statusConfig,
              label: 'Aguarda revisão do professor tutor.',
            }}
          />
        )}

        {can?.aprovarComoTutor && (
          <>
            <div
              className={
                isStacked
                  ? 'flex flex-col gap-2'
                  : 'flex flex-wrap justify-end gap-2'
              }
            >
              <Button
                type="button"
                className={isStacked ? 'w-full' : undefined}
                onClick={() => setDialogAberto(true)}
              >
                Submeter à coordenação
              </Button>
            </div>

            <Dialog open={dialogAberto} onOpenChange={setDialogAberto}>
              <DialogContent>
                <DialogHeader>
                  <DialogTitle>Confirmar envio à coordenação</DialogTitle>
                  <DialogDescription>
                    A proposta será enviada para análise. O comentário é
                    opcional e ficará registado no histórico.
                  </DialogDescription>
                </DialogHeader>

                <Field>
                  <FieldLabel htmlFor="comentario-coordenacao">
                    Comentário (opcional)
                  </FieldLabel>
                  <Textarea
                    id="comentario-coordenacao"
                    rows={4}
                    maxLength={2000}
                    value={data.comentario}
                    onChange={(event) =>
                      setData('comentario', event.target.value)
                    }
                    placeholder="Adicione um comentário opcional para a coordenação..."
                    disabled={processing}
                    aria-invalid={Boolean(errors.comentario)}
                  />
                  {errors.comentario && (
                    <FieldError>{errors.comentario}</FieldError>
                  )}
                  {errors.grupo && <FieldError>{errors.grupo}</FieldError>}
                </Field>

                <DialogFooter>
                  <Button
                    type="button"
                    variant="outline"
                    onClick={() => setDialogAberto(false)}
                    disabled={processing}
                  >
                    Cancelar
                  </Button>
                  <Button
                    type="button"
                    onClick={submeterParaCoordenacao}
                    disabled={processing}
                  >
                    {processing ? 'A enviar...' : 'Enviar para coordenação'}
                  </Button>
                </DialogFooter>
              </DialogContent>
            </Dialog>
          </>
        )}
      </div>
    );
  }

  return <DecisaoTemaAcoes params={params} can={can} isStacked={isStacked} />;
}
