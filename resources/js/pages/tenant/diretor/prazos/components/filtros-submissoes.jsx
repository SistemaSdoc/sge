
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

export default function FiltrosSubmissoes({
  filtros,
  disciplinas = [],
  classes = [],
  onChange,
}) {
  const handleChange = (field, value) => {
    const normalizado =
      value === 'todos' || value === 'todas' ? '' : value;

    onChange({
      ...filtros,
      [field]: normalizado,
    });
  };

  return (
    <div className="space-y-3">
      <h2 className="text-sm font-semibold whitespace-nowrap">
        Filtrar submissões
      </h2>

      <div className="flex flex-wrap items-center gap-2">
        {/* Estado da submissão */}
        <Select
          value={filtros.status || 'todos'}
          onValueChange={(value) => handleChange('status', value)}
        >
          <SelectTrigger className="w-full sm:w-44">
            <SelectValue placeholder="Estado" />
          </SelectTrigger>

          <SelectContent>
            <SelectItem value="todos">Todos os estados</SelectItem>
            <SelectItem value="pendente">Pendente</SelectItem>
            <SelectItem value="aprovado">Aprovado</SelectItem>
            <SelectItem value="rejeitado">Rejeitado</SelectItem>
          </SelectContent>
        </Select>

        {/* Disciplina */}
        <Select
          value={filtros.disciplina_id || 'todas'}
          onValueChange={(value) =>
            handleChange('disciplina_id', value)
          }
        >
          <SelectTrigger className="w-full sm:w-52">
            <SelectValue placeholder="Disciplina" />
          </SelectTrigger>

          <SelectContent>
            <SelectItem value="todas">Todas as disciplinas</SelectItem>

            {disciplinas.map((disciplina) => (
              <SelectItem
                key={disciplina.id}
                value={String(disciplina.id)}
              >
                {disciplina.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>

        {/* Classe */}
        <Select
          value={filtros.classe_id || 'todas'}
          onValueChange={(value) =>
            handleChange('classe_id', value)
          }
        >
          <SelectTrigger className="w-full sm:w-48">
            <SelectValue placeholder="Classe" />
          </SelectTrigger>

          <SelectContent>
            <SelectItem value="todas">Todas as classes</SelectItem>

            {classes.map((classe) => (
              <SelectItem
                key={classe.id}
                value={String(classe.id)}
              >
                {classe.nome}
              </SelectItem>
            ))}
          </SelectContent>
        </Select>
      </div>
    </div>
  );
}
