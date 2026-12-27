<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    use HasUuids;

    public const ACTION_LOGIN = 'auth.login';

    public const ACTION_LOGOUT = 'auth.logout';

    public const ACTION_USER_CREATED = 'users.created';

    public const ACTION_USER_UPDATED = 'users.updated';

    public const ACTION_USER_DELETED = 'users.deleted';

    public const ACTION_USER_PERMISSIONS_UPDATED = 'users.permissions_updated';

    public const ACTION_LESSON_CREATED = 'lessons.created';

    public const ACTION_LESSON_UPDATED = 'lessons.updated';

    public const ACTION_LESSON_PUBLISHED = 'lessons.published';

    public const ACTION_LESSON_CANCELLED = 'lessons.cancelled';

    public const ACTION_LESSON_DELETED = 'lessons.deleted';

    public const ACTION_LESSON_RESTORED = 'lessons.restored';

    public const ACTION_GRADES_UPDATED = 'grades.updated';

    public const ACTION_GRADES_FINALIZED = 'grades.finalized';

    public const ACTION_COUNCIL_NOTES_UPDATED = 'conselho_notes.updated';

    public const ACTION_COUNCIL_NOTES_REVERSED = 'conselho_notes.reversed';

    public const ACTION_GRADE_EDIT_REQUESTED = 'grade_edit.requested';

    public const ACTION_GRADE_EDIT_APPROVED = 'grade_edit.approved';

    public const ACTION_GRADE_EDIT_REJECTED = 'grade_edit.rejected';

    public const ACTION_EXAM_DEADLINE_CREATED = 'exams.deadline_created';

    public const ACTION_EXAM_DEADLINE_UPDATED = 'exams.deadline_updated';

    public const ACTION_EXAM_DEADLINE_EXTENDED = 'exams.deadline_extended';

    public const ACTION_EXAM_DEADLINE_CLOSED = 'exams.deadline_closed';

    public const ACTION_EXAM_SUBMISSION_CREATED = 'exams.submission_created';

    public const ACTION_EXAM_SUBMISSION_EVALUATED = 'exams.submission_evaluated';

    public const ACTION_EXAM_JUSTIFICATION_SUBMITTED = 'exams.justification_submitted';

    public const ACTION_EXAM_JUSTIFICATION_EVALUATED = 'exams.justification_evaluated';

    public const ACTION_STUDENT_UPDATED = 'students.updated';

    public const ACTION_STUDENT_DELETED = 'students.deleted';

    public const ACTION_ENROLLMENT_CREATED = 'enrollment.created';

    public const ACTION_ENROLLMENT_UPDATED = 'enrollment.updated';

    public const ACTION_ENROLLMENT_CANCELLED = 'enrollment.cancelled';

    public const ACTION_ENROLLMENT_REACTIVATED = 'enrollment.reactivated';

    public const ACTION_ENROLLMENT_CONFIRMED = 'enrollment.confirmed';

    public const ACTION_HISTORY_CLASS_CREATED = 'academic_history.class_created';

    public const ACTION_HISTORY_GRADES_SAVED = 'academic_history.grades_saved';

    public const ACTION_HISTORY_GRADES_FINALIZED = 'academic_history.grades_finalized';

    public const ACTION_PAP_GROUP_CREATED = 'pap.group_created';

    public const ACTION_PAP_GROUP_UPDATED = 'pap.group_updated';

    public const ACTION_PAP_GROUP_DELETED = 'pap.group_deleted';

    public const ACTION_PAP_MEMBER_ADDED = 'pap.member_added';

    public const ACTION_PAP_MEMBER_REMOVED = 'pap.member_removed';

    public const ACTION_PAP_THEME_SUBMITTED = 'pap.theme_submitted';

    public const ACTION_PAP_THEME_UPDATED = 'pap.theme_updated';

    public const ACTION_PAP_THEME_APPROVED = 'pap.theme_approved';

    public const ACTION_PAP_THEME_REJECTED = 'pap.theme_rejected';

    public const ACTION_PAP_THEME_IMPROVEMENT_REQUESTED = 'pap.theme_improvement_requested';

    public const ACTION_PAP_THEME_RESUBMITTED = 'pap.theme_resubmitted';

    public const ACTION_PAP_THEME_SENT_TO_COORDINATION = 'pap.theme_sent_to_coordination';

    public const ACTION_PAP_DEFENSE_SCHEDULED = 'pap.defense_scheduled';

    public const ACTION_PAP_JURY_MEMBER_ADDED = 'pap.jury_member_added';

    public const ACTION_PAP_JURY_MEMBER_UPDATED = 'pap.jury_member_updated';

    public const ACTION_PAP_JURY_MEMBER_REMOVED = 'pap.jury_member_removed';

    public const ACTION_PAP_GRADE_UPDATED = 'pap.grade_updated';

    public const ACTION_PAP_WORK_SUBMITTED = 'pap.work_submitted';

    public const ACTION_PAP_WORK_APPROVED_BY_TUTOR = 'pap.work_approved_by_tutor';

    public const ACTION_PAP_WORK_APPROVED = 'pap.work_approved';

    public const ACTION_PAP_WORK_CORRECTION_REQUESTED = 'pap.work_correction_requested';

    public const ACTION_PAP_THEME_SUGGESTION_CREATED = 'pap.theme_suggestion_created';

    public const ACTION_PAP_THEME_SUGGESTION_UPDATED = 'pap.theme_suggestion_updated';

    public const ACTION_PAP_THEME_SUGGESTION_DELETED = 'pap.theme_suggestion_deleted';

    public const ACTION_PAP_THEME_SUGGESTION_APPROVED = 'pap.theme_suggestion_approved';

    public const ACTION_PAP_THEME_SUGGESTION_REJECTED = 'pap.theme_suggestion_rejected';

    public const ACTION_PAP_THEME_SUGGESTION_IMPROVEMENT_REQUESTED = 'pap.theme_suggestion_improvement_requested';

    public const ACTION_PAP_THEME_SUGGESTION_RESUBMITTED = 'pap.theme_suggestion_resubmitted';

    public const ACTION_PAYMENT_CREATED = 'payments.created';

    public const ACTION_PAYMENT_UPDATED = 'payments.updated';

    public const ACTION_PAYMENT_DELETED = 'payments.deleted';

    public const ACTION_FEE_CREATED = 'fees.created';

    public const ACTION_FEES_GENERATED = 'fees.generated';

    public const ACTION_FEE_UPDATED = 'fees.updated';

    public const ACTION_FEE_DELETED = 'fees.deleted';

    public const ACTION_PAYABLE_CREATED = 'payables.created';

    public const ACTION_PAYABLE_UPDATED = 'payables.updated';

    public const ACTION_PAYABLE_DELETED = 'payables.deleted';

    public const ACTION_STRUCTURE_CREATED = 'school_structure.created';

    public const ACTION_STRUCTURE_UPDATED = 'school_structure.updated';

    public const ACTION_STRUCTURE_DELETED = 'school_structure.deleted';

    public const ACTION_TEACHER_CREATED = 'teachers.created';

    public const ACTION_TEACHER_UPDATED = 'teachers.updated';

    public const ACTION_TEACHER_DELETED = 'teachers.deleted';

    public const ACTION_TEACHER_ASSIGNED = 'teachers.assigned';

    public const ACTION_TEACHER_UNASSIGNED = 'teachers.unassigned';

    public const ACTION_ANNOUNCEMENT_CREATED = 'announcements.created';

    public const ACTION_ANNOUNCEMENT_UPDATED = 'announcements.updated';

    public const ACTION_ANNOUNCEMENT_DELETED = 'announcements.deleted';

    public const ACTION_DOCUMENT_ISSUED = 'documents.issued';

    public const ACTION_DOCUMENTS_UPDATED = 'documents.updated';

    public const ACTION_EXAM_CALENDAR_CREATED = 'exam_calendars.created';

    public const ACTION_EXAM_CALENDAR_UPDATED = 'exam_calendars.updated';

    public const ACTION_EXAM_CALENDAR_PUBLISHED = 'exam_calendars.published';

    public const ACTION_EXAM_CALENDAR_UNPUBLISHED = 'exam_calendars.unpublished';

    public const ACTION_EXAM_CALENDAR_DELETED = 'exam_calendars.deleted';

    public const ACTION_LABELS = [
        self::ACTION_LOGIN => 'Início de sessão',
        self::ACTION_LOGOUT => 'Fim de sessão',
        self::ACTION_USER_CREATED => 'Utilizador criado',
        self::ACTION_USER_UPDATED => 'Dados do utilizador alterados',
        self::ACTION_USER_DELETED => 'Utilizador removido',
        self::ACTION_USER_PERMISSIONS_UPDATED => 'Permissões alteradas',
        self::ACTION_LESSON_CREATED => 'Aula registada',
        self::ACTION_LESSON_UPDATED => 'Aula alterada',
        self::ACTION_LESSON_PUBLISHED => 'Aula publicada',
        self::ACTION_LESSON_CANCELLED => 'Aula cancelada',
        self::ACTION_LESSON_DELETED => 'Rascunho de aula removido',
        self::ACTION_LESSON_RESTORED => 'Aula reativada',
        self::ACTION_GRADES_UPDATED => 'Notas lançadas ou alteradas',
        self::ACTION_GRADES_FINALIZED => 'Pauta finalizada',
        self::ACTION_COUNCIL_NOTES_UPDATED => 'Notas alteradas pelo Conselho',
        self::ACTION_COUNCIL_NOTES_REVERSED => 'Decisão do Conselho revertida',
        self::ACTION_GRADE_EDIT_REQUESTED => 'Pedido de edição de pauta enviado',
        self::ACTION_GRADE_EDIT_APPROVED => 'Pedido de edição de pauta aprovado',
        self::ACTION_GRADE_EDIT_REJECTED => 'Pedido de edição de pauta rejeitado',
        self::ACTION_EXAM_DEADLINE_CREATED => 'Prazo de prova criado',
        self::ACTION_EXAM_DEADLINE_UPDATED => 'Prazo de prova alterado',
        self::ACTION_EXAM_DEADLINE_EXTENDED => 'Prazo de prova prorrogado',
        self::ACTION_EXAM_DEADLINE_CLOSED => 'Prazo de prova encerrado',
        self::ACTION_EXAM_SUBMISSION_CREATED => 'Prova submetida',
        self::ACTION_EXAM_SUBMISSION_EVALUATED => 'Submissão de prova avaliada',
        self::ACTION_EXAM_JUSTIFICATION_SUBMITTED => 'Justificativa de não submissão enviada',
        self::ACTION_EXAM_JUSTIFICATION_EVALUATED => 'Justificativa de não submissão avaliada',
        self::ACTION_STUDENT_UPDATED => 'Dados ou turma do aluno alterados',
        self::ACTION_STUDENT_DELETED => 'Aluno removido',
        self::ACTION_ENROLLMENT_CREATED => 'Matrícula criada',
        self::ACTION_ENROLLMENT_UPDATED => 'Matrícula alterada',
        self::ACTION_ENROLLMENT_CANCELLED => 'Matrícula cancelada',
        self::ACTION_ENROLLMENT_REACTIVATED => 'Matrícula reativada',
        self::ACTION_ENROLLMENT_CONFIRMED => 'Matrícula no próximo ano confirmada',
        self::ACTION_HISTORY_CLASS_CREATED => 'Turma de histórico criada',
        self::ACTION_HISTORY_GRADES_SAVED => 'Notas de histórico guardadas',
        self::ACTION_HISTORY_GRADES_FINALIZED => 'Notas de histórico finalizadas',
        self::ACTION_PAP_GROUP_CREATED => 'Grupo PAP criado',
        self::ACTION_PAP_GROUP_UPDATED => 'Grupo PAP alterado',
        self::ACTION_PAP_GROUP_DELETED => 'Grupo PAP removido',
        self::ACTION_PAP_MEMBER_ADDED => 'Elemento adicionado ao grupo PAP',
        self::ACTION_PAP_MEMBER_REMOVED => 'Elemento removido do grupo PAP',
        self::ACTION_PAP_THEME_SUBMITTED => 'Tema PAP submetido',
        self::ACTION_PAP_THEME_UPDATED => 'Tema PAP alterado',
        self::ACTION_PAP_THEME_APPROVED => 'Tema PAP aprovado',
        self::ACTION_PAP_THEME_REJECTED => 'Tema PAP reprovado',
        self::ACTION_PAP_THEME_IMPROVEMENT_REQUESTED => 'Melhorias do tema PAP solicitadas',
        self::ACTION_PAP_THEME_RESUBMITTED => 'Tema PAP reenviado',
        self::ACTION_PAP_THEME_SENT_TO_COORDINATION => 'Tema PAP enviado à coordenação',
        self::ACTION_PAP_DEFENSE_SCHEDULED => 'Defesa PAP agendada',
        self::ACTION_PAP_JURY_MEMBER_ADDED => 'Membro da banca PAP adicionado',
        self::ACTION_PAP_JURY_MEMBER_UPDATED => 'Membro da banca PAP alterado',
        self::ACTION_PAP_JURY_MEMBER_REMOVED => 'Membro da banca PAP removido',
        self::ACTION_PAP_GRADE_UPDATED => 'Nota de elemento PAP alterada',
        self::ACTION_PAP_WORK_SUBMITTED => 'Trabalho PAP submetido',
        self::ACTION_PAP_WORK_APPROVED_BY_TUTOR => 'Trabalho PAP aprovado pelo tutor',
        self::ACTION_PAP_WORK_APPROVED => 'Trabalho PAP aprovado pela coordenação',
        self::ACTION_PAP_WORK_CORRECTION_REQUESTED => 'Correções do trabalho PAP solicitadas',
        self::ACTION_PAP_THEME_SUGGESTION_CREATED => 'Sugestão de tema PAP criada',
        self::ACTION_PAP_THEME_SUGGESTION_UPDATED => 'Sugestão de tema PAP alterada',
        self::ACTION_PAP_THEME_SUGGESTION_DELETED => 'Sugestão de tema PAP removida',
        self::ACTION_PAP_THEME_SUGGESTION_APPROVED => 'Sugestão de tema PAP aprovada',
        self::ACTION_PAP_THEME_SUGGESTION_REJECTED => 'Sugestão de tema PAP rejeitada',
        self::ACTION_PAP_THEME_SUGGESTION_IMPROVEMENT_REQUESTED => 'Melhorias na sugestão de tema PAP solicitadas',
        self::ACTION_PAP_THEME_SUGGESTION_RESUBMITTED => 'Sugestão de tema PAP reenviada',
        self::ACTION_PAYMENT_CREATED => 'Pagamento registado',
        self::ACTION_PAYMENT_UPDATED => 'Pagamento alterado',
        self::ACTION_PAYMENT_DELETED => 'Pagamento anulado',
        self::ACTION_FEE_CREATED => 'Propina criada',
        self::ACTION_FEES_GENERATED => 'Propinas geradas',
        self::ACTION_FEE_UPDATED => 'Propina alterada',
        self::ACTION_FEE_DELETED => 'Propina removida',
        self::ACTION_PAYABLE_CREATED => 'Item pagável criado',
        self::ACTION_PAYABLE_UPDATED => 'Item pagável alterado',
        self::ACTION_PAYABLE_DELETED => 'Item pagável removido',
        self::ACTION_STRUCTURE_CREATED => 'Estrutura escolar criada',
        self::ACTION_STRUCTURE_UPDATED => 'Estrutura escolar alterada',
        self::ACTION_STRUCTURE_DELETED => 'Estrutura escolar removida',
        self::ACTION_TEACHER_CREATED => 'Professor criado',
        self::ACTION_TEACHER_UPDATED => 'Dados do professor alterados',
        self::ACTION_TEACHER_DELETED => 'Professor removido',
        self::ACTION_TEACHER_ASSIGNED => 'Professor atribuído à disciplina',
        self::ACTION_TEACHER_UNASSIGNED => 'Professor desassociado da disciplina',
        self::ACTION_ANNOUNCEMENT_CREATED => 'Aviso criado',
        self::ACTION_ANNOUNCEMENT_UPDATED => 'Aviso alterado',
        self::ACTION_ANNOUNCEMENT_DELETED => 'Aviso removido',
        self::ACTION_DOCUMENT_ISSUED => 'Documento emitido',
        self::ACTION_DOCUMENTS_UPDATED => 'Documentos institucionais actualizados',
        self::ACTION_EXAM_CALENDAR_CREATED => 'Calendário de provas criado',
        self::ACTION_EXAM_CALENDAR_UPDATED => 'Calendário de provas alterado',
        self::ACTION_EXAM_CALENDAR_PUBLISHED => 'Calendário de provas publicado',
        self::ACTION_EXAM_CALENDAR_UNPUBLISHED => 'Calendário de provas despublicado',
        self::ACTION_EXAM_CALENDAR_DELETED => 'Calendário de provas removido',
    ];

    public const ACTION_CATEGORIES = [
        'auth' => 'Acessos',
        'users' => 'Utilizadores e permissões',
        'lessons' => 'Aulas e sumários',
        'grades' => 'Notas e pautas',
        'conselho_notes' => 'Conselho de Notas',
        'grade_edit' => 'Pedidos de edição de pauta',
        'exams' => 'Provas e prazos',
        'students' => 'Alunos',
        'enrollment' => 'Matrículas',
        'academic_history' => 'Histórico académico',
        'pap' => 'Provas de Aptidão Profissional',
        'payments' => 'Pagamentos',
        'fees' => 'Propinas',
        'payables' => 'Itens pagáveis',
        'school_structure' => 'Estrutura escolar',
        'teachers' => 'Professores e atribuições',
        'announcements' => 'Avisos',
        'documents' => 'Documentos',
        'exam_calendars' => 'Calendários de provas',
        'other' => 'Outras ações',
    ];

    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'actor_id',
        'actor_name',
        'actor_email',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'changes',
        'ip_address',
        'user_agent',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public static function categoryForAction(string $action): string
    {
        $category = explode('.', $action, 2)[0];

        return array_key_exists($category, self::ACTION_CATEGORIES)
            ? $category
            : 'other';
    }
}
