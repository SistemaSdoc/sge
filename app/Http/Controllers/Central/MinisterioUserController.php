<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Requests\Central\Ministerio\StoreMinisterioUserRequest;
use App\Models\Central\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class MinisterioUserController extends Controller
{
    public function create()
    {
        return Inertia::render('central/ministerio-users/create');
    }

    public function store(StoreMinisterioUserRequest $request)
    {
        $dados = $request->validated();

        $user = User::create([
            'nome' => $dados['nome'],
            'email' => $dados['email'],
            'password' => Hash::make($dados['password']),
        ]);

        $user->assignRole('ministerio');

        return redirect()
            ->route('central.dashboard.ministerio-users.create')
            ->with('success', 'Utilizador do ministério criado!');
    }
}
