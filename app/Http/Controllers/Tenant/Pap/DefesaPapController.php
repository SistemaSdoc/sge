<?php

namespace App\Http\Controllers\Tenant\Pap;

use App\Actions\Tenant\Pap\Defesa\DefinirDataDefesa;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\Pap\Defesa\DefinirDataDefesaRequest;
use App\Models\Tenant\CursoClasse;
use App\Models\Tenant\CursoClasseTurno;
use App\Models\Tenant\CursoTutelado;
use App\Models\Tenant\GrupoPap;
use App\Models\Tenant\Instituicao;
use App\Models\Tenant\Turma;
use App\Traits\NotificaGrupoPap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DefesaPapController extends Controller
{
    use NotificaGrupoPap;

    /**
     * Recebe a operação de definição da data da defesa.
     */
    public function __construct(private readonly DefinirDataDefesa $definirDataDefesa) {}

    /**
     * Redireciona a antiga página de defesa para a página combinada de banca.
     */
    public function index(GrupoPap $grupoPap): RedirectResponse
    {
        return to_route('tenant.dashboard.pap.grupos.banca', ['grupoPap' => $grupoPap]);
    }

    /**
     * Define a data, hora e local da defesa do grupo PAP.
     */
    public function definirData(
        DefinirDataDefesaRequest $request,
        Instituicao $instituicao,
        CursoTutelado $cursoTutelado,
        CursoClasse $cursoClasse,
        CursoClasseTurno $cursoClasseTurno,
        Turma $turma,
        GrupoPap $grupoPap,
    ): RedirectResponse {
        Gate::forUser(Auth::guard('tenant')->user())->authorize('definirData', $grupoPap);

        $this->definirDataDefesa->handle($grupoPap, $request->validated());

        $this->notificarDataDefesaDefinida($grupoPap);

        return to_route('tenant.dashboard.pap.grupos.banca', [
            'grupoPap' => $grupoPap->id,
        ])->with('toast', [
            'type' => 'success',
            'message' => 'Data e local da defesa definidos com sucesso!',
        ]);
    }
}
