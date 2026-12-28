import { CampoCorrecaoTema } from './campo-correcao-tema';
import { HistoricoCorrecaoTema } from './historico-correcao-tema';

export function SecaoCorrecaoTema({
  correcoesTema,
  campo,
  label,
  podeSolicitarCorrecoes,
  correcoes,
  setData,
  disabled,
  error,
}) {
  /** Texto de correção escrito nesta secção. */
  const value = correcoes[campo];

  /**
   * Atualiza esta correção sem alterar as restantes.
   */
  const atualizarCorrecao = (novoValor) =>
    setData('correcoes', {
      ...correcoes,
      [campo]: novoValor,
    });

  return (
    <>
      <HistoricoCorrecaoTema correcoesTema={correcoesTema} campo={campo} />

      {podeSolicitarCorrecoes && (
        <CampoCorrecaoTema
          campo={campo}
          label={label}
          value={value}
          onChange={atualizarCorrecao}
          disabled={disabled}
          error={error}
        />
      )}
    </>
  );
}
