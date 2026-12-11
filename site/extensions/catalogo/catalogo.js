/*
 * Tela do produto (extensions/catalogo/views/editar.php). Roda depois do admin.js (defer), que monta
 * o JSON dos campos ao salvar: aqui só sugerimos as subcategorias já usadas na linha escolhida,
 * inclusive nos itens novos da lista.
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
})();
