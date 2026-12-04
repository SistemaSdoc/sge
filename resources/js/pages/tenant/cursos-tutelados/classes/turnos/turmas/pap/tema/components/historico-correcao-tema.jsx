import { obterCorrecoesDoCampo } from './tema-correcoes';

export function HistoricoCorrecaoTema({ correcoesTema, campo }) {
  if (correcoesTema.length === 0) {
    return null;
  }

  /** Correções deste campo, agrupadas pelas revisões. */
  const correcoes = obterCorrecoesDoCampo(correcoesTema, campo);

  return (
    <div className="mt-4 space-y-3">
      {correcoes.length > 0 ? (
        correcoes.map((correcao) => (
          <blockquote
            key={`${correcao.numeroRevisao}-${correcao.campo}`}
            className="flex flex-col bg-muted px-2 py-2"
          >
            <p className="text-xs leading-3 font-medium text-muted-foreground">
              {correcao.origemRevisao === 'coordenacao'
                ? 'Correções solicitadas pela coordenação nesta versão'
                : 'Correções solicitadas pelo tutor nesta versão'}
            </p>

            <p className="text-sm leading-6 whitespace-pre-line text-muted-foreground italic">
              {correcao.comentario}
            </p>
          </blockquote>
        ))
      ) : (
        <blockquote className="bg-muted px-2 py-1">
          <p className="text-xs leading-6 text-muted-foreground italic">
            Nenhuma correção solicitada.
          </p>
        </blockquote>
      )}
    </div>
  );
}
