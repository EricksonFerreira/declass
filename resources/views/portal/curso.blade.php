@extends('adminlte::page')
@section('title', $titulo)
@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1>{{ $titulo }}</h1>
        <span class="badge badge-success" style="font-size: 1rem">{{ $progresso }}% concluído</span>
    </div>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($curso->descricao)
        <p class="text-muted">{{ $curso->descricao }}</p>
    @endif

    <div class="progress mb-4" style="height: 10px">
        <div class="progress-bar bg-success" style="width: {{ $progresso }}%"></div>
    </div>

    @forelse($aulas as $aula)
        @php $concluida = in_array($aula->id, $concluidas, true); @endphp
        <div class="card {{ $concluida ? 'card-outline card-success' : '' }}">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title">
                    <span class="badge badge-secondary mr-1">{{ $aula->ordem }}</span>
                    {{ $aula->titulo }}
                    @if($aula->duracao_min)
                        <small class="text-muted">· {{ $aula->duracao_min }} min</small>
                    @endif
                </h3>
                @if($concluida)
                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Concluída</span>
                @else
                    <form method="POST" action="{{ route('portal.cursos.concluir', ['aula' => $aula, 'aluno' => $aluno]) }}">
                        @csrf
                        <button class="btn btn-sm btn-success"><i class="fas fa-check mr-1"></i> Marcar como concluída</button>
                    </form>
                @endif
            </div>
            @if($aula->embed_url || $aula->descricao)
                <div class="card-body">
                    @if($aula->embed_url)
                        <div class="embed-responsive embed-responsive-16by9 mb-2">
                            <iframe class="embed-responsive-item" src="{{ $aula->embed_url }}" allowfullscreen></iframe>
                        </div>
                    @endif
                    @if($aula->descricao)
                        <p class="text-muted mb-0">{{ $aula->descricao }}</p>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="alert alert-info">Este curso ainda não tem aulas publicadas.</div>
    @endforelse
@stop
