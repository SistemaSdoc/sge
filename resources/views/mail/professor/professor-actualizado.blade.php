<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">

    <title>Dados actualizados</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f1f3f4;
            font-family: 'Google Sans', Roboto, Arial, sans-serif;
            font-size: 14px;
            color: #202124;
            padding: 24px 0;
        }

        .email-wrapper {
            max-width: 480px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        }

        /* ---- Header ---- */
        .header {
            text-align: center;
            padding: 32px 40px 24px;
        }

        .header img.logo {
            width: 75px;
            height: 24px;
            object-fit: contain;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 20px;
            font-weight: 400;
            color: #202124;
            line-height: 1.4;
        }

        .header .account-badge {
            align-items: center;
            gap: 8px;
            background: #f8f9fa;
            border: 1px solid #dadce0;
            border-radius: 20px;
            padding: 6px 12px;
            margin-top: 12px;
            font-size: 13px;
            color: #202124;
        }

        .header .account-badge .avatar {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #4285f4;
            color: #fff;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }

        /* ---- Divider ---- */
        .divider {
            border: none;
            border-top: 1px solid #e8eaed;
            margin: 0 40px;
        }

        /* ---- Success Banner ---- */
        .success-banner {
            margin: 24px 24px 20px;
            background: #e6f4ea;
            border-radius: 8px;
            padding: 14px 16px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .success-banner .icon {
            color: #188038;
            font-size: 18px;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .success-banner p {
            font-size: 13px;
            color: #202124;
            line-height: 1.5;
        }

        .success-banner p strong {
            font-weight: 500;
        }

        /* ---- Credentials ---- */
        .section-label {
            padding: 0 24px 12px;
            font-size: 13px;
            color: #202124;
        }

        .credential-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 10px 24px;
        }

        .credential-item .item-icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f1f3f4;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #5f6368;
        }

        .credential-item .item-text {
            min-width: 0;
        }

        .credential-item .item-text .label {
            font-size: 14px;
            color: #202124;
            word-break: break-word;
        }

        .credential-item .item-text .sublabel {
            font-size: 12px;
            color: #5f6368;
            margin-top: 2px;
        }

        /* ---- Security Note ---- */
        .security-note {
            margin: 20px 24px;
            background: #f8f9fa;
            border: 1px solid #dadce0;
            border-radius: 8px;
            padding: 14px 16px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .security-note .shield-icon {
            color: #1a73e8;
            font-size: 20px;
            flex-shrink: 0;
        }

        .security-note .text .title {
            font-size: 13px;
            font-weight: 500;
            color: #202124;
            margin-bottom: 4px;
        }

        .security-note .text p {
            font-size: 12px;
            color: #5f6368;
            line-height: 1.5;
        }

        /* ---- CTA ---- */
        .cta-wrapper {
            text-align: center;
            padding: 8px 24px 24px;
        }

        .cta-button {
            display: inline-block;
            background: #1a73e8;
            color: #ffffff !important;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 10px 24px;
            border-radius: 4px;
            letter-spacing: 0.25px;
        }

        /* ---- Link ---- */
        .access-link {
            padding: 0 24px 20px;
            font-size: 13px;
            color: #202124;
            line-height: 1.5;
            word-break: break-all;
        }

        .access-link a {
            color: #1a73e8;
            text-decoration: none;
        }

        /* ---- Footer ---- */
        .footer {
            padding: 16px 24px;
            border-top: 1px solid #e8eaed;
            text-align: center;
        }

        .footer p {
            font-size: 11px;
            color: #5f6368;
            line-height: 1.6;
        }

        .footer .company {
            margin-top: 8px;
            font-size: 11px;
            color: #80868b;
        }

        @media only screen and (max-width: 520px) {
            body {
                padding: 0;
            }

            .email-wrapper {
                width: 100%;
                border-radius: 0;
            }
        }   

        /* ---- Changes table ---- */
        .changes {
            width: calc(100% - 48px);
            margin: 0 24px 20px;
            border-collapse: collapse;
            font-size: 13px;
        }

        .changes th {
            text-align: left;
            font-weight: 500;
            font-size: 12px;
            color: #5f6368;
            padding: 8px 10px;
            border-bottom: 1px solid #dadce0;
        }

        .changes td {
            padding: 10px;
            border-bottom: 1px solid #e8eaed;
            color: #202124;
            word-break: break-word;
            vertical-align: top;
        }

        .changes td.old {
            color: #5f6368;
            text-decoration: line-through;
        }
    </style>
</head>

<body>

    <div class="email-wrapper">
        @include('mail.partials.institution-logo')

        <div class="header"></div>

        <hr class="divider">

        <br>
        <p style="padding: 0 24px; font-size: 14px; line-height: 1.6; color: #202124;">
            Olá, <strong>{{ $nome }}</strong>!
        </p>

        <p style="padding: 12px 24px 20px; font-size: 14px; line-height: 1.6; color: #202124;">
            Os seus dados de professor foram actualizados. Veja abaixo o que mudou.
        </p>

        <p class="section-label">Alterações efectuadas</p>

        <table class="changes">
            <thead>
                <tr>
                    <th>Campo</th>
                    <th>Antes</th>
                    <th>Depois</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($alteracoes as $campo => $valores)
                    <tr>
                        <td>{{ $campo }}</td>
                        <td class="old">{{ $valores['antes'] ?: '—' }}</td>
                        <td>{{ $valores['depois'] ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="security-note">
            <div class="text">
                <div class="title">Não reconhece esta alteração?</div>
                <p>
                    Se não esperava esta actualização, contacte a direcção da
                    instituição o mais rapidamente possível.
                </p>
            </div>
        </div>

        <div class="cta-wrapper">
            <a href="{{ $url }}" class="cta-button" target="_blank">
                Aceder à plataforma
            </a>
        </div>

        <div class="footer">
            <p>
                Este email foi enviado automaticamente pela
                {{ config('app.name') }}.
                Por favor, não responda directamente a esta mensagem.
            </p>

            <p class="company">
                © {{ date('Y') }} {{ config('app.name') }}. Todos os direitos reservados.
            </p>
        </div>
    </div>

</body>

</html>