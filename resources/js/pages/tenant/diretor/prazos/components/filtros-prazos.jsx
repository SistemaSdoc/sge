import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

export default function FiltrosPrazos({
  filtros,
  periodos = [],
  onChange,
}) {
  const handleChange = (field, value) => {
    const normalizado = value === 'todos' || value === 'todas' ? '' : value;
    onChange({ ...filtros, [field]: normalizado });
  };

  return (
    <div className="space-y-3">
      <div className="flex items-center justify-between">
        <h2 className="text-sm font-semibold whitespace-nowrap">Filtros</h2>
      </div>

      <div className="flex flex-wrap items-center gap-2">
        <Select
          value={filtros.status || 'todos'}
          onValueChange={(value) => handleChange('status', value)}
        >
          <SelectTrigger className="w-full sm:w-44">
            <SelectValue placeholder="Status" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os estados</SelectItem>
            <SelectItem value="aberto">Aberto</SelectItem>
            <SelectItem value="fechado">Fechado</SelectItem>
            <SelectItem value="expirado">Expirado</SelectItem>
          </SelectContent>
        </Select>

        <Select
          value={filtros.periodo || 'todos'}
          onValueChange={(value) => handleChange('periodo', value)}
        >
          <SelectTrigger className="w-full sm:w-48">
            <SelectValue placeholder="Período" />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value="todos">Todos os períodos</SelectItem>
            {periodos.map((periodo) => (
              <SelectItem key={periodo.value} value={periodo.value}>
                {periodo.label}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

      </div>
    </div>
  );
}
