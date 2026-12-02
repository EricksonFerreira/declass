@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card card-outline card-primary collapsed-card">
        <div class="card-header">
            <h3 class="card-title font-weight-bold"><i class="fas fa-plus mr-1"></i> Novo curso</h3>
            <div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-plus"></i></button></div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('curso.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-5 form-group">
                        <input type="text" name="nome" class="form-control" required maxlength="150" placeholder="Nome do curso (ex.: Reforço de Matemática)">
                    </div>
                    <div class="col-md-5 form-group">
                        <input type="text" name="descricao" class="form-control" maxlength="2000" placeholder="Descrição breve">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary btn-block"><i class="fas fa-save mr-1"></i> Criar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        @forelse($cursos as $curso)
            <div class="col-md-4 col-sm-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="font-weight-bold">{{ $curso->nome }}</h5>
                        <p class="text-muted small mb-2">{{ \Illuminate\Support\Str::limit($curso->descricao, 90) }}</p>
                        <div class="mb-2">
                            <span class="badge badge-info">{{ $curso->aulas_count }} aula(s)</span>
                            @foreach($curso->turmas->take(3) as $turma)
                                <span class="badge badge-secondary">{{ $turma->nome }}</span>
                            @endforeach
                            @if($curso->turmas->isEmpty())
                                <span class="badge badge-warning">sem turma — invisível no portal</span>
                            @endif
                        </div>
                        <a href="{{ route('curso.show', $curso) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit mr-1"></i> Gerenciar trilha</a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-info">Nenhum curso criado ainda.</div></div>
        @endforelse
    </div>

    @if($cursos->hasPages())
        {{ $cursos->links() }}
    @endif
@stop
