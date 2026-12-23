/*
 * Tela do produto (extensions/catalogo/views/editar.php). Roda depois do admin.js (defer), que monta
 * o JSON dos campos ao salvar: aqui só sugerimos as subcategorias já usadas na linha escolhida,
 * inclusive nos itens novos da lista, e dispensamos o aviso de pendência sem recarregar a página.
 */
(() => {
  const form = document.querySelector('[data-catalogo-form]');
  if (!form) return;

  let porLinha = {};
  try { porLinha = JSON.parse(form.dataset.subcategorias || '{}'); } catch (e) { /* sem sugestões */ }
  const linha = form.querySelector('[data-field="pilar"] select');
  const lista = document.createElement('datalist');
  lista.id = 'catalogo-subcategorias';
  form.append(lista);

  const atualizar = () => {
    const nomes = porLinha[linha ? linha.value : ''] || [];
    lista.replaceChildren(...nomes.map((nome) => new Option(nome, nome)));
  };
  // Itens novos da lista são criados pelo admin.js: liga a sugestão quando o campo ganha foco
  form.addEventListener('focusin', (ev) => {
    const input = ev.target.closest('[data-field="subcategorias"] [data-field="nome"] input');
    if (input) input.setAttribute('list', lista.id);
  });
  if (linha) linha.addEventListener('change', atualizar);
  atualizar();

  // Dismiss the "Pendência" notice without reloading, so unsaved edits in the form are kept.
  const aviso = document.querySelector('[data-dispensar-pendencia]');
  if (aviso) aviso.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    ev.stopPropagation(); // admin.js would treat this submit as "form saved" and stop warning about unsaved edits
    const button = aviso.querySelector('button');
    button.disabled = true;
    try {
      const res = await fetch(aviso.action, {
        method: 'POST', body: new FormData(aviso), credentials: 'same-origin', headers: { Accept: 'application/json' },
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.ok) throw new Error(data.error || 'Não foi possível dispensar o aviso. Tente de novo.');
    } catch (err) {
      button.disabled = false;
      alert(err instanceof TypeError ? 'Sem conexão com o servidor. O aviso continua; tente de novo.' : err.message);
      return;
    }
    // Clear the note in the form too, or the next save would bring it back. A note being rewritten stays.
    const campo = form.querySelector('[data-field="pendencia"] textarea');
    if (campo && campo.value === campo.defaultValue) campo.value = '';
    if (campo) campo.defaultValue = '';
    const ok = document.createElement('div');
    ok.className = 'alert alert-success cat-aviso';
    ok.tabIndex = -1;
    ok.setAttribute('role', 'status');
    ok.textContent = 'Aviso dispensado. Se você mudou outros campos, eles só valem depois de Salvar.';
    aviso.replaceWith(ok);
    ok.focus({ preventScroll: true });
  });
})();
