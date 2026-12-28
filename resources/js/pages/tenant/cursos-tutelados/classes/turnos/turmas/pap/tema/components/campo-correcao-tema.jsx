import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Textarea } from '@/components/ui/textarea';

export function CampoCorrecaoTema({
  campo,
  label,
  value,
  onChange,
  disabled,
  error,
}) {
  /** Chave usada para associar campo e erro de validação. */
  const errorKey = `correcoes.${campo}`;

  /**
   * Atualiza o texto da correção no formulário.
   */
  const atualizarComentario = (eventoTextarea) =>
    onChange(eventoTextarea.target.value);

  return (
    <Field className="mt-4">
      <FieldLabel htmlFor={errorKey}>
        Observação sobre {label.toLowerCase()}
      </FieldLabel>

      <Textarea
        id={errorKey}
        rows={3}
        maxLength={2000}
        value={value}
        onChange={atualizarComentario}
        placeholder={`Indique a correção necessária em ${label.toLowerCase()}...`}
        disabled={disabled}
        aria-invalid={Boolean(error)}
      />
      {error && <FieldError>{error}</FieldError>}
    </Field>
  );
}
