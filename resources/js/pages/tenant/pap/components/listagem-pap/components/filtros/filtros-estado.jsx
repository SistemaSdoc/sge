import { FieldGroup } from '@/components/ui/field';
import { DropdownFiltro } from '@/pages/tenant/pap/components/filtros/dropdown-filtro';

export function FiltrosEstado({ options, value, onChange, isTemas }) {
  const label = isTemas ? 'Estado do tema' : 'Estado do trabalho';

  return (
    <FieldGroup>
      <DropdownFiltro
        id="pap-filtro-estado"
        label={label}
        options={[{ value: 'todos', label: 'Todos os estados' }, ...options]}
        value={value || 'todos'}
        placeholder="Estado"
        emptyMessage="Nenhum estado encontrado."
        onChange={onChange}
      />
    </FieldGroup>
  );
}
