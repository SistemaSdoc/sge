<?php

namespace Database\Seeders\Tenant;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $mapa = [
            'Director' => [
                // Instituições
                'instituicoes.view',
                'instituicoes.update',
                'colegios.viewAny',

                // usuários
                'usuarios.viewAny',
                'usuarios.view',
                'usuarios.create',
                'usuarios.update',
                'usuarios.delete',

                // solicitacao-edicao-pauta
                'solicitacao-edicao-pauta.viewAny',
                'solicitacao-edicao-pauta.view',

                // Regra de Avaliação
                'regra-avaliacao.viewAny',
                'regra-avaliacao.view',
                'regra-avaliacao.create',
                'regra-avaliacao.update',
                'regra-avaliacao.delete',

                // Alunos
                'alunos.viewAny',
                'alunos.view',
                'alunos.create',
                'alunos.update',

                // Turmas
                'turmas.viewAny',
                'turmas.view',
                'turmas.create',
                'turmas.update',
                'turmas.delete',

                // Inscrições
                'inscricoes.viewAny',
                'inscricoes.view',
                'inscricoes.create',
                'inscricoes.update',
                'inscricoes.cancelar',
                'inscricoes.reativar',

                // CursoClasse
                'cursoclasse.viewAny',
                'cursoclasse.view',
                'cursoclasse.create',
                'cursoclasse.update',
                'cursoclasse.delete',

                // classeturnodisciplina
                'classeturnodisciplina.viewAny',
                'classeturnodisciplina.view',
                'classeturnodisciplina.create',
                'classeturnodisciplina.update',
                'classeturnodisciplina.delete',
                'classeturnodisciplina.definirProfessor',
                'classeturnodisciplina.gerirHorarios',

                // Curso Classe Turno
                'cursoclasseturno.viewAny',
                'cursoclasseturno.view',
                'cursoclasseturno.create',
                'cursoclasseturno.update',
                'cursoclasseturno.delete',

                // Pautas
                'pautas.viewAny',
                'pautas.view',
'historico.manage',
                // Notas
                'notas.create',
                'notas.update',

                // Notas
                'pautas.finalizar',
                'pautas.decidirSolicitacaoEdicao',
                'pautas.gerirPrazos',

                // Professores
                'professores.viewAny',
                'professores.view',
                'professores.create',
                'professores.update',
                'professores.delete',

                // Avisos
                'avisos.viewAny',
                'avisos.view',
                'avisos.create',
                'avisos.update',
                'avisos.delete',

                // Grupo PAP
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.create',
                'grupopap.update',
                'grupopap.delete',
                'grupopap.definirData',
                'grupopap.alterarTutor',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                // Sugestões de Temas PAP
                'sugestaotema.gerir',

                // Banca de Júri PAP
                'bancajuripap.viewAny',
                'bancajuripap.view',
                'bancajuripap.create',
                'bancajuripap.update',
                'bancajuripap.delete',

                // Elemento Grupo PAP
                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'elementogrupopap.create',
                'elementogrupopap.update',
                'elementogrupopap.delete',
                'elementogrupopap.atualizarNota',

                // Cursos Tutelados
                'curso-tutelado.viewAny',
                'curso-tutelado.view',
                'curso-tutelado.create',
                'curso-tutelado.update',
                'curso-tutelado.delete',

                // Mini-pauta
                'notas.export',

                // Outros
                'usuarios.gerir',
                'acessos.viewAny',
                'acessos.create',
                'relatorios.view',

                // Pagamentos
                'pagamentos.viewAny',
                'pagamentos.view',
                'pagamentos.create',
                'pagamentos.update',
                'pagamentos.delete',

                // Itens Pagáveis
                'itemspagaveis.viewAny',
                'itemspagaveis.view',
                'itemspagaveis.create',
                'itemspagaveis.update',
                'itemspagaveis.delete',

                // Documentos
                'documentos.viewAny',
                'documentos.view',
                'documentos.emitir',
                'documentos.exportar',

                // Confirmação de Matrícula
                'confirmacoes.matricula.viewAny',
                'confirmacoes.matricula.confirmar',

                // Calendários de provas
                'calendario-prova.viewAny',
                'calendario-prova.view',
                'calendario-prova.create',
                'calendario-prova.update',
                'calendario-prova.delete',
                'calendario-prova.toggleAtivo',
            ],

            'Subdirector' => [
                // Instituições
                'instituicoes.view',

                // usuários
                'usuarios.viewAny',
                'usuarios.view',
                'usuarios.create',
                'usuarios.update',
                'usuarios.delete',
                'usuarios.gerir',

                // Regra de Avaliação
                'regra-avaliacao.viewAny',
                'regra-avaliacao.view',
                'regra-avaliacao.create',
                'regra-avaliacao.update',
                'regra-avaliacao.delete',

                // Alunos
                'alunos.viewAny',
                'alunos.view',
                'alunos.update',

                // Turmas
                'turmas.viewAny',
                'turmas.view',
                'turmas.create',
                'turmas.update',
                'turmas.delete',

                // Inscrições
                'inscricoes.viewAny',
                'inscricoes.view',
                'inscricoes.create',
                'inscricoes.update',
                'inscricoes.cancelar',
                'inscricoes.reativar',

                // CursoClasse
                'cursoclasse.viewAny',
                'cursoclasse.view',
                'cursoclasse.create',
                'cursoclasse.update',
                'cursoclasse.delete',

                // classeturnodisciplina
                'classeturnodisciplina.viewAny',
                'classeturnodisciplina.view',
                'classeturnodisciplina.create',
                'classeturnodisciplina.update',
                'classeturnodisciplina.delete',
                'classeturnodisciplina.definirProfessor',
                'classeturnodisciplina.gerirHorarios',

                // Curso Classe Turno
                'cursoclasseturno.viewAny',
                'cursoclasseturno.view',
                'cursoclasseturno.create',
                'cursoclasseturno.update',
                'cursoclasseturno.delete',

                // Pautas
                'pautas.viewAny',
                'pautas.view',
                'historico.manage',

                // Notas
                'notas.create',
                'notas.update',

                // Professores
                'professores.viewAny',
                'professores.view',
                'professores.create',
                'professores.update',

                // Avisos
                'avisos.viewAny',
                'avisos.view',
                'avisos.create',
                'avisos.update',

                // Grupo PAP
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.create',
                'grupopap.update',
                'grupopap.delete',
                'grupopap.definirData',
                'grupopap.alterarTutor',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                // Sugestões de Temas PAP
                'sugestaotema.gerir',

                // Banca de Júri PAP
                'bancajuripap.viewAny',
                'bancajuripap.view',
                'bancajuripap.create',
                'bancajuripap.update',
                'bancajuripap.delete',

                // Elemento Grupo PAP
                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'elementogrupopap.create',
                'elementogrupopap.update',
                'elementogrupopap.delete',
                'elementogrupopap.atualizarNota',

                // Classes
                // 'classes.viewAny',
                // 'classes.view',
                // 'classes.create',
                // 'classes.update',
                // 'classes.delete',

                // Cursos Tutelados
                'curso-tutelado.viewAny',
                'curso-tutelado.view',
                'curso-tutelado.create',
                'curso-tutelado.update',

                // Turnos
                // 'turnos.viewAny',
                // 'turnos.view',
                // 'turnos.create',
                // 'turnos.update',
                // 'turnos.delete',

                // Pagamentos
                'pagamentos.viewAny',
                'pagamentos.view',
                'pagamentos.create',
                'pagamentos.update',
                'pagamentos.delete',

                // Itens Pagáveis
                'itemspagaveis.viewAny',
                'itemspagaveis.view',
                'itemspagaveis.create',
                'itemspagaveis.update',
                'itemspagaveis.delete',

                // Documentos
                'documentos.viewAny',
                'documentos.view',
                'documentos.emitir',
                'documentos.exportar',

                // Mini-pauta
                'notas.export',

                // Outros
                'relatorios.view',

                // Confirmação de Matrícula
                'confirmacoes.matricula.viewAny',
                'confirmacoes.matricula.confirmar',

                // Calendários de provas
                'calendario-prova.viewAny',
                'calendario-prova.view',
                'calendario-prova.create',
                'calendario-prova.update',
                'calendario-prova.delete',
                'calendario-prova.toggleAtivo',
            ],

            'Secretaria' => [
                // Instituições
                'instituicoes.view',

                // Alunos
                'alunos.viewAny',
                'alunos.view',
                'alunos.create',
                'alunos.update',

                // Turmas
                'turmas.viewAny',
                'turmas.view',
                'turmas.create',
                'turmas.update',

                // Pautas
                'pautas.viewAny',
                'pautas.view',
                'historico.manage',

                // Professores
                'professores.viewAny',
                'professores.view',
                'professores.create',
                'professores.update',

                // classeturnodisciplina
                'classeturnodisciplina.viewAny',
                'classeturnodisciplina.view',
                'classeturnodisciplina.definirProfessor',
                'classeturnodisciplina.gerirHorarios',

                // Curso Classe Turno
                'cursoclasseturno.viewAny',
                'cursoclasseturno.view',

                // Avisos
                'avisos.viewAny',
                'avisos.view',
                'avisos.create',
                'avisos.update',

                // Turnos
                // 'turnos.viewAny',
                // 'turnos.view',
                // 'turnos.create',
                // 'turnos.update',

                // Inscrições
                'inscricoes.viewAny',
                'inscricoes.view',
                'inscricoes.create',
                'inscricoes.update',
                'inscricoes.cancelar',
                'inscricoes.reativar',
                // CursoClasse
                'cursoclasse.viewAny',
                'cursoclasse.view',

                // Grupo PAP
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.create',
                'grupopap.update',
                'grupopap.delete',
                'grupopap.definirData',
                'grupopap.alterarTutor',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                // Banca de Júri PAP
                'bancajuripap.viewAny',
                'bancajuripap.view',
                'bancajuripap.create',

                // Elemento Grupo PAP
                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'elementogrupopap.create',
                'elementogrupopap.update',

                // Classes
                // 'classes.viewAny',
                // 'classes.view',
                // 'classes.create',
                // 'classes.update',

                // Cursos Tutelados
                'curso-tutelado.viewAny',
                'curso-tutelado.view',

                // Mini-pauta
                'notas.export',

                // Pagamentos
                'pagamentos.viewAny',
                'pagamentos.view',
                'pagamentos.create',
                'pagamentos.update',

                // Itens Pagáveis
                'itemspagaveis.viewAny',
                'itemspagaveis.view',
                'itemspagaveis.create',
                'itemspagaveis.update',

                // Confirmação de Matrícula
                'confirmacoes.matricula.viewAny',
                'confirmacoes.matricula.confirmar',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],

            'Secretario do Curso' => [
                'historico.manage',
                'grupopap.viewAny',
                'grupopap.view',
                'curso-tutelado.viewAny',
                'curso-tutelado.view',
                'cursoclasse.viewAny',
                'cursoclasse.view',
                'cursoclasseturno.viewAny',
                'cursoclasseturno.view',
                'turmas.viewAny',
                'turmas.view',
                'classeturnodisciplina.viewAny',
                'classeturnodisciplina.view',
                'inscricoes.create',
                'inscricoes.viewAny',
                'inscricoes.view',
                'alunos.viewAny',
                'alunos.view',
                'pautas.viewAny',
                'pautas.view',
                'historico.manage',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],

            'Coordenador' => [

                'curso.secretarios.manage',
                'historico.manage',

                'instituicoes.view',
                'instituicoes.update',

                'alunos.viewAny',
                'alunos.view',

                'colegios.viewAny',

                'professores.viewAny',
                'professores.view',
                'professores.create',
                'professores.update',

                'turmas.viewAny',
                'turmas.view',
                'turmas.create',
                'turmas.update',
                'turmas.delete',

                'pautas.viewAny',
                'pautas.view',
                'historico.manage',

                'pautas.solicitarEdicao',
                'pautas.finalizar',

                'notas.create',
                'notas.update',
                'notas.viewAny',
                'notas.export',

                'avisos.viewAny',
                'avisos.view',
                'avisos.create',
                'avisos.update',

                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.create',
                'grupopap.update',
                'grupopap.aprovar',
                'grupopap.reprovar',
                'grupopap.definirData',
                'grupopap.alterarTutor',
                'grupopap.solicitarMelhoria',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                // Sugestões de temas PAP
                'sugestaotema.gerir',
                'sugestaotema.aprovar',

                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'elementogrupopap.create',
                'elementogrupopap.update',
                'elementogrupopap.atualizarNota',

                'bancajuripap.viewAny',
                'bancajuripap.view',
                'bancajuripap.create',
                'bancajuripap.update',

                // Curso Tutelado
                'curso-tutelado.view',
                'curso-tutelado.update',

                // Curso Classe
                'cursoclasse.viewAny',
                'cursoclasse.view',

                // classeturnodisciplina
                'classeturnodisciplina.viewAny',
                'classeturnodisciplina.view',
                'classeturnodisciplina.create',
                'classeturnodisciplina.update',
                'classeturnodisciplina.delete',
                'classeturnodisciplina.definirProfessor',
                'classeturnodisciplina.gerirHorarios',

                // Confirmação de Matrícula
                'confirmacoes.matricula.viewAny',
                'confirmacoes.matricula.confirmar',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],

            'Coordenador do Grupo Disciplinar' => [
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.aprovar',
                'grupopap.reprovar',
                'grupopap.alterarTutor',
                'grupopap.solicitarMelhoria',
                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                'instituicoes.view',
                // Sugestões de temas PAP
                'sugestaotema.gerir',
                'sugestaotema.aprovar',

                // Cursos Tutelados
                'curso-tutelado.viewAny',
                'curso-tutelado.view',

                'calendario-prova.viewAny',
                'calendario-prova.view',

            ],

            'Membro do Grupo Disciplinar' => [
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.aprovar',
                'grupopap.reprovar',
                'grupopap.alterarTutor',
                'grupopap.solicitarMelhoria',
                'grupopap.selecionarInstituicao',
                'grupopap.selecionarAnoLectivo',

                'instituicoes.view',
                // Cursos Tutelados
                'curso-tutelado.viewAny',
                'curso-tutelado.view',
                'curso-tutelado.update',

                // Sugestões de temas PAP
                'sugestaotema.gerir',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],

            'Professor' => [
                // Usuários
                'usuarios.view',

                // Turmas
                'turmas.viewAny',
                'turmas.view',

                // Pautas
                // 'pautas.viewAny',
                'pautas.view',
                'submissao-prova.viewAny',

                // Notas
                'notas.create',
                'notas.update',

                'pautas.solicitarEdicao',
                'pautas.finalizar',

                // Avisos
                'avisos.viewAny',
                'avisos.view',

                // Grupo PAP
                'grupopap.viewAny',
                'grupopap.view',
                'grupopap.update',

                // Elemento Grupo PAP
                'elementogrupopap.viewAny',
                'elementogrupopap.view',
                'elementogrupopap.create',
                'elementogrupopap.update',

                // Banca de Júri PAP
                'bancajuripap.viewAny',
                'bancajuripap.view',

                // Mini-pauta
                'notas.export',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],

            'Aluno' => [
                // Notas
                'notas.viewAny',

                // Grelha Curricular
                'grelha.viewAny',

                // PAP
                'grupopap.view',
                'grupopap.corrigirTema',
                'grupopap.definirTema',

                'calendario-prova.viewAny',
                'calendario-prova.view',
            ],
        ];

        // Garante que todas as permissões existem no guard correto antes de sincronizar
        $todasPermissoes = collect($mapa)->flatten()->unique()->values();

        $todasPermissoes->each(function (string $permissao) {
            Permission::findOrCreate($permissao, 'tenant');
        });

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($mapa as $roleName => $permissions) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'tenant']
            );

            $role->syncPermissions(
                Permission::whereIn('name', $permissions)
                    ->where('guard_name', 'tenant')
                    ->get()
            );
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
