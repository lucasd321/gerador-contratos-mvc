// Comunicação com o Front Controller MVC (index.php)
const URL_API = 'index.php';

// Cache local dos registros carregados do banco
const dados = { pessoas: [], imoveis: [], clausulas: [], contratos: [] };
let contratoAtual = null;

// Atalho para pegar elemento pelo ID
const el = id => document.getElementById(id);

// Envia requisições (GET, POST, PUT, DELETE) para o Controller e retorna JSON
async function requisitar(entidade, metodo = 'GET', corpo = null, id = null, acao = null) {
    let url = `${URL_API}?entidade=${entidade}`;
    if (id) url += `&id=${id}`;
    if (acao) url += `&acao=${acao}`;

    const opcoes = { method: metodo, headers: { 'Content-Type': 'application/json' } };
    if (corpo) opcoes.body = JSON.stringify(corpo);

    const resposta = await fetch(url, opcoes);
    const retorno = await resposta.json();

    if (!resposta.ok) throw new Error(retorno.erro || 'Erro na operação');
    return retorno;
}

// Carrega as 4 listas em paralelo e atualiza a tela
async function carregarTudo() {
    try {
        [dados.pessoas, dados.imoveis, dados.clausulas, dados.contratos] = await Promise.all([
            requisitar('pessoas'),
            requisitar('imoveis'),
            requisitar('clausulas'),
            requisitar('contratos')
        ]);
        desenharTabelas();
        preencherSelectsContrato();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

// Funções gerais da interface (abas, alertas, formulários, modal e exclusão)
function abrirAba(nome, botao) {
    document.querySelectorAll('.aba').forEach(a => a.classList.remove('ativa'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    el(`aba-${nome}`).classList.add('ativa');
    botao.classList.add('active');
}

function mostrarAlerta(msg, tipo = 'ok') {
    const caixa = el('alerta');
    caixa.textContent = msg;
    caixa.className = `alerta ${tipo}`;
    setTimeout(() => caixa.classList.add('oculto'), 4500);
}

function limparForm(tipo) {
    el(`form-${tipo}`).reset();
    el(`${tipo}-id`).value = '';
}

function fecharModal() {
    el('modal-contrato').classList.add('oculto');
}

async function excluir(entidade, id) {
    if (!confirm('Deseja realmente excluir este registro?')) return;
    try {
        const res = await requisitar(entidade, 'DELETE', null, id);
        mostrarAlerta(res.mensagem);
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

// Preenchimento dos selects e das tabelas HTML
function preencherSelectsContrato() {
    el('contrato-locador').innerHTML = dados.pessoas
        .filter(p => p.papel === 'LOCADOR')
        .map(p => `<option value="${p.id}">${p.nome} (${p.documento})</option>`).join('');

    el('contrato-locatario').innerHTML = dados.pessoas
        .filter(p => p.papel === 'LOCATARIO')
        .map(p => `<option value="${p.id}">${p.nome} - ${p.ficha_aprovada == 1 ? 'Aprovado' : 'PENDENTE / REPROVADO'}</option>`).join('');

    el('contrato-imovel').innerHTML = dados.imoveis
        .map(i => `<option value="${i.id}">${i.endereco} [${i.finalidade} - R$ ${Number(i.valor_aluguel).toFixed(2)}]</option>`).join('');
}

function desenharTabelas() {
    el('lista-pessoas').innerHTML = dados.pessoas.map(p => `
        <tr>
            <td>${p.id}</td><td>${p.nome}</td><td>${p.documento}</td><td>${p.papel}</td>
            <td><span class="badge ${p.ficha_aprovada == 1 ? 'badge-ok' : 'badge-erro'}">${p.ficha_aprovada == 1 ? 'Aprovada' : 'Pendente'}</span></td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarRegistro('pessoa', ${p.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('pessoas', ${p.id})">Excluir</button>
            </td>
        </tr>`).join('');

    el('lista-imoveis').innerHTML = dados.imoveis.map(i => `
        <tr>
            <td>${i.id}</td><td>${i.endereco}</td><td>${i.finalidade}</td><td>R$ ${Number(i.valor_aluguel).toFixed(2)}</td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarRegistro('imovel', ${i.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('imoveis', ${i.id})">Excluir</button>
            </td>
        </tr>`).join('');

    el('lista-clausulas').innerHTML = dados.clausulas.map(c => `
        <tr>
            <td>${c.id}</td><td>${c.titulo}</td><td>${c.tipo}</td><td>${c.texto.substring(0, 75)}...</td>
            <td>
                <button class="btn-secundario btn-mini" onclick="editarRegistro('clausula', ${c.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('clausulas', ${c.id})">Excluir</button>
            </td>
        </tr>`).join('');

    el('lista-contratos').innerHTML = dados.contratos.map(c => `
        <tr>
            <td>${c.id}</td><td>${c.locador_nome}</td><td>${c.locatario_nome}</td>
            <td>${c.imovel_endereco} <strong>(${c.imovel_finalidade})</strong></td>
            <td><span class="badge badge-ok">${c.status}</span></td><td>${c.modalidade_assinatura}</td>
            <td>
                <button class="btn-sucesso btn-mini" onclick="visualizarContrato(${c.id})">Revisar / PDF</button>
                <button class="btn-secundario btn-mini" onclick="editarRegistro('contrato', ${c.id})">Editar</button>
                <button class="btn-perigo btn-mini" onclick="excluir('contratos', ${c.id})">Excluir</button>
            </td>
        </tr>`).join('');
}

// Mapa de campos para reaproveitar salvar e editar nas 4 abas
const formularios = {
    pessoa:   { entidade: 'pessoas',   campos: { nome: 'pessoa-nome', documento: 'pessoa-documento', papel: 'pessoa-papel', ficha_aprovada: 'pessoa-aprovada' } },
    imovel:   { entidade: 'imoveis',   campos: { endereco: 'imovel-endereco', finalidade: 'imovel-finalidade', valor_aluguel: 'imovel-valor' } },
    clausula: { entidade: 'clausulas', campos: { titulo: 'clausula-titulo', tipo: 'clausula-tipo', texto: 'clausula-texto' } },
    contrato: { entidade: 'contratos', campos: { locador_id: 'contrato-locador', locatario_id: 'contrato-locatario', imovel_id: 'contrato-imovel', modalidade_assinatura: 'contrato-modalidade', status: 'contrato-status', clausulas_adaptadas: 'contrato-adaptadas' } }
};

async function salvarRegistro(tipo, evento) {
    evento.preventDefault();
    const { entidade, campos } = formularios[tipo];
    const id = el(`${tipo}-id`).value;

    const corpo = {};
    for (const [chave, inputId] of Object.entries(campos)) {
        corpo[chave] = el(inputId).value;
    }

    try {
        const res = await requisitar(entidade, id ? 'PUT' : 'POST', corpo, id || null);
        mostrarAlerta(res.mensagem);
        limparForm(tipo);
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

function editarRegistro(tipo, id) {
    const { entidade, campos } = formularios[tipo];
    const item = dados[entidade].find(x => x.id == id);
    if (!item) return;

    el(`${tipo}-id`).value = item.id;
    for (const [chave, inputId] of Object.entries(campos)) {
        el(inputId).value = item[chave] ?? '';
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Modal de revisão do contrato, geração de PDF e assinatura eletrônica
async function visualizarContrato(id) {
    try {
        const res = await requisitar('contratos', 'PUT', null, id, 'revisar');
        contratoAtual = res.contrato;
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
        return;
    }

    const clausulas = contratoAtual.clausulas || [];
    const dataHoje = new Date().toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' });
    const valorFormatado = Number(contratoAtual.valor_aluguel).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

    let htmlClausulas = clausulas.map((cl, i) => `
        <h4>CLÁUSULA ${i + 1}ª - ${cl.titulo}</h4>
        <p>${cl.texto}</p>
    `).join('');

    if (contratoAtual.clausulas_adaptadas && contratoAtual.clausulas_adaptadas.trim() !== '') {
        htmlClausulas += `
            <h4>CLÁUSULA ${clausulas.length + 1}ª - DISPOSIÇÕES ESPECÍFICAS</h4>
            <p>${contratoAtual.clausulas_adaptadas}</p>
        `;
    }

    el('documento-contrato').innerHTML = `
        <h2>CONTRATO DE LOCAÇÃO DE IMÓVEL ${contratoAtual.imovel_finalidade.toUpperCase()}</h2>
        <p>Pelo presente instrumento particular de locação de imóvel, as partes abaixo qualificadas:</p>
        <p><strong>LOCADOR:</strong> ${contratoAtual.locador_nome}, inscrito no CPF/CNPJ sob o nº <strong>${contratoAtual.locador_doc}</strong>.</p>
        <p><strong>LOCATÁRIO:</strong> ${contratoAtual.locatario_nome}, inscrito no CPF/CNPJ sob o nº <strong>${contratoAtual.locatario_doc}</strong>, com ficha cadastral devidamente aprovada.</p>
        <p><strong>OBJETO:</strong> O LOCADOR dá em locação ao LOCATÁRIO o imóvel situado em <strong>${contratoAtual.imovel_endereco}</strong>, com finalidade estritamente <strong>${contratoAtual.imovel_finalidade}</strong>, pelo valor mensal de <strong>${valorFormatado}</strong>.</p>
        ${htmlClausulas}
        <h4>FORO E FORMALIZAÇÃO</h4>
        <p>Fica eleito o foro da comarca de Patrocínio/MG para dirimir quaisquer dúvidas oriundas deste contrato. Modalidade de assinatura definida: <strong>${contratoAtual.modalidade_assinatura}</strong>.</p>
        <p style="margin-top: 25px;">Patrocínio/MG, ${dataHoje}.</p>
        <div class="assinaturas">
            <div><strong>${contratoAtual.locador_nome}</strong><br>LOCADOR</div>
            <div><strong>${contratoAtual.locatario_nome}</strong><br>LOCATÁRIO</div>
        </div>
    `;
    el('modal-contrato').classList.remove('oculto');
}

async function gerarPDF() {
    if (contratoAtual) {
        try {
            const res = await requisitar('contratos', 'PUT', null, contratoAtual.id, 'gerarPDF');
            contratoAtual = res.contrato;
            carregarTudo();
        } catch (err) {
            mostrarAlerta(err.message, 'erro');
            return;
        }
    }
    window.print();
}

async function simularAssinaturaEletronica() {
    if (!contratoAtual) return;
    try {
        const res = await requisitar('contratos', 'PUT', { modalidade_assinatura: 'Eletrônica' }, contratoAtual.id, 'assinar');
        mostrarAlerta(res.mensagem);
        fecharModal();
        carregarTudo();
    } catch (err) {
        mostrarAlerta(err.message, 'erro');
    }
}

// Inicialização da página e conexão dos 4 formulários
document.addEventListener('DOMContentLoaded', () => {
    carregarTudo();
    Object.keys(formularios).forEach(tipo => {
        el(`form-${tipo}`).addEventListener('submit', e => salvarRegistro(tipo, e));
    });
});
