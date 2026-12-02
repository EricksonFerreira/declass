@extends('adminlte::page')
@section('title', $titulo)
@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @forelse($porAluno as $grupo)
        <h5 class="font-weight-bold mt-2">{{ $grupo['aluno']->pessoa->nome }}</h5>
        <div class="row">
            @foreach($grupo['cursos'] as $item)
                <div class="col-md-4 col-sm-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="font-weight-bold">{{ $item['curso']->nome }}</h6>
                            <p class="text-muted small">{{ \Illuminate\Support\Str::limit($item['curso']->descricao, 80) }}</p>
                            <div class="progress mb-2" style="height: 8px">
                                <div class="progress-bar bg-success" style="width: {{ $item['progresso'] }}%"></div>
                            </div>
                            <small class="text-muted d-block mb-2">{{ $item['progresso'] }}% concluído · {{ $item['curso']->aulas_count }} aula(s)</small>
                            <a href="{{ route('portal.cursos.show', ['curso' => $item['curso'], 'aluno' => $grupo['aluno']]) }}" class="btn btn-sm btn-primary btn-block">
                                <i class="fas fa-play mr-1"></i> {{ $item['progresso'] > 0 ? 'Continuar' : 'Começar' }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="alert alert-info">Nenhum curso disponível no momento — quando a escola liberar cursos para a sua turma, eles aparecem aqui.</div>
    @endforelse
@stop
