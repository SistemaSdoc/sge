import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';

import DocumentosHeader from '@/components/solicitacoes-documentos/header';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

import { CertificadosTable } from './components/certificados-table';
import { DocumentoTable } from './components/documento-table';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

const TIPOS = [
  { value: 'certificados', label: 'Certificados' },
  { value: 'outros', label: 'Declarações' },
];

export default function Index() {
  const {
    can = {},
    certificados,
    cursos_certificaveis = [],
    documentos,
    filtros_certificados = {},
    instituicoes_certificaveis = [],
    instituicao_emissora,
    classes,
    navegacao_documentos = [],
  } = usePage().props;
  const [tipo, setTipo] = useState('certificados');

  const filtroTipo = (
    <Select value={tipo} onValueChange={setTipo}>
      <SelectTrigger className="w-full sm:w-52" aria-label="Tipo de documento">
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {TIPOS.map((item) => (
          <SelectItem key={item.value} value={item.value}>
            {item.label}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  );

  const cabecalho = {
    title: 'Emissão directa',
    description:
      'Emita documentos por iniciativa do instituto, sem pedido prévio.',
    links: navegacao_documentos,
  };

  setMobileHeader({
    title: 'Documentos Escolares',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <div className="mx-auto w-full max-w-7xl space-y-4 p-4 md:p-6">
      <Head title="Emissão directa" />

      {tipo === 'certificados' ? (
        <CertificadosTable
          certificados={certificados}
          cursos={cursos_certificaveis}
          instituicoes={instituicoes_certificaveis}
          instituicao={instituicao_emissora}
          filtros={filtros_certificados}
          canEmitir={Boolean(can.emitir)}
          filtroTipo={filtroTipo}
          cabecalho={cabecalho}
        />
      ) : (
        <>
          <DocumentosHeader {...cabecalho}>{filtroTipo}</DocumentosHeader>
          <DocumentoTable
            documentos={documentos ?? []}
            classes={classes ?? []}
          />
        </>
      )}
    </div>
  );
}