@extends('adminlte::page')

@section('title', $titulo)

@section('content_header')
    <x-breadcrumb :breadcrumbs="$breadcrumb" />
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card card-outline card-warning mt-4">
            <div class="card-body text-center py-5">
                <i class="fas fa-lock fa-3x text-warning mb-3"></i>
                <h4 class="mb-2">{{ $servicoLabel }} temporariamente suspenso</h4>
                <p class="text-muted mb-4">
                    O acesso a esta área está suspenso porque há mensalidades em atraso.
                    Regularize a situação financeira para voltar a acessar normalmente.
                </p>
                <a href="{{ route('portal.financeiro') }}" class="btn btn-success">
                    <i class="fas fa-barcode mr-1"></i> Ver mensalidades e pagar
                </a>
                <div class="mt-3">
                    <small class="text-muted">Em caso de dúvida ou se o pagamento já foi feito, fale com a secretaria.</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
