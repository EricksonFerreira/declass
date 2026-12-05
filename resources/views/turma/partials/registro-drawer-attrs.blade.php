@php $m = $r['model']; @endphp
data-tipo="{{ $r['tipo'] }}"
data-titulo="{{ $r['item'] }}"
data-data="{{ $r['data']?->format('d/m/Y') ?? '—' }}"
data-semana="{{ $r['data']?->locale('pt_BR')->translatedFormat('l') ?? '' }}"
data-disciplina="{{ $r['disciplina'] ?? '' }}"
data-detalhe="{{ $r['detalhe'] ?? '' }}"
@if($r['tipo'] === 'avaliacao')
    data-desc="{{ $m->descricao ?? '' }}"
    data-nota="{{ $m->nota_maxima ?? '' }}"
@endif
@if($r['tipo'] === 'diario')
    @can('diario.frequencia')
        data-lancar-url="{{ route('diario.chamada', ['turma_id' => $m->turma_id, 'disciplina_id' => $m->disciplina_id, 'data' => $m->data?->format('Y-m-d')]) }}"
        data-lancar-label="Chamada"
    @endcan
    @can('diario.edit')
        data-edit-url="{{ route('diario.edit', $m->id) }}"
    @endcan
    @can('diario.destroy')
        data-del-url="{{ route('diario.destroy', $m->id) }}"
    @endcan
@else
    @can('avaliacao.notas')
        data-lancar-url="{{ route('avaliacao.notas', $m->id) }}"
        data-lancar-label="Lançar notas"
    @endcan
    @can('avaliacao.edit')
        data-edit-url="{{ route('avaliacao.edit', $m->id) }}"
    @endcan
    @can('avaliacao.destroy')
        data-del-url="{{ route('avaliacao.destroy', $m->id) }}"
    @endcan
@endif
