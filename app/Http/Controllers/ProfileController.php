<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BreadcrumbService;
use App\Support\UploadStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(private BreadcrumbService $breadcrumbService) {}

    public function edit(Request $request)
    {
        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbIndex('Meu Perfil');
        $user = $request->user()->loadMissing(['empresa']);

        return view('perfil.edit', [
            'user' => $user,
            'titulo' => 'Meu Perfil',
            'breadcrumb' => $breadcrumb,
            'apenasFoto' => $user->perfilApenasFoto(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_if($request->user()->perfilApenasFoto(), 403);

        $data = $request->validate([
            'telefone' => ['nullable', 'string', 'max:30'],
            'celular' => ['nullable', 'string', 'max:30'],
            'cidade' => ['nullable', 'string', 'max:120'],
        ]);

        $request->user()->update($data);

        return redirect()->route('profile.edit')->with('success', 'Dados de contato atualizados com sucesso.');
    }

    public function updateFoto(Request $request): RedirectResponse
    {
        $request->validate([
            'foto' => \App\Support\UploadRules::contexto('foto_usuario', ['required', 'image']),
        ]);

        $user = $request->user();
        $foto = $request->file('foto');

        if (! $foto instanceof UploadedFile || ! $foto->isValid()) {
            throw ValidationException::withMessages([
                'foto' => 'O arquivo de foto nao foi enviado corretamente. Tente novamente.',
            ]);
        }

        $diretorioFoto = $user->empresa_id
            ? "empresas/{$user->empresa_id}/usuarios/foto"
            : 'plataforma/usuarios/foto';

        $path = UploadStorage::putImage($foto, $diretorioFoto, null, 'public');
        if (! $path) {
            throw ValidationException::withMessages([
                'foto' => 'O arquivo de foto nao foi enviado corretamente. Tente novamente.',
            ]);
        }

        if ($user->foto_perfil) {
            UploadStorage::deleteFile($user->foto_perfil, 'public');
        }

        $user->foto_perfil = $path;
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Foto de perfil atualizada com sucesso.');
    }

    public function editPassword(Request $request)
    {
        $breadcrumb = $this->breadcrumbService->prepararBreadcrumbEdit('Meu Perfil', 'profile.edit', 'Alterar Senha');

        return view('perfil.alterar-senha', [
            'titulo' => 'Alterar Senha',
            'breadcrumb' => $breadcrumb,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Senha alterada com sucesso.');
    }

    public function forcePasswordEdit(Request $request)
    {
        if (! (bool) ($request->user()?->forcar_troca_senha ?? false)) {
            return redirect()->route('home');
        }

        return view('perfil.forcar-nova-senha', [
            'titulo' => 'Definir Nova Senha',
        ]);
    }

    public function forcePasswordUpdate(Request $request): RedirectResponse
    {
        if (! (bool) ($request->user()?->forcar_troca_senha ?? false)) {
            return redirect()->route('home');
        }

        $data = $request->validate(
            [
                'password' => [
                    'required',
                    'string',
                    Password::min(8)->mixedCase()->numbers()->symbols(),
                    'confirmed',
                ],
            ],
            [
                'password.required' => 'A nova senha e obrigatoria.',
                'password.confirmed' => 'A confirmacao da nova senha nao corresponde.',
                'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
                'password.mixed' => 'A senha deve conter letra maiuscula e minuscula.',
                'password.numbers' => 'A senha deve conter pelo menos um numero.',
                'password.symbols' => 'A senha deve conter pelo menos um caractere especial.',
            ]
        );

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->forcar_troca_senha = false;
        $user->email_verified_at = now();
        $user->save();

        return redirect()->to($this->redirectPosTrocaSenha($user))
            ->with('success', 'Senha atualizada com sucesso.');
    }

    private function redirectPosTrocaSenha(User $user): string
    {
        return route('home');
    }
}
