<aside class="main-sidebar {{ config('adminlte.classes_sidebar', 'sidebar-dark-primary elevation-4') }}">

    {{-- Sidebar brand logo --}}
    @if(config('adminlte.logo_img_xl'))
        @include('adminlte::partials.common.brand-logo-xl')
    @else
        @include('adminlte::partials.common.brand-logo-xs')
    @endif

    {{-- Sidebar menu --}}
    <div class="sidebar">
        {{-- Seletor de escola da sessao (apenas para quem tem mais de uma
             unidade permitida — o controle some para os demais perfis) --}}
        @include('partials.escola-context-select')

        {{-- Busca de itens do menu: filtra os links pelo texto digitado,
             expandindo os grupos que contem o item encontrado --}}
        <div class="px-2 pt-2" id="menuBuscaWrap">
            <div class="input-group input-group-sm">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-transparent border-right-0 text-muted"><i class="fas fa-search"></i></span>
                </div>
                <input type="text" id="menuBusca" class="form-control border-left-0 bg-transparent text-white"
                       placeholder="Buscar no menu…" autocomplete="off" style="box-shadow:none;">
            </div>
        </div>

        <nav class="pt-2">
            <ul class="nav nav-pills nav-sidebar flex-column {{ config('adminlte.classes_sidebar_nav', '') }}"
                data-widget="treeview" role="menu"
                @if(config('adminlte.sidebar_nav_animation_speed') != 300)
                    data-animation-speed="{{ config('adminlte.sidebar_nav_animation_speed') }}"
                @endif
                @if(!config('adminlte.sidebar_nav_accordion'))
                    data-accordion="false"
                @endif>
                {{-- Configured sidebar links --}}
                @each('adminlte::partials.sidebar.menu-item', $adminlte->menu('sidebar'), 'item')
            </ul>
        </nav>
    </div>

</aside>

@push('js')
<script>
$(function () {
    var $itens = $('.nav-sidebar li');
    $('#menuBusca').on('input', function () {
        var q = $.trim(this.value).toLowerCase();
        if (!q) {
            $itens.css('display', '');
            return;
        }
        // folha casa se o texto do proprio link contem o termo;
        // grupo aparece se algum descendente casa
        function filtrar(li) {
            var $li = $(li);
            var textoProprio = $li.children('a').text().toLowerCase();
            var casaProprio = textoProprio.indexOf(q) !== -1;
            var casaDescendente = false;
            $li.children('ul').children('li').each(function () {
                if (filtrar(this)) { casaDescendente = true; }
            });
            var visivel = casaProprio || casaDescendente;
            $li.css('display', visivel ? '' : 'none');
            if (casaDescendente) { $li.addClass('menu-open'); $li.children('ul').css('display', 'block'); }
            return visivel;
        }
        $('.nav-sidebar').children('li').each(function () { filtrar(this); });
    });
    // limpar com Esc restaura o menu
    $('#menuBusca').on('keydown', function (e) {
        if (e.key === 'Escape') { this.value = ''; $(this).trigger('input'); }
    });
});
</script>
@endpush
