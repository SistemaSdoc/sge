import { show as showAluno } from '@/actions/App/Http/Controllers/Tenant/AlunoController';
import { show as showUser } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';

/** Número máximo de avatares apresentados individualmente. */
const ELEMENTOS_VISIVEIS = 2;

/** Pares de cores usados para criar gradientes estáveis por elemento. */
const AVATAR_GRADIENTS = [
  ['#F59E0B', '#EF4444'],
  ['#3B82F6', '#6366F1'],
  ['#10B981', '#059669'],
  ['#EC4899', '#DB2777'],
  ['#8B5CF6', '#7C3AED'],
  ['#06B6D4', '#0891B2'],
  ['#F43F5E', '#E11D48'],
  ['#6366F1', '#4F46E5'],
];

/** Gera o mesmo gradiente para o mesmo ID de elemento. */
const obterGradienteAvatar = (id) => {
  const hash = String(id)
    .split('')
    .reduce((acc, char) => acc + char.charCodeAt(0), 0);
  const [from, to] = AVATAR_GRADIENTS[hash % AVATAR_GRADIENTS.length];

  return `linear-gradient(135deg, ${from}, ${to})`;
};

/** Obtém o URL do perfil se o utilizador tiver acesso ao elemento. */
const obterUrlElemento = (elemento) => {
  if (!elemento.can_view) {
    return null;
  }

  return elemento.is_current_user
    ? showUser.url({ user: elemento.user_id })
    : showAluno.url({ aluno: elemento.id });
};

/**
 * Prepara os avatares visíveis e os dados do indicador de elementos restantes.
 */
export function prepararAvatares(elementos = [], numElementos, obterIniciais) {
  const visiveis = elementos.slice(0, ELEMENTOS_VISIVEIS);
  const totalElementos = numElementos ?? elementos.length;
  const restantes = Math.max(totalElementos - visiveis.length, 0);

  return {
    /** Indica se o grupo não tem elementos. */
    semElementos: totalElementos === 0,
    /** Dados dos avatares visíveis. */
    avatares: visiveis.map((elemento) => ({
      id: elemento.id,
      nome: elemento.nome,
      iniciais: obterIniciais(elemento.nome ?? ''),
      gradiente: obterGradienteAvatar(elemento.id),
      href: obterUrlElemento(elemento),
    })),
    /** Quantidade de elementos não visíveis individualmente. */
    restantes,
    /** Nomes dos restantes elementos para o tooltip. */
    tooltipRestantes:
      elementos
        .slice(ELEMENTOS_VISIVEIS)
        .map((elemento) => elemento.nome ?? '')
        .filter(Boolean)
        .join(', ') || `${restantes} elementos adicionais`,
  };
}
