import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { getModalDecisaoConfig } from './modal-decisao-config';

export function ModalDecisao({
  action,
  onConfirmar,
  onCancel,
  minimumCommentLength = 1,
  validateOnSubmit = false,
}) {
  const [comentario, setComentario] = useState('');
  const [ficheiro, setFicheiro] = useState(null);
  const [submitted, setSubmitted] = useState(false);
  const [loading, setLoading] = useState(false);

  const config = getModalDecisaoConfig(action);
  const { errors = {} } = usePage().props;
  const comentarioInvalido =
    config.comentarioObrigatorio &&
    comentario.trim().length < minimumCommentLength;
  const comentarioError =
    validateOnSubmit && submitted && comentarioInvalido
      ? comentario.trim().length === 0
        ? 'Este campo é obrigatório.'
        : `Este campo deve conter pelo menos ${minimumCommentLength} caracteres.`
      : null;

  const handleConfirm = () => {
    if (validateOnSubmit) {
      setSubmitted(true);
    }

    if (comentarioInvalido) {
      return;
    }

    setLoading(true);
    onConfirmar(comentario, ficheiro, {
      onSuccess: onCancel,
      onError: () => setLoading(false),
    });
  };

  return (
    <div className="space-y-4">
      {config.pedirFicheiro && (
        <div className="space-y-1.5">
          <Label htmlFor="ficheiro-correcao">
            PDF com correcções{' '}
            <span className="text-muted-foreground">(opcional)</span>
          </Label>

          <Input
            id="ficheiro-correcao"
            type="file"
            accept="application/pdf,.pdf"
            onChange={(event) => {
              setFicheiro(event.target.files?.[0] ?? null);
            }}
            aria-invalid={Boolean(errors.ficheiro)}
            aria-describedby={
              errors.ficheiro ? 'ficheiro-correcao-error' : undefined
            }
          />

          {ficheiro && (
            <p className="text-xs text-muted-foreground">
              {ficheiro.name} ({(ficheiro.size / 1024 / 1024).toFixed(2)} MB)
            </p>
          )}

          <p className="text-xs text-muted-foreground">
            Apenas ficheiros PDF, até 20 MB.
          </p>

          {errors.ficheiro && (
            <p
              id="ficheiro-correcao-error"
              className="text-xs text-destructive"
            >
              {errors.ficheiro}
            </p>
          )}
        </div>
      )}

      <div className="space-y-1.5">
        <Label htmlFor="comentario-trabalho">
          Comentário{config.comentarioObrigatorio ? ' *' : ' (opcional)'}
        </Label>

        <Textarea
          id="comentario-trabalho"
          rows={4}
          maxLength={2000}
          value={comentario}
          onChange={(event) => setComentario(event.target.value)}
          aria-invalid={Boolean(comentarioError || errors.comentario)}
          aria-describedby={
            comentarioError || errors.comentario
              ? 'comentario-trabalho-error'
              : undefined
          }
          placeholder={
            config.comentarioObrigatorio
              ? 'Descreva as correcções necessárias...'
              : 'Adiciona um comentário opcional...'
          }
        />

        {(comentarioError || errors.comentario) && (
          <p
            id="comentario-trabalho-error"
            className="text-xs text-destructive"
          >
            {comentarioError || errors.comentario}
          </p>
        )}
      </div>

      <DialogFooter>
        <Button
          type="button"
          variant="outline"
          onClick={onCancel}
          disabled={loading}
        >
          Cancelar
        </Button>

        <Button
          type="button"
          variant={config.confirmVariant}
          onClick={handleConfirm}
          disabled={
            loading ||
            (!validateOnSubmit &&
              config.comentarioObrigatorio &&
              comentarioInvalido)
          }
        >
          {loading ? 'A processar...' : config.confirmLabel}
        </Button>
      </DialogFooter>
    </div>
  );
}
