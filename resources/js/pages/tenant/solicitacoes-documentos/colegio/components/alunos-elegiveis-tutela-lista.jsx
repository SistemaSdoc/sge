import { useState } from 'react';

import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export function AlunosElegiveisTutelaLista({
  alunos = [],
  seleccionados = [],
  erro,
  onSeleccionarTodos,
  onAlternarAluno,
}) {
  const [pesquisa, setPesquisa] = useState('');
  const alunosFiltrados = alunos.filter((aluno) =>
    [aluno.nome, aluno.numero_estudante, aluno.curso, aluno.classe]
      .filter(Boolean)
      .some((valor) => String(valor).toLowerCase().includes(pesquisa.toLowerCase())),
  );
  const todosSelecionados = alunos.length > 0 && seleccionados.length === alunos.length;
  const algunsSelecionados = seleccionados.length > 0 && !todosSelecionados;

  return (
    <Field data-invalid={Boolean(erro)}>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <FieldLabel>Alunos elegíveis</FieldLabel>
        <span className="text-xs text-muted-foreground">
          {seleccionados.length} de {alunos.length} seleccionados
        </span>
      </div>

      <Input
        value={pesquisa}
        onChange={(event) => setPesquisa(event.target.value)}
        placeholder="Pesquisar aluno..."
        aria-label="Pesquisar aluno elegível"
      />

      <div className="flex items-center gap-2 border-b py-2">
        <Checkbox
          id="seleccionar-todos-alunos-tutela"
          checked={todosSelecionados ? true : algunsSelecionados ? 'indeterminate' : false}
          onCheckedChange={(checked) => onSeleccionarTodos(checked === true)}
        />
        <label
          htmlFor="seleccionar-todos-alunos-tutela"
          className="cursor-pointer text-sm font-medium"
        >
          Seleccionar todos ({alunos.length})
        </label>
      </div>

      <div className="max-h-72 space-y-1 overflow-y-auto">
        {alunosFiltrados.length === 0 ? (
          <p className="py-3 text-sm text-muted-foreground">
            {alunos.length === 0
              ? 'Não há alunos elegíveis neste momento. Confirme se o curso tem tutela externa activa e se o aluno está na classe final, com notas finais e nota da PAP registadas.'
              : 'Nenhum aluno corresponde à pesquisa.'}
          </p>
        ) : (
          alunosFiltrados.map((aluno) => (
            <div key={aluno.id} className="flex items-start gap-2 py-2">
              <Checkbox
                id={`aluno-tutela-${aluno.id}`}
                checked={seleccionados.includes(aluno.id)}
                onCheckedChange={(checked) => onAlternarAluno(aluno.id, checked === true)}
              />
              <label
                htmlFor={`aluno-tutela-${aluno.id}`}
                className="min-w-0 flex-1 cursor-pointer"
              >
                <span className="block truncate text-sm font-medium">
                  {aluno.nome}
                </span>
                <span className="block text-xs text-muted-foreground">
                  {aluno.curso} · {aluno.classe}
                  {aluno.numero_estudante ? ` · ${aluno.numero_estudante}` : ''}
                </span>
                {aluno.pedido_existente && (
                  <span className="block text-xs text-muted-foreground">
                    Pedido existente será encaminhado
                  </span>
                )}
              </label>
            </div>
          ))
        )}
      </div>

      {erro && <FieldError>{erro}</FieldError>}
    </Field>
  );
}
