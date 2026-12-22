<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório de prazos expirados</title>
    <style>
        body {
            margin: 0;
            padding: 24px 12px;
            background: #f3f4f6;
            color: #1f2937;
            font-family: Arial, Helvetica, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 10px;
            overflow: hidden;
        }

        .header {
            padding: 28px;
            background: #123859;
            color: #ffffff;
        }

        .header h1 {
            margin: 0 0 8px;
            font-size: 23px;
        }

        .header p {
            margin: 0;
            color: #dbeafe;
            font-size: 14px;
        }

        .content {
            padding: 28px;
        }

        .summary {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 24px 0;
        }

        .metric {
            flex: 1;
            min-width: 130px;
            padding: 16px;
            background: #f8fafc;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
        }

        .metric strong {
            display: block;
            margin-bottom: 6px;
            font-size: 23px;
            color: #123859;
        }

        .metric span {
            font-size: 12px;
            color: #64748b;
        }

        .progress {
            height: 10px;
            margin: 12px 0 6px;
            background: #e5e7eb;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-bar {
            height: 10px;
            background: #16a34a;
        }

        .deadline {
            margin-top: 28px;
            padding-top: 22px;
            border-top: 1px solid #e5e7eb;
        }

        .deadline h2 {
            margin: 0 0 8px;
            color: #123859;
            font-size: 18px;
        }

        .meta {
            margin: 5px 0;
            color: #64748b;
            font-size: 13px;
        }

        .stats {
            margin: 16px 0;
            padding: 14px;
            background: #f8fafc;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.8;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 12px;
        }

        th {
            padding: 10px 8px;
            background: #123859;
            color: #ffffff;
            text-align: left;
        }

        td {
            padding: 9px 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .status {
            font-weight: bold;
        }

        .submitted {
            color: #15803d;
        }

        .missing {
            color: #b91c1c;
        }

        .justified {
            color: #a16207;
        }

        .button {
            display: inline-block;
            margin-top: 24px;
            padding: 13px 20px;
            background: #f9941f;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
        }

        .footer {
            padding: 20px 28px;
            background: #f8fafc;
            color: #64748b;
            font-size: 12px;
            line-height: 1.6;
        }

        @media only screen and (max-width: 600px) {
            .content {
                padding: 18px;
            }

            .header {
                padding: 22px 18px;
            }

            table {
                font-size: 11px;
            }

            th, td {
                padding: 7px 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Relatório de prazos expirados</h1>
            <p>
                {{ $instituicao?->nome ?? 'Instituição' }}
            </p>
        </div>

        <div class="content">
            <p>Olá, <strong>{{ $nome }}</strong>.</p>

            <p>
                Foram identificados
                <strong>{{ count($prazos) }} prazo(s) de prova expirado(s)</strong>.
                Apresentamos abaixo o resumo geral e os detalhes por prazo.
            </p>

            <div class="summary">
                <div class="metric">
                    <strong>{{ count($prazos) }}</strong>
                    <span>Prazos expirados</span>
                </div>

                <div class="metric">
                    <strong>{{ $totais['total'] }}</strong>
                    <span>Total de atribuições</span>
                </div>

                <div class="metric">
                    <strong>{{ $totais['submeteram'] }}</strong>
                    <span>Submeteram</span>
                </div>

                <div class="metric">
                    <strong>{{ $totais['nao_submeteram'] }}</strong>
                    <span>Não submeteram</span>
                </div>

                <div class="metric">
                    <strong>{{ $totais['justificaram'] }}</strong>
                    <span>Com justificativa</span>
                </div>
            </div>

            <h3>Taxa geral de cumprimento: {{ $taxaCumprimento }}%</h3>

            <div class="progress">
                <div
                    class="progress-bar"
                    style="width: {{ $taxaCumprimento }}%;"
                ></div>
            </div>

            @foreach ($prazos as $prazo)
                <div class="deadline">
                    <h2>{{ $prazo['titulo'] }}</h2>

                    <p class="meta">
                        <strong>Disciplina:</strong>
                        {{ $prazo['disciplina'] }}
                    </p>

                    <p class="meta">
                        <strong>Classe:</strong>
                        {{ $prazo['classe'] }}
                    </p>

                    <p class="meta">
                        <strong>Data limite:</strong>
                        {{ $prazo['data_limite'] }}
                    </p>

                    <p class="meta">
                        <strong>Período:</strong>
                        {{ $prazo['periodo'] }}
                    </p>

                    <div class="stats">
                        <strong>Resumo deste prazo</strong><br>

                        Total de atribuições:
                        {{ $prazo['stats']['total'] }}<br>

                        Submeteram:
                        {{ $prazo['stats']['submeteram'] }}<br>

                        Não submeteram:
                        {{ $prazo['stats']['nao_submeteram'] }}<br>

                        Com justificativa:
                        {{ $prazo['stats']['justificaram'] }}<br>

                        Taxa de cumprimento:
                        {{ $prazo['taxa_cumprimento'] }}%
                    </div>

                    @if (! empty($prazo['atribuicoes']))
                        <table>
                            <thead>
                                <tr>
                                    <th>Professor</th>
                                    <th>Turma</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($prazo['atribuicoes'] as $atribuicao)
                                    @php
                                        $estado = $atribuicao['submeteu']
                                            ? 'Submeteu'
                                            : (
                                                $atribuicao['justificativa_status']
                                                    ? 'Justificou'
                                                    : 'Não submeteu'
                                            );

                                        $classeEstado = $atribuicao['submeteu']
                                            ? 'submitted'
                                            : (
                                                $atribuicao['justificativa_status']
                                                    ? 'justified'
                                                    : 'missing'
                                            );
                                    @endphp

                                    <tr>
                                        <td>{{ $atribuicao['professor_nome'] }}</td>
                                        <td>{{ $atribuicao['turma_nome'] }}</td>
                                        <td class="status {{ $classeEstado }}">
                                            {{ $estado }}

                                            @if (! $atribuicao['submeteu'] && $atribuicao['justificativa_status'])
                                                ({{ $atribuicao['justificativa_status'] }})
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="meta">
                            Não foram encontradas atribuições para este prazo.
                        </p>
                    @endif
                </div>
            @endforeach

            <p>
                Recomendamos consultar as atribuições sem submissão e analisar
                as justificações recebidas.
            </p>

            <a href="{{ $url }}" class="button">
                Consultar prazos no sistema
            </a>
        </div>

        <div class="footer">
            <strong>{{ $instituicao?->nome ?? 'Sistema de Gestão Escolar' }}</strong><br>
            Esta mensagem foi gerada automaticamente pelo sistema.
            Não responda directamente a este e-mail.
        </div>
    </div>
</body>
</html>