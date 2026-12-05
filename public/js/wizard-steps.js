/* Wizard de passos compartilhado — contrato:
   <div data-wizard>
     <div class="wz-steps"> .wz-step[data-goto] com .wz-num + .wz-label </div>
     <form novalidate> .wz-pane × N + rodape .wz-foot com
       [data-wz-prev] / [data-wz-next] / [data-wz-submit] </form>
   </div>
   Comportamento: avanca/retrocede validando o painel atual (validacao nativa);
   passos concluidos exibem ✓; erros do servidor reabrem a etapa do primeiro
   campo invalido; o submit percorre todos os paineis e reabre o primeiro
   invalido em vez de falhar silenciosamente em campo escondido. */
(function () {
    function iniciar(root) {
        var steps = Array.from(root.querySelectorAll('.wz-step'));
        var panes = Array.from(root.querySelectorAll('.wz-pane'));
        var form = root.querySelector('form');
        var btnPrev = root.querySelector('[data-wz-prev]');
        var btnNext = root.querySelector('[data-wz-next]');
        var btnSubmit = root.querySelector('[data-wz-submit]');
        var atual = 0;

        function paint() {
            steps.forEach(function (ind, i) {
                var num = ind.querySelector('.wz-num');
                ind.classList.toggle('active', i === atual);
                ind.classList.toggle('done', i < atual);
                if (num) num.textContent = i < atual ? '✓' : String(i + 1);
            });
        }

        function mostrar(i) {
            atual = Math.max(0, Math.min(i, panes.length - 1));
            panes.forEach(function (p, j) { p.classList.toggle('active', j === atual); });
            paint();
            var ultimo = atual === panes.length - 1;
            if (btnPrev) btnPrev.style.display = atual > 0 ? '' : 'none';
            if (btnNext) btnNext.style.display = ultimo ? 'none' : '';
            if (btnSubmit) btnSubmit.style.display = ultimo ? '' : 'none';
        }

        function primeiroInvalido(pane, silencioso) {
            var els = pane.querySelectorAll('input, select, textarea');
            for (var k = 0; k < els.length; k++) {
                var el = els[k];
                if (el.willValidate && !el.checkValidity()) {
                    if (!silencioso) el.reportValidity();
                    return el;
                }
            }
            return null;
        }

        if (btnNext) btnNext.addEventListener('click', function () {
            if (primeiroInvalido(panes[atual], false)) return;
            mostrar(atual + 1);
        });
        if (btnPrev) btnPrev.addEventListener('click', function () { mostrar(atual - 1); });
        steps.forEach(function (ind) {
            ind.addEventListener('click', function () {
                mostrar(parseInt(ind.getAttribute('data-goto'), 10));
            });
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                for (var i = 0; i < panes.length; i++) {
                    var inv = primeiroInvalido(panes[i], true);
                    if (inv) {
                        e.preventDefault();
                        mostrar(i);
                        setTimeout(function () { inv.reportValidity(); }, 50);
                        return;
                    }
                }
            });
        }

        var paneComErro = panes.find(function (p) { return p.querySelector('.invalid-feedback'); });
        mostrar(paneComErro ? panes.indexOf(paneComErro) : 0);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-wizard]').forEach(iniciar);
    });
})();
