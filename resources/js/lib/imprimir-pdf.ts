export async function imprimirPdf(url: string): Promise<void> {
    const resposta = await fetch(url, { credentials: 'same-origin' });
    const tipo = resposta.headers.get('Content-Type') ?? '';
    const formatoSuportado = tipo.includes('application/pdf') || tipo.includes('text/html');

    if (!resposta.ok || !formatoSuportado) {
        const mensagem = tipo.includes('text/plain')
            ? await resposta.text()
            : 'Não foi possível gerar os documentos para impressão.';
        throw new Error(mensagem);
    }

    const blobUrl = URL.createObjectURL(await resposta.blob());

    // remove o iframe da impressão anterior
    const anterior = document.getElementById('iframe-impressao') as HTMLIFrameElement | null;
    if (anterior) {
        URL.revokeObjectURL(anterior.src);
        anterior.remove();
    }

    const iframe = document.createElement('iframe');
    iframe.id = 'iframe-impressao';
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0';
    iframe.onload = () => {
        window.setTimeout(() => {
            iframe.contentWindow?.focus();
            iframe.contentWindow?.print();
        }, tipo.includes('text/html') ? 1500 : 800);
    };
    iframe.src = blobUrl;
    document.body.appendChild(iframe);
}