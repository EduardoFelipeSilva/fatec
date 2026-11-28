// ZenEstoque: comportamento comum de todas as telas.
(function () {
  const raiz = document.documentElement;
  const salvar = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };

  // Tema escuro e fonte grande
  const atualizarChaves = () => {
    document.querySelectorAll('[data-estado="tema"]').forEach((c) => (c.checked = raiz.dataset.theme === 'dark'));
    document.querySelectorAll('[data-estado="fonte"]').forEach((c) => (c.checked = raiz.dataset.fonte === 'grande'));
  };
  document.addEventListener('click', (ev) => {
    const alt = ev.target.closest('[data-alternar]');
    if (alt) {
      ev.preventDefault();
      ev.stopPropagation();
      if (alt.dataset.alternar === 'tema') {
        raiz.dataset.theme = raiz.dataset.theme === 'dark' ? 'light' : 'dark';
        salvar('zen-tema', raiz.dataset.theme);
      } else {
        raiz.dataset.fonte = raiz.dataset.fonte === 'grande' ? 'normal' : 'grande';
        salvar('zen-fonte', raiz.dataset.fonte);
      }
      atualizarChaves();
    }
    // Menu lateral no celular
    if (ev.target.closest('[data-abrir-menu]')) document.body.classList.add('menu-aberto');
    if (ev.target.closest('[data-fechar-menu]')) document.body.classList.remove('menu-aberto', 'carrinho-aberto');
    if (ev.target.closest('[data-fechar-toast]')) ev.target.closest('[data-toast]').remove();
  });
  atualizarChaves();

  // Mensagens somem sozinhas
  document.querySelectorAll('[data-toast]').forEach((t, i) => setTimeout(() => t.remove(), 6000 + i * 800));

  // Confirmação antes de ações sensíveis: <form data-confirmar="Texto">
  const modalConf = document.getElementById('modalConfirmar');
  document.addEventListener('submit', (ev) => {
    const f = ev.target;
    if (f.dataset.confirmar && !f.dataset.confirmado && modalConf && window.bootstrap) {
      ev.preventDefault();
      modalConf.querySelector('[data-texto]').textContent = f.dataset.confirmar;
      const ok = modalConf.querySelector('[data-ok]');
      ok.textContent = f.dataset.botao || 'Confirmar';
      const m = bootstrap.Modal.getOrCreateInstance(modalConf);
      ok.onclick = () => { f.dataset.confirmado = '1'; m.hide(); f.requestSubmit ? f.requestSubmit() : f.submit(); };
      m.show();
      return;
    }
    // Evita clique duplo no botão de enviar
    // (formulários que abrem em outra aba, como a exportação, não travam)
    const b = ev.submitter || f.querySelector('button:not([type="button"]), [type="submit"]');
    if (b && !f.dataset.semTrava && f.target !== '_blank') setTimeout(() => (b.disabled = true), 0);
  });

  // Filtro instantâneo de listas: <input data-filtrar="#lista"> e itens com data-busca
  document.querySelectorAll('[data-filtrar]').forEach((inp) => {
    const alvo = document.querySelector(inp.dataset.filtrar);
    const vazio = document.querySelector(inp.dataset.vazio || '#semResultado');
    const norm = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const aplicar = () => {
      const q = norm(inp.value.trim());
      let n = 0;
      alvo.querySelectorAll('[data-busca]').forEach((el) => {
        const ok = !q || norm(el.dataset.busca).includes(q);
        el.style.display = ok ? '' : 'none';
        if (ok) n++;
      });
      if (vazio) vazio.style.display = n ? 'none' : '';
    };
    inp.addEventListener('input', aplicar);
    aplicar();
  });

  // Modais que recebem dados do botão: data-bs-target + data-campos='{"id":1,...}'
  document.addEventListener('show.bs.modal', (ev) => {
    const btn = ev.relatedTarget;
    if (!btn || !btn.dataset.campos) return;
    const dados = JSON.parse(btn.dataset.campos);
    Object.entries(dados).forEach(([k, v]) => {
      ev.target.querySelectorAll(`[data-campo="${k}"]`).forEach((el) => {
        if ('value' in el && el.tagName !== 'BUTTON') el.value = v; else el.textContent = v;
      });
    });
    ev.target.dispatchEvent(new CustomEvent('zen:preenchido', { detail: dados }));
  });
})();
