import { useForm } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { FieldError } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { definirData } from '@/actions/App/Http/Controllers/Tenant/Pap/DefesaPapController';
import { definirData as definirDataColegio } from '@/actions/App/Http/Controllers/Tenant/Colegios/Pap/GrupoPapController';
import { useDialog } from '@/hooks/use-dialog';

export function DefinirDataDefesaForm({
  grupoPap,
  params,
  routeContext = 'instituicao',
}) {
  const { closeDialog } = useDialog();
  const { data, setData, put, processing, errors, setError } = useForm({
    data_defesa: grupoPap?.data_defesa
      ? grupoPap.data_defesa.split('T')[0]
      : '',
    hora_defesa: grupoPap?.data_defesa
      ? grupoPap.data_defesa.split('T')[1]?.slice(0, 5)
      : '',
    local_defesa: grupoPap?.local_defesa ?? '',
  });

  const submit = () => {
    if (!data.data_defesa) {
      setError('data_defesa', 'A data da defesa é obrigatória.');

      return;
    }

    if (!data.hora_defesa) {
      setError('hora_defesa', 'A hora da defesa é obrigatória.');

      return;
    }

    const rotaDefinirData =
      routeContext === 'colegio' ? definirDataColegio : definirData;

    put(rotaDefinirData.url(params), {
      onSuccess: () => {
        closeDialog();
      },
    });
  };

  return (
    <div className="space-y-4 py-2">
      <div className="space-y-1.5">
        <Label htmlFor="data_defesa">Data da defesa</Label>
        <Input
          id="data_defesa"
          type="date"
          value={data.data_defesa}
          onChange={(e) => setData('data_defesa', e.target.value)}
        />
        {errors.data_defesa && <FieldError>{errors.data_defesa}</FieldError>}
      </div>

      <div className="space-y-1.5">
        <Label htmlFor="hora_defesa">Hora da defesa</Label>
        <Input
          id="hora_defesa"
          type="time"
          value={data.hora_defesa}
          onChange={(e) => setData('hora_defesa', e.target.value)}
        />
        {errors.hora_defesa && <FieldError>{errors.hora_defesa}</FieldError>}
      </div>

      <div className="space-y-1.5">
        <Label htmlFor="local_defesa">Local da defesa</Label>
        <Input
          id="local_defesa"
          type="text"
          placeholder="Ex: Sala 12, Bloco A"
          value={data.local_defesa}
          onChange={(e) => setData('local_defesa', e.target.value)}
        />
        {errors.local_defesa && <FieldError>{errors.local_defesa}</FieldError>}
      </div>

      <div className="flex justify-end gap-3">
        <Button variant="outline" onClick={closeDialog}>
          Cancelar
        </Button>
        <Button onClick={submit} disabled={processing}>
          {processing ? 'A definir...' : 'Definir data'}
        </Button>
      </div>
    </div>
  );
}
