<?php

namespace App\Models\Tenant;

use App\Traits\HasSearch;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nome', 'nivel_ensino', 'ordem', 'emite_certificado'])]
class Classe extends Model
{
    use HasSearch, HasUuid;

    protected array $searchable = ['nome', 'nivel_ensino'];

    protected $table = 'classes';

    protected $primaryKey = 'id';

    public function turmas()
    {
        return $this->hasMany(Turma::class, 'classe_id');
    }

    public function cursos()
    {
        return $this->belongsToMany(Curso::class, 'classe_curso');
    }
}
