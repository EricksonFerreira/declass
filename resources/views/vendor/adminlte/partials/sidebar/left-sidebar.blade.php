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
        <div class="menu-busca" id="menuBuscaWrap">
            <i class="fas fa-search menu-busca__icone" aria-hidden="true"></i>
            <input type="text" id="menuBusca" class="menu-busca__input"
                   placeholder="Buscar no menu…" autocomplete="off">
            <kbd class="menu-busca__kbd" id="menuBuscaKbd" aria-hidden="true">Ctrl K</kbd>
            <button type="button" class="menu-busca__limpar" id="menuBuscaLimpar"
                    aria-label="Limpar busca" tabindex="-1">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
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
            <div class="menu-busca__vazio" id="menuBuscaVazio" style="display:none">
                Nenhum item do menu encontrado.
            </div>
        </nav>
    </div>

</aside>

@push('js')
<script>
$(function () {
    var $itens = $('.nav-sidebar li');
    var $input = $('#menuBusca');
    var $limpar = $('#menuBuscaLimpar');
    var $kbd = $('#menuBuscaKbd');
    var $vazio = $('#menuBuscaVazio');

    // Ctrl/Cmd+K foca a busca de qualquer ponto da tela
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            $input.trigger('focus');
        }
    });

    $input.on('input', function () {
        var q = $.trim(this.value).toLowerCase();
        $limpar.toggleClass('is-visivel', q.length > 0);
        $kbd.toggle(q.length === 0);

        if (!q) {
            $itens.css('display', '');
            $vazio.hide();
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
        var algumVisivel = false;
        $('.nav-sidebar').children('li').each(function () {
            if (filtrar(this)) { algumVisivel = true; }
        });
        $vazio.toggle(!algumVisivel);
    });

    // botao limpar e Esc restauram o menu completo
    $limpar.on('click', function () {
        $input.val('').trigger('input').trigger('focus');
    });
    $input.on('keydown', function (e) {
        if (e.key === 'Escape') { this.value = ''; $(this).trigger('input'); }
    });
});
</script>
@endpush
