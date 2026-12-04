import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { store as aprovarTemaCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/AprovarTemaPapController';
import { store as reprovarTemaCoordenacaoInstituicao } from '@/actions/App/Http/Controllers/Tenant/Pap/Aprovacao/Coordenacao/ReprovarTemaPapController';
import { store as aprovarTemaCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/AprovarTemaPapController';
import { store as reprovarTemaCoordenacaoColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/Aprovacao/Coordenacao/ReprovarTemaPapController';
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

export function DecisaoTemaAcoes({ params, can, isStacked = false }) {
  const [decisaoAberta, setDecisaoAberta] = useState(null);
  const { data, setData, post, processing, errors, reset, clearErrors } =
    useForm({ comentario: '', motivo: '' });
  const estaAReprovar = decisaoAberta === 'reprovar';
  const rotaDecisao = params?.colegio
    ? {
        aprovar: aprovarTemaCoordenacaoColegio,
        reprovar: reprovarTemaCoordenacaoColegio,
      }
    : {
        aprovar: aprovarTemaCoordenacaoInstituicao,
        reprovar: reprovarTemaCoordenacaoInstituicao,
      };
  const textoDecisaoValido = !estaAReprovar || data.motivo.trim().length >= 10;

  /** Abre a confirmação e limpa dados de uma decisão anterior. */
  const abrirDecisao = (tipo) => {
    reset();
    clearErrors();
    setDecisaoAberta(tipo);
  };

  /** Envia a decisão seleccionada para o endpoint do contexto actual. */
  const submeterDecisao = () => {
    if (!params) {
      throw new Error('Os parâmetros da decisão do tema não foram fornecidos.');
    }

    post(rotaDecisao[decisaoAberta].url(params), {
      onSuccess: () => {
        setDecisaoAberta(null);
        reset();
      },
    });
  };

  /** Fecha a confirmação sem perder o estado durante o envio. */
  const alterarDialog = (aberto) => {
    if (!aberto && !processing) {
      setDecisaoAberta(null);
      reset();
      clearErrors();
    }
  };

  return (
    <>
      {(can?.aprovar || can?.reprovar) && (
        <div
          className={
            isStacked
              ? 'flex flex-col gap-2'
              : 'flex flex-wrap justify-end gap-2'
          }
        >
          {can?.reprovar && (
            <Button
              type="button"
              variant="destructive"
              className={isStacked ? 'w-full hover:cursor-pointer' : undefined}
              onClick={() => abrirDecisao('reprovar')}
            >
              Reprovar Tema
            </Button>
          )}

          {can?.aprovar && (
            <Button
              type="button"
              className={isStacked ? 'w-full hover:cursor-pointer' : undefined}
              onClick={() => abrirDecisao('aprovar')}
            >
              Aprovar Tema
            </Button>
          )}
        </div>
      )}

      <Dialog open={decisaoAberta !== null} onOpenChange={alterarDialog}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>
              {estaAReprovar
                ? 'Confirmar reprovação do tema'
                : 'Confirmar aprovação do tema'}
            </DialogTitle>
            <DialogDescription>
              {estaAReprovar
                ? 'Indique o motivo da reprovação. Esta informação será partilhada com o grupo.'
                : 'O tema será aprovado. Pode acrescentar um comentário opcional ao histórico.'}
            </DialogDescription>
          </DialogHeader>

          <Field>
            <FieldLabel htmlFor="decisao-tema-texto">
              {estaAReprovar ? 'Motivo da reprovação' : 'Comentário (opcional)'}
            </FieldLabel>
            <Textarea
              id="decisao-tema-texto"
              rows={4}
              maxLength={2000}
              value={estaAReprovar ? data.motivo : data.comentario}
              onChange={(event) =>
                setData(
                  estaAReprovar ? 'motivo' : 'comentario',
                  event.target.value,
                )
              }
              placeholder={
                estaAReprovar
                  ? 'Informe o motivo da reprovação...'
                  : 'Adicione um comentário opcional...'
              }
              disabled={processing}
              aria-invalid={Boolean(
                estaAReprovar ? errors.motivo : errors.comentario,
              )}
            />
            {(estaAReprovar ? errors.motivo : errors.comentario) && (
              <FieldError>
                {estaAReprovar ? errors.motivo : errors.comentario}
              </FieldError>
            )}
            {errors.grupo && <FieldError>{errors.grupo}</FieldError>}
          </Field>

          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              onClick={() => alterarDialog(false)}
              disabled={processing}
            >
              Cancelar
            </Button>
            <Button
              type="button"
              variant={estaAReprovar ? 'destructive' : undefined}
              onClick={submeterDecisao}
              disabled={processing || !textoDecisaoValido}
            >
              {processing
                ? 'A guardar...'
                : estaAReprovar
                  ? 'Confirmar reprovação'
                  : 'Confirmar aprovação'}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </>
  );
}
