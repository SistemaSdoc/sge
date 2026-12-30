import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';
import {
  Field,
  FieldError,
  FieldGroup,
  FieldLabel,
} from '@/components/ui/field';
import { toast } from 'sonner';
import { index } from '@/actions/App/Http/Controllers/Tenant/TurmaController';
import { store } from '@/actions/App/Http/Controllers/Tenant/ClasseTurnoTurmaController';

export function TurmaForm({
  cursos = [],
  classes = [],
  turnos: turnosIniciais = [],
  anoLectivoActual,
  anosLectivos = [],
  onSuccess,
  closeDrawer,
  instituicaoId,
}) {
  // Estado local: o drawer guarda o elemento quando é aberto,
  // por isso as props não se actualizam sozinhas.
  const [turnos, setTurnos] = useState(turnosIniciais);

  const { data, setData, post, processing, errors } = useForm({
    curso_tutelado_id: '',
    curso_classe_id: '',
    curso_classe_turno_id: '',
    nome: '',
    sala: '',
    max_alunos: '',
    ano_lectivo_id: anoLectivoActual ? String(anoLectivoActual) : '',
  });

  const classesFiltradas = data.curso_tutelado_id
    ? classes.filter((c) => String(c.curso_tutelado_id) === data.curso_tutelado_id)
    : [];

  const handleCursoChange = (value) => {
    setTurnos([]);
    setData((prev) => ({
      ...prev,
      curso_tutelado_id: value,
      curso_classe_id: '',
      curso_classe_turno_id: '',
      nome: '',
    }));
  };

  const handleClasseChange = (value) => {
    setTurnos([]);
    setData((prev) => ({
      ...prev,
      curso_classe_id: value,
      curso_classe_turno_id: '',
      nome: '',
    }));

    router.visit(index().url, {
      data: {
        curso_classe_id: value,
        ano_lectivo_id: data.ano_lectivo_id,
      },
      only: ['turnos'],
      preserveState: true,
      preserveScroll: true,
      onSuccess: (page) => setTurnos(page.props.turnos ?? []),
    });
  };

  const handleTurnoChange = (value) => {
    setData((prev) => ({
      ...prev,
      curso_classe_turno_id: value,
      nome: '',
    }));
  };

  const handleSubmit = (e) => {
    e.preventDefault();

    post(
      store({
        instituicao: instituicaoId,
        cursoTutelado: data.curso_tutelado_id,
        cursoClasse: data.curso_classe_id,
        cursoClasseTurno: data.curso_classe_turno_id,
      }).url,
      {
        onSuccess: () => {
          toast.success('Turma criada com sucesso');
          onSuccess?.();
        },
        onError: () => {
          toast.error('Não foi possível criar a turma');
        },
      },
    );
  };

  const isFormValid =
    data.curso_tutelado_id &&
    data.curso_classe_id &&
    data.curso_classe_turno_id &&
    data.nome.trim() &&
    data.sala.trim();

  return (
    <form onSubmit={handleSubmit}>
      <FieldGroup className="@container/field-group">
        {/* Curso */}
        <Field data-invalid={!!errors.curso_tutelado_id}>
          <FieldLabel htmlFor="curso">Curso</FieldLabel>
          <Select
            value={data.curso_tutelado_id}
            onValueChange={handleCursoChange}
          >
            <SelectTrigger id="curso" aria-invalid={!!errors.curso_tutelado_id}>
              <SelectValue placeholder="Seleciona um curso" />
            </SelectTrigger>
            <SelectContent>
              {cursos.map((curso) => (
                <SelectItem key={curso.id} value={String(curso.id)}>
                  {curso.nome}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {errors.curso_tutelado_id && (
            <FieldError>{errors.curso_tutelado_id}</FieldError>
          )}
        </Field>

        {/* Classe */}
        <Field data-invalid={!!errors.curso_classe_id}>
          <FieldLabel htmlFor="classe">Classe</FieldLabel>
          <Select
            value={data.curso_classe_id}
            onValueChange={handleClasseChange}
            disabled={!data.curso_tutelado_id}
          >
            <SelectTrigger id="classe" aria-invalid={!!errors.curso_classe_id}>
              <SelectValue
                placeholder={
                  data.curso_tutelado_id
                    ? 'Selecione uma classe'
                    : 'Selecione um curso primeiro'
                }
              />
            </SelectTrigger>
            <SelectContent>
              {classesFiltradas.map((classe) => (
                <SelectItem key={classe.id} value={String(classe.id)}>
                  {classe.nome}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {errors.curso_classe_id && (
            <FieldError>{errors.curso_classe_id}</FieldError>
          )}
        </Field>

        {/* Turno */}
        <Field data-invalid={!!errors.curso_classe_turno_id}>
          <FieldLabel htmlFor="turno">Turno</FieldLabel>
          <Select
            value={data.curso_classe_turno_id}
            onValueChange={handleTurnoChange}
            disabled={!data.curso_classe_id}
          >
            <SelectTrigger
              id="turno"
              aria-invalid={!!errors.curso_classe_turno_id}
            >
              <SelectValue
                placeholder={
                  data.curso_classe_id
                    ? 'Selecione um turno'
                    : 'Selecione uma classe primeiro'
                }
              />
            </SelectTrigger>
            <SelectContent>
              {turnos.map((turno) => (
                <SelectItem key={turno.id} value={String(turno.id)}>
                  {turno.nome}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {errors.curso_classe_turno_id && (
            <FieldError>{errors.curso_classe_turno_id}</FieldError>
          )}
        </Field>

        {/* Nome */}
        <Field data-invalid={!!errors.nome}>
          <FieldLabel htmlFor="nome">Nome da Turma</FieldLabel>
          <Input
            id="nome"
            type="text"
            placeholder="ex: ATI"
            value={data.nome}
            onChange={(e) => setData('nome', e.target.value)}
            disabled={!data.curso_classe_turno_id}
            aria-invalid={!!errors.nome}
          />
          {errors.nome && <FieldError>{errors.nome}</FieldError>}
        </Field>

        {/* Sala */}
        <Field data-invalid={!!errors.sala}>
          <FieldLabel htmlFor="sala">Sala</FieldLabel>
          <Input
            id="sala"
            type="text"
            placeholder="Ex.: Sala 10"
            value={data.sala}
            onChange={(e) => setData('sala', e.target.value)}
            disabled={!data.curso_classe_turno_id}
            required
            aria-invalid={!!errors.sala}
          />
          {errors.sala && <FieldError>{errors.sala}</FieldError>}
        </Field>

        {/* Máximo de alunos */}
        <Field data-invalid={!!errors.max_alunos}>
          <FieldLabel htmlFor="max_alunos">Máximo de alunos</FieldLabel>
          <Input
            id="max_alunos"
            type="number"
            min="1"
            placeholder="Ex.: 30"
            value={data.max_alunos}
            onChange={(e) => setData('max_alunos', e.target.value)}
            disabled={!data.curso_classe_turno_id}
            aria-invalid={!!errors.max_alunos}
          />
          {errors.max_alunos && <FieldError>{errors.max_alunos}</FieldError>}
        </Field>

        {/* Ano Lectivo */}
        <Field data-invalid={!!errors.ano_lectivo_id}>
          <FieldLabel htmlFor="ano_lectivo_id">Ano Lectivo</FieldLabel>
          <Select
            value={data.ano_lectivo_id ?? ''}
            onValueChange={(value) => setData('ano_lectivo_id', value)}
          >
            <SelectTrigger
              id="ano_lectivo_id"
              aria-invalid={!!errors.ano_lectivo_id}
            >
              <SelectValue placeholder="Selecione o ano lectivo" />
            </SelectTrigger>
            <SelectContent>
              {anosLectivos.map((ano) => (
                <SelectItem key={ano.id} value={String(ano.id)}>
                  {ano.nome}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
          {errors.ano_lectivo_id && (
            <FieldError>{errors.ano_lectivo_id}</FieldError>
          )}
        </Field>

        {/* Botões de acção */}
        <Field>
          <Button
            type="submit"
            disabled={!isFormValid || processing}
            className="hover:cursor-pointer"
          >
            {processing ? 'A criar...' : 'Criar Turma'}
          </Button>

          <Button
            type="button"
            variant="outline"
            onClick={closeDrawer}
            disabled={processing}
            className="hover:cursor-pointer"
          >
            Cancelar
          </Button>
        </Field>
      </FieldGroup>
    </form>
  );
}