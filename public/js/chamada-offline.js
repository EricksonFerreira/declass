/* Chamada offline — rascunho local com sincronizacao automatica.
 *
 * Como funciona:
 *  - cada alteracao no formulario da chamada e gravada em localStorage
 *    como rascunho (protege contra queda de conexao, fechamento da
 *    aba e ate bateria acabando no meio da aula);
 *  - o envio tenta a rede primeiro; se falhar, o rascunho fica marcado
 *    como pendente e um aviso persistente aparece no topo;
 *  - quando a conexao volta (evento online ou nova visita a pagina),
 *    o pendente e reenviado sozinho e o aviso some;
 *  - abrir a pagina com rascunho pendente restaura as marcacoes.
 *
 * Nada disso muda o contrato do servidor: o POST/PUT vai com o mesmo
 * corpo de sempre — o backend nem sabe que houve retry.
 */
(function () {
    'use strict';

    const form = document.querySelector('form[data-chamada-offline]');
    if (!form) {
        return;
    }

    const CHAVE = 'declass.chamada.' + form.getAttribute('data-chamada-key');
    const ACAO = form.getAttribute('action');

    function banner() {
        let el = document.getElementById('chamada-offline-banner');
        if (!el) {
            el = document.createElement('div');
            el.id = 'chamada-offline-banner';
            el.className = 'alert alert-warning d-none';
            el.style.position = 'sticky';
            el.style.top = '0';
            el.style.zIndex = '1039';
            form.parentElement.insertBefore(el, form);
        }

        return el;
    }

    function mostrarBanner(texto, tipo) {
        const el = banner();
        el.className = 'alert alert-' + (tipo || 'warning');
        el.innerHTML = '<i class="fas fa-wifi mr-1" style="opacity:.6"></i> ' + texto;
    }

    function esconderBanner() {
        banner().classList.add('d-none');
    }

    function serializar() {
        return new URLSearchParams(new FormData(form)).toString();
    }

    function temPendente() {
        return localStorage.getItem(CHAVE) !== null;
    }

    function gravarRascunho() {
        try {
            localStorage.setItem(CHAVE, serializar());
        } catch (e) { /* storage cheio/bloqueado — o envio normal segue */ }
    }

    function limparRascunho() {
        localStorage.removeItem(CHAVE);
    }

    function restaurarRascunho() {
        const salvo = localStorage.getItem(CHAVE);
        if (!salvo) {
            return;
        }
        const params = new URLSearchParams(salvo);
        params.forEach(function (valor, nome) {
            const campo = form.querySelector('[name="' + CSS.escape(nome) + '"]');
            if (campo && campo.type !== 'checkbox') {
                campo.value = valor;
                // re-sincroniza o checkbox visual a partir do hidden de status
                if (campo.classList.contains('freq-status')) {
                    const linha = campo.closest('tr');
                    const check = linha ? linha.querySelector('.freq-check') : null;
                    if (check) {
                        check.checked = valor === 'presente';
                        check.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
            }
        });
    }

    function online() {
        return navigator.onLine !== false;
    }

    function enviar(corpo) {
        return fetch(ACAO, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: corpo,
            credentials: 'same-origin',
            redirect: 'follow',
        });
    }

    function sincronizarPendente() {
        const salvo = localStorage.getItem(CHAVE);
        if (!salvo || !online()) {
            return;
        }
        mostrarBanner('Conexão restabelecida — sincronizando chamada…', 'info');
        enviar(salvo).then(function (resp) {
            if (resp.ok) {
                limparRascunho();
                mostrarBanner('Chamada sincronizada com sucesso.', 'success');
                setTimeout(esconderBanner, 4000);
            } else {
                mostrarBanner('Servidor respondeu erro — a chamada continua salva neste aparelho e será tentada de novo.');
            }
        }).catch(function () {
            mostrarBanner('Ainda sem conexão — a chamada está salva neste aparelho.');
        });
    }

    // Rascunho a cada alteracao — mesmo antes de qualquer envio.
    form.addEventListener('input', gravarRascunho);
    form.addEventListener('change', gravarRascunho);

    // Envio com fallback offline.
    form.addEventListener('submit', function (evento) {
        evento.preventDefault();
        gravarRascunho();
        const corpo = serializar();

        if (!online()) {
            mostrarBanner('Sem conexão — a chamada está salva neste aparelho e será enviada automaticamente quando a internet voltar.');

            return;
        }

        const botao = form.querySelector('button[type="submit"]');
        if (botao) {
            botao.disabled = true;
        }

        enviar(corpo).then(function (resp) {
            if (resp.ok) {
                limparRascunho();
                window.location.href = resp.url || ACAO.replace(/\/frequencia$/, '');
            } else {
                mostrarBanner('Servidor respondeu erro ' + resp.status + ' — a chamada continua salva neste aparelho. Tente enviar de novo.');
                if (botao) {
                    botao.disabled = false;
                }
            }
        }).catch(function () {
            mostrarBanner('Sem conexão — a chamada está salva neste aparelho e será enviada automaticamente quando a internet voltar.');
            if (botao) {
                botao.disabled = false;
            }
        });
    });

    // Ao voltar a conexao ou abrir a pagina com pendencia, sincroniza.
    window.addEventListener('online', sincronizarPendente);

    if (temPendente()) {
        restaurarRascunho();
        if (online()) {
            sincronizarPendente();
        } else {
            mostrarBanner('Há uma chamada salva neste aparelho aguardando conexão para sincronizar.');
        }
    }
})();
