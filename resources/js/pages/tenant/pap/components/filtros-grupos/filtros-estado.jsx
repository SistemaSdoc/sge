import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldLabel, FieldSet } from '@/components/ui/field';

const filtrosEstado = [
  { key: 'sem_tutor', label: 'Sem tutor', resumo: 'semTutor' },
  { key: 'sem_projeto', label: 'Sem projeto', resumo: 'semProjeto' },
  {
    key: 'prontos_para_defesa',
    label: 'Prontos p/ defesa',
    resumo: 'prontosParaDefesa',
  },
];

const filtroAtivo = (value) =>
  value === true || value === 1 || value === '1' || value === 'true';

/** Apresenta os estados seleccionáveis e a contagem por estado. */
export function FiltrosEstado({ resumo = {}, filters = {}, onEstadoChange }) {
  return (
    <FieldSet className="gap-3">
      {filtrosEstado.map((item) => {
        const id = `pap-filtro-${item.key}`;

        return (
          <Field key={item.key} orientation="horizontal" className="gap-2.5">
            <Checkbox
              id={id}
              checked={filtroAtivo(filters[item.key])}
              onCheckedChange={(checked) =>
                onEstadoChange(item.key, checked === true)
              }
            />

            <FieldLabel
              htmlFor={id}
              className="flex w-full flex-1 items-center justify-between text-xs font-normal"
            >
              <span>{item.label}</span>
              <span className="text-muted-foreground">
                {resumo[item.resumo] ?? 0}
              </span>
            </FieldLabel>
          </Field>
        );
      })}
    </FieldSet>
  );
}
