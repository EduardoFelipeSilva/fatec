// Caixa (PDV): vitrine, carrinho e fechamento da venda.
(function () {
  const { produtos, inicial } = window.ZEN_PDV;
  const $ = (id) => document.getElementById(id);
  const real = (v) => (Math.round(v * 100) / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  const num = (s) => { s = String(s || '').trim(); if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.'); return parseFloat(s) || 0; };
  const norm = (s) => (s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const porId = Object.fromEntries(produtos.map((p) => [p.id, p]));
  const carrinho = new Map(); // id -> quantidade
  let categoria = '';

  // Divide a quantidade pelos lotes (FEFO) com o preço de cada lote
  const dividir = (p, q) => {
    let falta = q, valor = 0, promo = 0;
    for (const l of p.lotes) {
      if (falta <= 0) break;
      const tira = Math.min(falta, l.quantidade);
      valor += Math.round(tira * l.preco_unitario * 100) / 100;
      if (l.promocao_pct) promo = Math.max(promo, l.promocao_pct);
      falta -= tira;
    }
    return { valor, cheio: q * p.preco, promo };
  };

  const desenharVitrine = () => {
    const q = norm($('buscaPdv').value.trim());
    const lista = produtos.filter((p) => (!q || norm(p.nome).includes(q) || (p.codigo && p.codigo === $('buscaPdv').value.trim()))
      && (!categoria || (categoria === 'promo' ? p.promocao_pct > 0 && p.estoque > 0 : String(p.id_categoria) === categoria)));
    $('vitrine').innerHTML = lista.map((p) => {
      const noCar = carrinho.get(p.id) || 0;
      const sem = p.estoque <= 0;
      const info = sem ? (p.vencidos ? 'Só lotes vencidos' : 'Sem estoque') : (p.qtd_promocao ? `${p.estoque} em estoque · ${p.qtd_promocao} na promoção` : `${p.estoque} em estoque`);
      return `<button type="button" class="produto-pdv" data-id="${p.id}" ${sem ? 'disabled' : ''} aria-label="Adicionar ${esc(p.nome)}">
        ${noCar ? `<span class="no-carrinho">${noCar}</span>` : (p.promocao_pct && !sem ? `<span class="promo">−${p.promocao_pct}%</span>` : '')}
        <span class="ic"><i class="bi bi-tag"></i></span>
        <b>${esc(p.nome)}</b>
        <span><span class="p">${real(p.promocao_pct ? p.preco_promocional : p.preco)}</span>${p.promocao_pct && !sem ? `<s>${real(p.preco)}</s>` : ''}</span>
        <small>${info}</small></button>`;
    }).join('');
    $('semProduto').style.display = lista.length ? 'none' : '';
  };

  const calcular = () => {
    let bruto = 0, subtotal = 0, itens = 0;
    const linhas = [];
    carrinho.forEach((q, id) => {
      const p = porId[id];
      const d = dividir(p, q);
      bruto += d.cheio; subtotal += d.valor; itens += q;
      linhas.push({ p, q, ...d });
    });
    subtotal = Math.round(subtotal * 100) / 100;
    const desconto = Math.min(num($('desconto').value), subtotal);
    const total = Math.max(0, Math.round((subtotal - desconto) * 100) / 100);
    return { linhas, bruto, promo: Math.round((bruto - subtotal) * 100) / 100, subtotal, desconto, total, itens };
  };

  const forma = () => document.querySelector('input[name="forma"]:checked');

  const desenharCarrinho = () => {
    const c = calcular();
    $('linhas').innerHTML = c.linhas.map(({ p, q, valor, cheio, promo }) => `
      <div class="linha-carrinho">
        <div class="nome"><b>${esc(p.nome)}</b><small>${real(p.preco)} × ${q} = ${real(cheio)}</small>
          ${promo ? `<div class="promo-txt"><i class="bi bi-lightning-charge"></i> Promoção de validade: economia de ${real(cheio - valor)}</div>` : ''}</div>
        <div class="qtd"><button type="button" data-menos="${p.id}" aria-label="Diminuir">−</button><span>${q}</span><button type="button" data-mais="${p.id}" aria-label="Aumentar">+</button></div>
      </div>`).join('');
    const vazio = !c.linhas.length;
    $('carrinhoVazio').hidden = !vazio;
    $('carrinhoVazio').style.display = vazio ? '' : 'none';
    $('fechamento').hidden = vazio;
    $('esvaziar').hidden = vazio;
    $('qtdItens').textContent = vazio ? '' : `· ${c.itens} item(ns)`;
    $('tBruto').textContent = real(c.bruto);
    $('linhaPromo').hidden = !c.promo; $('tPromo').textContent = '− ' + real(c.promo);
    $('linhaDesc').hidden = !c.desconto; $('tDesc').textContent = '− ' + real(c.desconto);
    $('tTotal').textContent = real(c.total);
    const dinheiro = forma() && forma().dataset.nome === 'dinheiro';
    $('blocoDinheiro').hidden = !dinheiro;
    const rec = num($('recebido').value);
    $('linhaTroco').hidden = !(dinheiro && rec >= c.total && c.total > 0);
    $('tTroco').textContent = real(rec - c.total);
    $('confirmar').querySelector('span').textContent = `Confirmar venda · ${real(c.total)}`;
    if (dinheiro) {
      const op = [...new Set([c.total, Math.ceil(c.total / 10) * 10, Math.ceil(c.total / 50) * 50, Math.ceil(c.total / 100) * 100])].slice(0, 4);
      $('atalhosValor').innerHTML = op.map((v, i) => `<button type="button" class="btn btn-claro btn-sm flex-fill" data-valor="${v.toFixed(2)}">${i === 0 ? 'Exato' : real(v).replace(',00', '')}</button>`).join('');
    }
    $('abrirCarrinho').hidden = vazio;
    $('bcQtd').textContent = `${c.itens} item(ns)`;
    $('bcTotal').textContent = real(c.total);
    desenharVitrine();
  };

  const mostrarErro = (msg) => { $('erro').hidden = !msg; $('erro').querySelector('div').textContent = msg || ''; };
  const adicionar = (id, d = 1) => {
    const p = porId[id];
    const atual = carrinho.get(id) || 0;
    const novo = atual + d;
    mostrarErro('');
    if (novo > p.estoque) { mostrarErro(`Só há ${p.estoque} unidade(s) de ${p.nome} dentro da validade.`); return; }
    if (novo <= 0) carrinho.delete(id); else carrinho.set(id, novo);
    desenharCarrinho();
  };

  document.addEventListener('click', (ev) => {
    const card = ev.target.closest('.produto-pdv');
    if (card) adicionar(+card.dataset.id);
    const mais = ev.target.closest('[data-mais]'); if (mais) adicionar(+mais.dataset.mais);
    const menos = ev.target.closest('[data-menos]'); if (menos) adicionar(+menos.dataset.menos, -1);
    const cat = ev.target.closest('#filtroCategoria .chip');
    if (cat) {
      categoria = cat.dataset.cat;
      document.querySelectorAll('#filtroCategoria .chip').forEach((c) => c.classList.toggle('ativo', c === cat));
      desenharVitrine();
    }
    const pct = ev.target.closest('[data-pct]');
    if (pct) { $('desconto').value = (calcular().subtotal * pct.dataset.pct / 100).toFixed(2).replace('.', ','); desenharCarrinho(); }
    const val = ev.target.closest('[data-valor]');
    if (val) { $('recebido').value = val.dataset.valor.replace('.', ','); desenharCarrinho(); }
  });
  $('abrirCarrinho').addEventListener('click', () => document.body.classList.add('carrinho-aberto'));
  $('esvaziar').addEventListener('click', () => { carrinho.clear(); mostrarErro(''); desenharCarrinho(); });
  $('buscaPdv').addEventListener('input', desenharVitrine);
  $('buscaPdv').addEventListener('keydown', (ev) => {
    // Leitor de código de barras: Enter adiciona o produto com o código exato
    if (ev.key === 'Enter') {
      const p = produtos.find((x) => x.codigo && x.codigo === ev.target.value.trim());
      if (p) { adicionar(p.id); ev.target.value = ''; desenharVitrine(); }
    }
  });
  ['desconto', 'recebido'].forEach((id) => $(id).addEventListener('input', desenharCarrinho));
  document.querySelectorAll('input[name="forma"]').forEach((r) => r.addEventListener('change', desenharCarrinho));

  $('confirmar').addEventListener('click', async () => {
    const c = calcular();
    if (!forma()) { mostrarErro('Escolha a forma de pagamento.'); return; }
    const dados = {
      itens: [...carrinho].map(([id_produto, quantidade]) => ({ id_produto, quantidade })),
      desconto: c.desconto, id_forma_pagamento: +forma().value, valor_recebido: $('recebido').value,
    };
    const fd = new FormData();
    fd.append('acao', 'Finalizar'); fd.append('csrf', document.body.dataset.csrf); fd.append('dados', JSON.stringify(dados));
    $('confirmar').disabled = true;
    try {
      const r = await fetch('../controller/controllerPedido.php', { method: 'POST', body: fd });
      const j = await r.json();
      if (!j.ok) throw new Error(j.erro);
      location.href = 'recibo.php?id=' + j.id + '&novo=1';
    } catch (e) {
      mostrarErro(e.message || 'Não foi possível concluir a venda.');
      $('confirmar').disabled = false;
    }
  });

  if (inicial && porId[inicial] && porId[inicial].estoque > 0) carrinho.set(inicial, 1);
  desenharCarrinho();
})();
