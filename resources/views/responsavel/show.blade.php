@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
@stop

@push('css')
<style>
    .uf-card { background: #fff; border: 1px solid #e8edf5; border-radius: 16px; box-shadow: 0 1px 3px rgba(15,23,42,.05); margin-bottom: 1rem; overflow: hidden; }
    .uf-head { display: flex; align-items: center; gap: .6rem; padding: .85rem 1.15rem; border-bottom: 1px solid #f1f5f9; background: #fbfcfe; }
    .uf-head i.hd-ico { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: .78rem; flex-shrink: 0; }
    .uf-head .uf-t { font-size: .86rem; font-weight: 800; color: #0f172a; }
    .uf-head .uf-s { font-size: .72rem; color: #94a3b8; }
    .uf-head .uf-opt { margin-left: auto; font-size: .66rem; font-weight: 700; color: #94a3b8; background: #f1f5f9; border-radius: 999px; padding: 2px 9px; }
    .uf-ic--blue { background: #eff6ff; color: #3b82f6 !important; }
    .uf-ic--green { background: #f0fdf4; color: #22c55e !important; }
    .uf-ic--violet { background: #f5f3ff; color: #8b5cf6 !important; }
    .uf-body { padding: 1.1rem 1.15rem; }

    .rs-perfil { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
    .rs-avatar { width:64px; height:64px; border-radius:18px; display:flex; align-items:center; justify-content:center; font-size:1.35rem; font-weight:700; color:#fff; background:linear-gradient(135deg,#0ea5e9,#6366f1); flex-shrink:0; box-shadow:0 4px 12px rgba(99,102,241,.25); }
    .rs-nome { font-size:1.15rem; font-weight:800; color:#0f172a; margin-bottom:2px; }
    .rs-meta { font-size:.78rem; color:#64748b; }
    .rs-acoes { margin-left:auto; display:flex; gap:.35rem; flex-wrap:wrap; }

    .rs-sec { font-size:.76rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#64748b; margin:1.1rem 0 .5rem; }
    .rs-sec:first-child { margin-top:0; }
    .rs-info { display:grid; grid-template-columns:1fr; gap:.4rem; }
    .rs-item { display:flex; gap:.55rem; align-items:flex-start; padding:.5rem .7rem; border:1.5px solid #eef2f7; border-radius:10px; background:#fbfcfe; transition:border-color .13s; }
    .rs-item:hover { border-color:#dbe4f0; }
    .rs-item > i { color:#3b82f6; width:14px; margin-top:3px; text-align:center; }
    .rs-item label { display:block; font-size:.62rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; margin:0; }
    .rs-item span { font-size:.82rem; color:#1e293b; font-weight:600; }

    .rs-aluno { display:flex; align-items:center; gap:.7rem; padding:.6rem .75rem; border:1.5px solid #eef2f7; border-radius:12px; background:#fff; margin-bottom:.5rem; transition:all .13s; }
    .rs-aluno:hover { border-color:#c7d2fe; background:#fbfcfe; }
    .rs-aluno-av { width:38px; height:38px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:.8rem; color:#fff; background:linear-gradient(135deg,#2563eb,#7c3aed); flex-shrink:0; }
    .rs-aluno-nome { font-size:.86rem; font-weight:700; color:#0f172a; }
    .rs-aluno-badges { margin-top:2px; }
</style>
@endpush

@section('content')
@php
    $p = $responsavel->pessoa;
    $iniciais = collect(explode(' ', trim($p->nome ?? '?')))->filter()->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->take(2)->implode('');
    $endereco = collect([$p->endereco ?? null, $p->cidade ?? null, $p->estado ?? null])->filter()->implode(', ');
    $info = function (string $icon, string $label, $valor) {
        return '<div class="rs-item"><i class="fa '.$icon.'"></i><div><label>'.$label.'</label><span>'.e($valor ?: '—').'</span></div></div>';
    };
@endphp

{{-- Perfil --}}
<div class="uf-card">
    <div class="uf-body py-3 rs-perfil">
        <div class="rs-avatar">{{ $iniciais }}</div>
        <div>
            <div class="rs-nome">{{ $p->nome ?? '—' }}</div>
            <div class="rs-meta">
                @if($p->cpf) CPF {{ $p->cpf }} · @endif
                Responsável
                <span class="badge badge-{{ $responsavel->esta_ativo ? 'success' : 'secondary' }} ml-1">{{ $responsavel->esta_ativo ? 'Ativo' : 'Inativo' }}</span>
            </div>
        </div>
        <div class="rs-acoes">
            <a href="{{ route('responsavel.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left"></i> Voltar</a>
            @can('responsavel.edit')
                <a href="{{ route('responsavel.edit', $responsavel->id) }}" class="btn btn-outline-warning btn-sm"><i class="fa fa-edit"></i> Editar</a>
            @endcan
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-7">
        <div class="uf-card">
            <div class="uf-head">
                <i class="hd-ico fa fa-user uf-ic--blue"></i>
                <div>
                    <div class="uf-t">Dados pessoais</div>
                    <div class="uf-s">Identificação e contato</div>
                </div>
            </div>
            <div class="uf-body">
                <div class="rs-sec"><i class="fa fa-id-card mr-1"></i> Identificação</div>
                <div class="rs-info">
                    {!! $info('fa-user', 'Nome', $p->nome ?? null) !!}
                    {!! $info('fa-user-tag', 'Nome social', $p->nome_social ?? null) !!}
                    {!! $info('fa-id-card', 'CPF', $p->cpf ?? null) !!}
                    {!! $info('fa-address-card', 'RG', $p->rg ?? null) !!}
                    {!! $info('fa-birthday-cake', 'Nascimento', optional($p->data_nascimento ?? null)->format('d/m/Y')) !!}
                    {!! $info('fa-venus-mars', 'Sexo', $sexoLabel) !!}
                </div>
                <div class="rs-sec"><i class="fa fa-address-book mr-1"></i> Contato e endereço</div>
                <div class="rs-info">
                    {!! $info('fa-envelope', 'E-mail', $p->email ?? null) !!}
                    {!! $info('fa-phone', 'Telefone', $p->telefone ?? null) !!}
                    {!! $info('fa-mobile-alt', 'Celular', $p->celular ?? null) !!}
                    {!! $info('fa-map-marker-alt', 'Endereço', ($endereco ?: null) ? $endereco.($p->cep ? ' — CEP '.$p->cep : '') : null) !!}
                </div>
            </div>
        </div>

        <div class="uf-card">
            <div class="uf-head">
                <i class="hd-ico fa fa-briefcase uf-ic--green"></i>
                <div>
                    <div class="uf-t">Dados do responsável</div>
                    <div class="uf-s">Profissão e observações</div>
                </div>
            </div>
            <div class="uf-body">
                <div class="rs-info">
                    {!! $info('fa-briefcase', 'Profissão', $responsavel->profissao ?? null) !!}
                    {!! $info('fa-building', 'Local de trabalho', $responsavel->local_trabalho ?? null) !!}
                    {!! $info('fa-sticky-note', 'Observações', $responsavel->observacoes ?? null) !!}
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="uf-card">
            <div class="uf-head">
                <i class="hd-ico fa fa-user-graduate uf-ic--violet"></i>
                <div>
                    <div class="uf-t">Alunos vinculados</div>
                    <div class="uf-s">Vínculos e permissões por aluno</div>
                </div>
                <span class="uf-opt">{{ $responsavel->alunos->count() }}</span>
            </div>
            <div class="uf-body">
                @forelse($responsavel->alunos as $aluno)
                    @php
                        $iniAluno = collect(explode(' ', trim($aluno->pessoa->nome_exibicao ?? '?')))->filter()->map(fn ($s) => mb_strtoupper(mb_substr($s, 0, 1)))->take(2)->implode('');
                    @endphp
                    <div class="rs-aluno">
                        <div class="rs-aluno-av">{{ $iniAluno }}</div>
                        <div>
                            <a href="{{ route('aluno.show', $aluno->id) }}" class="rs-aluno-nome">{{ $aluno->pessoa->nome_exibicao ?? '—' }}</a>
                            <div class="rs-aluno-badges">
                                <span class="badge badge-info">{{ $tiposVinculo[$aluno->pivot->tipo] ?? $aluno->pivot->tipo }}</span>
                                @if($aluno->pivot->principal)<span class="badge badge-primary">Principal</span>@endif
                                @if($aluno->pivot->pode_retirar)<span class="badge badge-success">Pode retirar</span>@endif
                                @if(!$aluno->pivot->autoriza_contato)<span class="badge badge-secondary">Sem contato</span>@endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4">
                        <i class="fa fa-user-graduate fa-2x text-muted mb-2 d-block"></i>
                        <p class="text-muted mb-0">Nenhum aluno vinculado.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@stop
