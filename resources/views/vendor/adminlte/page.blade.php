@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@php
    $empresaBranding = app(\App\Support\EmpresaBranding::class);
    $faviconUrl = $empresaBranding->logoUrl();
    $empresaAtual = $empresaBranding->empresaAtual();
    $appName = $empresaAtual?->nome ?: config('app.name', 'DECLASS');
    $pwaIdentidade = app(\App\Services\PwaBrandingService::class)->identidadeParaHost(request()->getHost());
@endphp

{{-- Conta de portal (aluno/responsavel): a logo aponta para o Portal Familiar --}}
@if(Auth::check() && Auth::user()->isPortalAccount())
    @section('dashboard_url', trim((string) config('app.admin_prefix', 'admin'), '/').'/portal')
@endif

@section('meta_tags')
    @parent
    <link rel="shortcut icon" href="{{ $faviconUrl }}" />
    <meta name="theme-color" content="{{ $empresaAtual?->cor_primaria ?: '#0a1628' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $appName }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ $pwaIdentidade['apple_touch'] }}">
@stop

@section('adminlte_css')
    @stack('css')
    @yield('css')
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
    <div class="wrapper">

        {{-- Preloader Animation (fullscreen mode) --}}
        @if($preloaderHelper->isPreloaderEnabled())
            @include('adminlte::partials.common.preloader')
        @endif

        {{-- Top Navbar --}}
        @if($layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.navbar.navbar-layout-topnav')
        @else
            @include('adminlte::partials.navbar.navbar')
        @endif

        {{-- Banner de espelhamento de acesso (superadmin) --}}
        @include('partials.espelhamento-banner')

        {{-- Left Main Sidebar --}}
        @if(!$layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.sidebar.left-sidebar')
        @endif

        {{-- Content Wrapper --}}
        @empty($iFrameEnabled)
            @include('adminlte::partials.cwrapper.cwrapper-default')
        @else
            @include('adminlte::partials.cwrapper.cwrapper-iframe')
        @endempty

        {{-- Footer --}}
        @hasSection('footer')
            @include('adminlte::partials.footer.footer')
        @endif

        {{-- Right Control Sidebar --}}
        @if(config('adminlte.right_sidebar'))
            @include('adminlte::partials.sidebar.right-sidebar')
        @endif

        {{-- Menu inferior (mobile) --}}
        @include('partials.mobile-bottom-nav')

    </div>
@stop

@section('adminlte_js')
    @stack('js')
    @yield('js')

    <script src="{{ asset('js/sweetAlert.min.js') }}"></script>
    <script src="{{ asset('js/form-ux.js') }}"></script>
    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const validationErrors = @json($errors->all());
                if (typeof Swal === 'undefined' || typeof Swal.fire !== 'function' || !validationErrors.length) return;

                Swal.fire({
                    icon: 'error',
                    title: 'Não foi possível salvar. Verifique os campos:',
                    html: '<ul style="text-align:left;margin:0;padding-left:1.2rem;">' +
                        validationErrors.map(function (e) { return '<li>' + e + '</li>'; }).join('') +
                        '</ul>',
                    confirmButtonText: 'OK',
                });
            });
        </script>
    @endif
    @if (session('success') || session('error') || session('toast_success') || session('toast_error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const flashSuccess = @json(session('success') ?? session('toast_success'));
                const flashError = @json(session('error') ?? session('toast_error'));

                const showFlash = (title, message, icon) => {
                    if (!message || typeof Swal === 'undefined' || typeof Swal.fire !== 'function') return;

                    Swal.fire({
                        icon,
                        // title,
                        text: String(message),
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 4500,
                        timerProgressBar: true,
                    });
                };

                if (flashSuccess) {
                    showFlash('Sucesso', flashSuccess, 'success');
                }

                if (flashError) {
                    showFlash('Atenção', flashError, 'error');
                }
            });
        </script>
    @endif

    <script>
        if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('{{ asset('sw.js') }}', { scope: '/' }).catch(function (error) {
                    console.warn('Service worker registration failed:', error);
                });
            });
        }
    </script>

    {{-- PWA: botao de instalar o app quando o navegador oferece o prompt. --}}
    <div id="pwa-install-banner" style="display:none;position:fixed;bottom:16px;left:50%;transform:translateX(-50%);z-index:1050;background:#0a1628;color:#e2e8f0;border-radius:14px;padding:.65rem 1rem;box-shadow:0 8px 30px rgba(0,0,0,.35);align-items:center;gap:.7rem;font-size:.85rem;">
        <img src="{{ $pwaIdentidade['icone_192'] }}" alt="" style="width:30px;height:30px;border-radius:7px;background:#fff;padding:2px;">
        <span>Instalar o app <strong>{{ $pwaIdentidade['nome_curto'] }}</strong> no seu dispositivo?</span>
        <button type="button" id="pwa-install-btn" class="btn btn-primary btn-xs" style="font-size:.78rem;">Instalar</button>
        <button type="button" id="pwa-install-close" class="btn btn-link btn-xs text-muted" style="font-size:.78rem;">Agora não</button>
    </div>
    <script>
        (function () {
            var promptEvent = null;
            var banner = document.getElementById('pwa-install-banner');

            window.addEventListener('beforeinstallprompt', function (event) {
                if (localStorage.getItem('pwa_install_dismissed')) {
                    return;
                }
                event.preventDefault();
                promptEvent = event;
                banner.style.display = 'flex';
            });

            document.getElementById('pwa-install-btn').addEventListener('click', function () {
                banner.style.display = 'none';
                if (! promptEvent) {
                    return;
                }
                promptEvent.prompt();
                promptEvent.userChoice.finally(function () {
                    promptEvent = null;
                });
            });

            document.getElementById('pwa-install-close').addEventListener('click', function () {
                banner.style.display = 'none';
                localStorage.setItem('pwa_install_dismissed', '1');
            });

            window.addEventListener('appinstalled', function () {
                banner.style.display = 'none';
            });
        })();
    </script>
@stop
