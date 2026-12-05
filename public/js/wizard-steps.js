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

        // ---------- Sinalizacao de obrigatorios pendentes ----------
        // Lista ao lado do Salvar quais campos obrigatorios ainda faltam;
        // o clique no Salvar com pendencias salta para a etapa do campo e o destaca.
        function rotuloDe(el) {
            var lbl = (el.labels && el.labels[0]) ||
                (el.id && root.querySelector('label[for="' + el.id + '"]')) ||
                (el.closest('[class*="col"], .form-group') || {}).querySelector && el.closest('[class*="col"], .form-group').querySelector('label');
            var txt = lbl ? lbl.textContent : (el.getAttribute('placeholder') || el.name || 'Campo');
            return txt.replace(/\*/g, '').replace(/\s+/g, ' ').trim().split('\n')[0].trim() || 'Campo';
        }

        function obrigatoriosFaltantes() {
            var vistos = {};
            var faltam = [];
            panes.forEach(function (pane) {
                var els = pane.querySelectorAll('input, select, textarea');
                for (var k = 0; k < els.length; k++) {
                    var el = els[k];
                    var invalido = (el.willValidate && !el.checkValidity()) ||
                        (el.type === 'hidden' && el.required && !el.value);
                    if (!invalido) continue;
                    // radios/checkboxes em grupo: uma vez so por name
                    var chave = (el.type === 'radio' || el.type === 'checkbox') ? (el.name || el.id) : (el.id || el.name);
                    if (vistos[chave]) continue;
                    vistos[chave] = true;
                    faltam.push({ el: el, rotulo: rotuloDe(el), pane: pane });
                }
            });
            return faltam;
        }

        var hint = null;
        var foot = root.querySelector('.wz-foot');
        if (foot && btnSubmit) {
            hint = document.createElement('span');
            hint.className = 'wz-missing';
            hint.style.display = 'none';
            var nav = foot.querySelector(".wz-nav, .tarefa-wizard-foot__nav");
            foot.insertBefore(hint, nav || foot.firstChild);
        }

        function pintarFaltantes() {
            if (!hint) return [];
            var faltam = obrigatoriosFaltantes();
            if (faltam.length) {
                var nomes = faltam.map(function (f) { return f.rotulo; });
                hint.textContent = 'Faltam: ' + nomes.slice(0, 3).join(', ') + (nomes.length > 3 ? ' (+' + (nomes.length - 3) + ')' : '');
                hint.style.display = '';
                btnSubmit.classList.add('wz-submit-off');
                btnSubmit.setAttribute('aria-disabled', 'true');
            } else {
                hint.style.display = 'none';
                btnSubmit.classList.remove('wz-submit-off');
                btnSubmit.removeAttribute('aria-disabled');
            }
            return faltam;
        }

        if (form && btnSubmit) {
            form.addEventListener('input', pintarFaltantes);
            form.addEventListener('change', pintarFaltantes);
            btnSubmit.addEventListener('click', function (e) {
                var faltam = pintarFaltantes();
                if (!faltam.length) return;
                e.preventDefault();
                e.stopPropagation();
                var primeiro = faltam[0];
                mostrar(panes.indexOf(primeiro.pane));
                hint.classList.remove('wz-missing--shake');
                void hint.offsetWidth;
                hint.classList.add('wz-missing--shake');
                setTimeout(function () {
                    if (primeiro.el.willValidate) {
                        primeiro.el.reportValidity();
                    } else {
                        var visivel = primeiro.pane.querySelector('[id="' + primeiro.el.id.replace(/_id$/, '') + '_display"]') || primeiro.el;
                        visivel.classList && visivel.classList.add('is-invalid');
                    }
                }, 60);
            }, true);
            pintarFaltantes();
        }

        var paneComErro = panes.find(function (p) { return p.querySelector('.invalid-feedback'); });
        mostrar(paneComErro ? panes.indexOf(paneComErro) : 0);
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-wizard]').forEach(iniciar);
    });
})();
