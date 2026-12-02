# -*- coding: utf-8 -*-
import io, sys
sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')

w = open('resources/views/welcome.blade.php', encoding='utf-8').read()
erros = []

def sub(old, new, label):
    global w
    if old in w:
        w = w.replace(old, new, 1)
        print('ok:', label)
    else:
        erros.append(label)
        print('FALHOU:', label)

# ============ E. SIMULADOR: HTML novo ============
sub('''            <div class="sim-result">
                <div class="sim-box main" id="simBoxMes">
                    <div class="lbl">1º pagamento</div>
                    <div class="val" id="simPrimeiro">R$ 900</div>
                    <div class="obs" id="simPrimeiroObs">implantação + 1º mês já inclusos</div>
                </div>
                <div class="sim-box">
                    <div class="lbl">Demais meses</div>
                    <div class="val" id="simMes">R$ 300<small>/mês</small></div>
                    <div class="obs" id="simMesObs">R$ 1,50 por aluno</div>
                </div>
                <div class="sim-box">
                    <div class="lbl">No plano anual</div>
                    <div class="val" id="simAno">R$ 3.000<small>/ano</small></div>
                    <div class="obs">12 meses pelo preço de 10</div>
                </div>
                <div class="sim-box">
                    <div class="lbl">Armazenamento incluso</div>
                    <div class="val" id="simGb">10 GB</div>
                    <div class="obs">documentos e fotos</div>
                </div>
            </div>''',
'''            <div class="sim-result">
                <div class="sim-box main" id="simBoxMes">
                    <div class="lbl">Por mês</div>
                    <div class="val" id="simMes">R$ 300<small>/mês</small></div>
                    <div class="obs" id="simMesObs">R$ 1,50 por aluno ativo</div>
                </div>
                <div class="sim-box">
                    <div class="lbl">Implantação única</div>
                    <div class="val" id="simImpl">R$ 600</div>
                    <div class="obs">2 mensalidades · <strong>isenta no plano anual</strong></div>
                </div>
                <div class="sim-box">
                    <div class="lbl">No plano anual</div>
                    <div class="val" id="simAno">R$ 250<small>/mês</small></div>
                    <div class="obs" id="simAnoObs">economize R$ 600/ano</div>
                </div>
                <div class="sim-box">
                    <div class="lbl">Armazenamento incluso</div>
                    <div class="val" id="simGb">10 GB</div>
                    <div class="obs">documentos e fotos</div>
                </div>
            </div>''', 'simulador html')

# ============ E2. SIMULADOR: JS novo ============
sub('''    var elMes = document.getElementById('simMes');
    var elMesObs = document.getElementById('simMesObs');
    var elPrimeiro = document.getElementById('simPrimeiro');
    var elPrimeiroObs = document.getElementById('simPrimeiroObs');
    var elAno = document.getElementById('simAno');
    var elGb = document.getElementById('simGb');''',
'''    var elMes = document.getElementById('simMes');
    var elMesObs = document.getElementById('simMesObs');
    var elImpl = document.getElementById('simImpl');
    var elAno = document.getElementById('simAno');
    var elAnoObs = document.getElementById('simAnoObs');
    var elGb = document.getElementById('simGb');''', 'js refs')

sub('''        var mes = Math.max(MINIMO, alunos * POR_ALUNO);
        var ano = mes * 10;
        var primeiro = mes * 3; // implantacao (2x) + primeiro mes (1x)

        // primeiro pagamento
        elPrimeiro.textContent = brl(primeiro);
        elPrimeiroObs.textContent = 'implantação + 1º mês já inclusos';

        // mensal
        elMes.innerHTML = brl(mes) + '<small>/mês</small>';
        var efetivo = mes / Math.max(alunos, 1);
        elMesObs.textContent = mes === MINIMO ? 'mínimo do plano Escola' : brl2(efetivo) + ' por aluno';

        // anual
        elAno.innerHTML = brl(ano) + '<small>/ano</small>';

        // storage
        elGb.textContent = '10 GB';''',
'''        var mes = Math.max(MINIMO, alunos * POR_ALUNO);
        var impl = mes * 2; // implantacao unica = 2 mensalidades (isenta no anual)
        var anualMes = mes * 10 / 12; // equivalente mensal no anual (12 por 10)
        var economia = mes * 2; // economia de 2 meses por ano no anual

        // mensal
        elMes.innerHTML = brl(mes) + '<small>/mês</small>';
        var efetivo = mes / Math.max(alunos, 1);
        elMesObs.textContent = mes === MINIMO ? 'mínimo do plano Escola' : brl2(efetivo) + ' por aluno ativo';

        // implantacao unica
        elImpl.textContent = brl(impl);

        // anual: equivalente mensal + economia
        elAno.innerHTML = brl(anualMes) + '<small>/mês</small>';
        elAnoObs.textContent = 'economize ' + brl(economia) + '/ano';

        // storage
        elGb.textContent = '10 GB';''', 'js calculo')

# msg rede: mesma regra do plano (2+ unidades ou 800+ alunos)
sub('<div class="sim-msg" id="simMsgRede"><i class="fas fa-building"></i> Escola grande ou rede com mais de uma unidade? Fale com a gente — temos condição por volume.</div>',
    '<div class="sim-msg" id="simMsgRede"><i class="fas fa-building"></i> Acima de 800 alunos — ou rede com 2+ unidades — temos condição por volume. Fale com a gente.</div>', 'msg rede')

# ============ F. CARDS ============
sub('<span class="tag">Mais escolhido</span>', '<span class="tag">Plano completo</span>', 'selo plano')

sub('<li><i class="fas fa-check"></i> Implantação única de 2 mensalidades — com migração dos dados e treinamento da equipe inclusos</li>',
    '<li><i class="fas fa-check"></i> Implantação única de 2 mensalidades com migração e treinamento — <strong>isenta no plano anual</strong></li>', 'card escola implantacao')

sub('<li><i class="fas fa-check"></i> Para grupos com <strong>2 ou mais unidades</strong></li>',
    '<li><i class="fas fa-check"></i> Para grupos com <strong>2+ unidades ou 800+ alunos</strong></li>', 'card rede criterio')

# alinhamento da lista dos planos
sub('        .plan{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:2rem;display:flex;flex-direction:column;transition:border-color .2s,transform .2s}',
    '        .plan{background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.12);border-radius:18px;padding:2rem;display:flex;flex-direction:column;transition:border-color .2s,transform .2s;text-align:left}', 'alinhamento cards')

# ============ plan-note + FAQ ============
sub('<p class="plan-note">Cobrança mensal por aluno ativo, calculada automaticamente pelo número de matrículas. O primeiro pagamento é de 3 mensalidades e já inclui o 1º mês — as 2 mensalidades restantes cobrem a implantação, com migração dos dados e treinamento da equipe. No plano anual, 12 meses pelo preço de 10, com a implantação somada ao primeiro pagamento.</p>',
    '<p class="plan-note">Cobrança mensal por aluno ativo, calculada automaticamente pelo número de matrículas. A implantação é cobrada uma única vez (2 mensalidades) e inclui migração dos dados e treinamento da equipe — no plano anual, além de pagar 10 meses e usar 12, a implantação é isenta.</p>', 'plan-note')

sub('<div class="ans">O primeiro pagamento é de 3 mensalidades e já inclui o 1º mês de uso — as outras 2 mensalidades cobrem a implantação completa: migração dos seus dados (alunos, responsáveis, turmas e financeiro), configuração da escola e treinamento da equipe por perfil. Do 2º mês em diante, você paga apenas a mensalidade normal.</div>',
    '<div class="ans">A implantação é cobrada uma única vez, no valor de 2 mensalidades do seu plano, e inclui tudo: migração dos seus dados (alunos, responsáveis, turmas e financeiro), configuração completa da escola e treinamento da equipe por perfil. No plano anual, a implantação é isenta — você não paga nada por ela.</div>', 'faq implantacao')

sub('<div class="ans">Sim. O cadastro cria a estrutura da sua escola em minutos, você já pode cadastrar unidades, usuários e alunos. Para redes maiores, oferecemos implantação assistida.</div>',
    '<div class="ans">Sim — fale com um especialista pelo WhatsApp. Você pode explorar antes a demonstração ao vivo e, quando decidir começar, cuidamos de toda a implantação da sua escola com você.</div>', 'faq comecar agora')

open('resources/views/welcome.blade.php', 'w', encoding='utf-8').write(w)
print('---')
print('erros:', len(erros), erros if erros else '')
