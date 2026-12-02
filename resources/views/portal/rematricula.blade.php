@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
@endsection

@section('content')
@if(session('success'))
    <div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i> {{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-redo mr-1"></i> Rematrícula para {{ $anoDestino->ano }}</h3>
    </div>
    <div class="card-body">
        <p class="text-muted">
            A escola está com a rematrícula online aberta para {{ $anoDestino->ano }}.
            Escolha a turma de cada aluno e confirme — a vaga fica garantida na hora.
        </p>

        @foreach($itens as $item)
            <div class="card card-outline {{ $item['matricula_destino'] ? 'card-success' : ($item['elegivel'] ? 'card-primary' : 'card-secondary') }} mb-3">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <h5 class="mb-1">{{ $item['nome'] }}</h5>
                            @if($item['turma_atual_label'])
                                <small class="text-muted">Turma atual: {{ $item['turma_atual_label'] }}</small>
                            @else
                                <small class="text-muted">Sem matrícula ativa no momento</small>
                            @endif
                        </div>
                        <div class="col-md-8">
                            @if($item['matricula_destino'])
                                <span class="badge badge-success p-2">
                                    <i class="fas fa-check mr-1"></i> Rematriculado em {{ $item['turma_destino_label'] }}
                                </span>
                            @elseif($item['elegivel'])
                                <form method="POST" action="{{ route('portal.rematricula.store') }}" class="form-inline flex-wrap" style="gap:.5rem">
                                    @csrf
                                    <input type="hidden" name="matricula_origem_id" value="{{ $item['matricula_origem_id'] }}">
                                    <select name="turma_destino_id" class="form-control" required style="min-width:260px">
                                        <option value="">Escolha a turma para {{ $anoDestino->ano }}…</option>
                                        @foreach($turmas as $turma)
                                            @php $lotada = $turma->capacidade_maxima && $turma->vagas_usadas >= $turma->capacidade_maxima; @endphp
                                            <option value="{{ $turma->id }}" {{ $lotada ? 'disabled' : '' }}>
                                                {{ $turma->nome }}{{ $turma->etapa ? ' — '.$turma->etapa->nome : '' }}
                                                ({{ $turma->escola->nome ?? '' }})
                                                {{ $lotada ? ' — lotada' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check mr-1"></i> Confirmar rematrícula
                                    </button>
                                </form>
                            @else
                                <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Sem matrícula ativa para rematricular — fale com a secretaria.</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
