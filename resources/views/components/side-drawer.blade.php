@props([
    'id' => 'sideDrawer',
    'title' => '',
    'formId' => 'drawerForm',
    'action' => '',
    'method' => 'POST',
    'enctype' => null,
    'icon' => null,
    'iconColor' => 'blue',
    'subtitle' => null,
])

{{-- Side Drawer Backdrop --}}
<div id="{{ $id }}Backdrop" class="side-drawer-backdrop"></div>

{{-- Side Drawer --}}
<div id="{{ $id }}" class="side-drawer">
    <div class="side-drawer-handle" aria-hidden="true"><span></span></div>
    <div class="side-drawer-header">
        <div class="sd-head-main">
            @if($icon)
                <span class="sd-ic sd-ic--{{ $iconColor }}"><i class="fas {{ $icon }}"></i></span>
            @endif
            <div class="sd-head-text">
                <h5 id="{{ $id }}Title" class="sd-title">{{ $title }}</h5>
                @if($subtitle)
                    <div class="sd-sub">{{ $subtitle }}</div>
                @endif
            </div>
        </div>
        <button type="button" class="sd-close" id="close{{ $id }}" aria-label="Fechar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <form id="{{ $formId }}" action="{{ $action }}" method="POST" class="flex-grow-1 d-flex flex-column h-100 mb-0" style="min-height:0;" @if($enctype) enctype="{{ $enctype }}" @endif>
        @csrf
        <input type="hidden" name="_method" id="{{ $formId }}Method" value="{{ $method }}">

        <div class="side-drawer-body">
            {{ $slot }}
        </div>

        <div class="side-drawer-footer">
            @isset($footer)
                {{ $footer }}
            @else
                <button type="button" class="btn btn-outline-secondary" id="cancel{{ $id }}">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check mr-1"></i> Salvar</button>
            @endisset
        </div>
    </form>
</div>

@once
@push('css')
    <style>
        /* =====================================================
           MOBILE FIRST — bottom sheet (desliza de baixo)
           ===================================================== */
        .side-drawer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            height: 92vh;
            height: 92dvh;
            background: #ffffff;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -8px 30px rgba(15,23,42,0.25);
            z-index: 1050;
            transform: translateY(105%);
            transition: transform 0.32s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
            will-change: transform;
        }
        .side-drawer.open {
            transform: translateY(0);
        }
        .side-drawer-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            z-index: 1040;
            display: none;
        }
        .side-drawer-backdrop.show {
            display: block;
        }

        /* Alça de arrasto (visual + swipe-down) */
        .side-drawer-handle {
            display: flex;
            justify-content: center;
            padding: 10px 0 4px;
            cursor: grab;
            touch-action: none;
            flex-shrink: 0;
        }
        .side-drawer-handle span {
            width: 44px;
            height: 5px;
            border-radius: 99px;
            background: #cbd5e1;
        }

        /* Cabeçalho no padrao uf: claro, icone em bolha, X circular */
        .side-drawer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .9rem 1rem;
            background: #fbfcfe;
            border-bottom: 1px solid #eef1f6;
            border-radius: 0;
            flex-shrink: 0;
        }
        .sd-head-main {
            display: flex;
            align-items: center;
            gap: .65rem;
            min-width: 0;
        }
        .sd-ic {
            width: 36px;
            height: 36px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .95rem;
            flex-shrink: 0;
        }
        .sd-ic--blue   { background: #e3edfb; color: #3b82f6; }
        .sd-ic--green  { background: #d9f3e3; color: #22c55e; }
        .sd-ic--violet { background: #e9e4fb; color: #8b5cf6; }
        .sd-ic--amber  { background: #fdf0d5; color: #f59e0b; }
        .sd-ic--red    { background: #fde3e3; color: #ef4444; }
        .sd-title {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 700;
            color: #1c2541;
            line-height: 1.25;
        }
        .sd-sub {
            font-size: .78rem;
            color: #7a869e;
            margin-top: .1rem;
        }
        .sd-close {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 1px solid #e3e8f2;
            background: #fff;
            color: #6b7a99;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: .85rem;
            cursor: pointer;
            transition: all .18s;
            flex-shrink: 0;
            padding: 0;
            line-height: 1;
        }
        .sd-close:hover {
            border-color: #dc3545;
            color: #dc3545;
            background: #fff5f5;
        }

        .side-drawer-body {
            flex-grow: 1;
            min-height: 0;
            padding: 1.1rem 1.15rem;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
        }
        /* Inputs maiores no toque + font-size >= 16px evita o auto-zoom do iOS */
        .side-drawer .form-control,
        .side-drawer .custom-select,
        .side-drawer .select2-container .select2-selection {
            font-size: 16px;
            min-height: 44px;
            padding-top: 0.55rem;
            padding-bottom: 0.55rem;
        }
        .side-drawer .form-group > label { font-weight: 600; font-size: 0.9rem; }

        /* Rodape fixo com botoes-pilula */
        .side-drawer-footer {
            padding: .8rem 1.15rem;
            padding-bottom: calc(.8rem + env(safe-area-inset-bottom, 0px));
            border-top: 1px solid #eef1f6;
            background: #fbfcfe;
            display: flex;
            justify-content: flex-end;
            gap: .5rem;
            flex-shrink: 0;
        }
        .side-drawer-footer .btn {
            flex: 1;
            margin-right: 0 !important;
            min-height: 44px;
            font-weight: 600;
            border-radius: 999px;
            padding: .45rem 1.1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Trava o scroll da página atrás do sheet */
        body.side-drawer-locked { overflow: hidden; }

        /* =====================================================
           DESKTOP — drawer lateral direito
           ===================================================== */
        @media (min-width: 576px) {
            .side-drawer {
                left: auto;
                right: 0;
                top: 0;
                bottom: 0;
                width: min(480px, 100vw);
                height: 100vh;
                height: 100dvh;
                border-radius: 0;
                box-shadow: -5px 0 25px rgba(0,0,0,0.15);
                transform: translateX(105%);
            }
            .side-drawer.open { transform: translateX(0); }
            .side-drawer-handle { display: none; }
            .side-drawer-header { padding: 1rem 1.25rem; }
            .side-drawer-body { padding: 1.25rem 1.4rem; }
            .side-drawer .form-control,
            .side-drawer .custom-select,
            .side-drawer .select2-container .select2-selection {
                font-size: inherit;
                min-height: 0;
                padding-top: 0.25rem;
                padding-bottom: 0.25rem;
            }
            .side-drawer .form-group > label { font-weight: 400; font-size: 1rem; }
            .side-drawer-footer .btn {
                flex: none;
                min-height: 0;
            }
        }
    </style>
@endpush
@endonce

@push('js')
    <script>
        $(function() {
            var drawer = document.getElementById('{{ $id }}');
            var backdrop = document.getElementById('{{ $id }}Backdrop');

            function closeDrawer() {
                drawer.classList.remove('open');
                backdrop.classList.remove('show');
            }

            $('#close{{ $id }}, #cancel{{ $id }}, #{{ $id }}Backdrop').on('click', closeDrawer);

            // Fecha com Esc
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && drawer.classList.contains('open')) {
                    closeDrawer();
                }
            });

            // Trava o scroll da página enquanto o drawer/sheet está aberto
            new MutationObserver(function() {
                document.body.classList.toggle('side-drawer-locked', drawer.classList.contains('open'));
            }).observe(drawer, { attributes: true, attributeFilter: ['class'] });

            // Swipe-down na alça/cabeçalho fecha o bottom sheet (mobile)
            var startY = null;
            $('.side-drawer-handle, #{{ $id }} .side-drawer-header').on('touchstart', function(e) {
                startY = e.originalEvent.touches[0].clientY;
            }).on('touchmove', function(e) {
                if (startY === null) { return; }
                var delta = e.originalEvent.touches[0].clientY - startY;
                if (delta > 70) {
                    startY = null;
                    closeDrawer();
                }
            }).on('touchend touchcancel', function() {
                startY = null;
            });
        });
    </script>
@endpush
