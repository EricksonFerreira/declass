@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <h1>{{ $titulo }}</h1>
@stop

@section('content')
    @if(!$iaDisponivel)
        <div class="alert alert-warning">
            <i class="fas fa-robot mr-1"></i> A IA assistente não está configurada nesta empresa.
            Configure em <a href="{{ route('empresa.integracoes') }}">Integrações</a> (endpoint OpenAI-compatible + chave + modelo).
        </div>
    @endif

    <div class="row">
        <div class="col-md-5">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title font-weight-bold">Dados considerados</h3></div>
                <div class="card-body p-0">
                    @if($matricula)
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Disciplina</th><th class="text-center">Média</th><th class="text-center">Avaliações</th></tr></thead>
                            <tbody>
                                @forelse($resumoDisciplinas as $r)
                                    <tr>
                                        <td>{{ $r['disciplina'] }}</td>
                                        <td class="text-center">
                                            <span class="badge badge-{{ $r['media'] >= 6 ? 'success' : 'danger' }}">{{ number_format($r['media'], 1, ',', '.') }}</span>
                                        </td>
                                        <td class="text-center">{{ $r['avaliacoes'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Sem avaliações lançadas no ano letivo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    @else
                        <p class="text-muted p-3 mb-0">Aluno sem matrícula em ano letivo vigente.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title font-weight-bold"><i class="fas fa-robot mr-1"></i> Parecer gerado</h3>
                </div>
                <div class="card-body">
                    @if($parecer)
                        <div class="border rounded p-3 mb-3" style="white-space: pre-line" id="parecerTexto">{{ $parecer }}</div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('parecerTexto').innerText).then(()=>this.innerHTML='<i class=\'fas fa-check mr-1\'></i>Copiado!')">
                            <i class="fas fa-copy mr-1"></i> Copiar texto
                        </button>
                        <small class="text-muted d-block mt-2">Revise e ajuste antes de usar — a IA redige com base nas notas, a decisão final é do professor.</small>
                    @elseif($iaDisponivel && $matricula)
                        <p class="text-muted">Gere o parecer com base nos dados ao lado. O texto vem pronto para revisão.</p>
                    @endif

                    @if($iaDisponivel && $matricula)
                        <form method="POST" action="{{ route('boletim.parecer.gerar', $aluno) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-magic mr-1"></i> {{ $parecer ? 'Gerar novamente' : 'Gerar parecer com IA' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop
