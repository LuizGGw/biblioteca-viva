const $ = s => document.querySelector(s);

function aviso(t, ok = true) {
    const m = $('#msg');
    if (m) { m.className = ok ? 'ok' : 'erro'; m.textContent = t; }
}
// Envia requisições ao PHP; sessão expirada (401) volta para o login
async function api(url, dados) {
    const r = await fetch(url, dados ? { method: 'POST', body: dados } : {});
    if (r.status == 401) { location.href = 'login.html'; return null; }
    return r;
}
async function carregarOpcoes() {
    for (const s of document.querySelectorAll('select[data-opcoes]')) {
        const atual = s.value;
        const r = await api('php/opcoes.php?tipo=' + s.dataset.opcoes);
        s.innerHTML = '<option value="">Selecione...</option>' + await r.text();
        s.value = atual;
    }
}

async function iniciar() {
    const r = await api('php/auth.php?acao=sessao');
    if (!r) return;
    const u = await r.json();
    if ($('#usuario')) $('#usuario').textContent = u.nome;
    $('#sair').onclick = async e => {
        e.preventDefault();
        await fetch('php/auth.php?acao=sair');
        location.href = 'login.html';
    };
    const f = $('#form'), L = $('#lista');
    if (!f) return;
    const listar = async () => {
        const r = await api(f.dataset.api + '?acao=listar');
        L.innerHTML = r.ok ? await r.text() : '<p class="erro">Acesso negado para o seu perfil.</p>';
        await carregarOpcoes();
    };
    f.onsubmit = async e => {
        e.preventDefault();
        const d = new FormData(f);
        d.append('acao', 'salvar');
        const j = await (await api(f.dataset.api, d)).json();
        aviso(j.msg, j.ok);
        if (j.ok) { f.reset(); f.elements.id.value = ''; listar(); }
    };
    f.onreset = () => { f.elements.id.value = ''; };
    L.onclick = async e => {
        const b = e.target, acao = ['editar', 'excluir', 'devolver'].find(a => b.dataset[a]);
        if (!acao) return;
        const id = b.dataset[acao];
        if (acao == 'editar') {
            const j = await (await api(f.dataset.api + '?acao=obter&id=' + id)).json();
            for (const k in j) if (f.elements[k]) f.elements[k].value = j[k] ?? '';
            return scrollTo(0, 0);
        }
        if (acao == 'excluir' && !confirm('Deseja realmente excluir este registro?')) return;
        const d = new FormData();
        d.append('acao', acao);
        d.append('id', id);
        const j = await (await api(f.dataset.api, d)).json();
        aviso(j.msg, j.ok);
        listar();
    };
    listar();
}

const login = $('#login');
if (login) {
    login.onsubmit = async e => {
        e.preventDefault();
        const j = await (await fetch('php/auth.php', { method: 'POST', body: new FormData(login) })).json();
        j.ok ? location.href = 'index.html' : aviso(j.msg, false);
    };
} else iniciar();
