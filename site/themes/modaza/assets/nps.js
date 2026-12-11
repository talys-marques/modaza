/*
 * Pesquisa de satisfação (NPS da Emarsys): lê nome, e-mail, CPF e nota do link do e-mail, envia
 * a nota na hora e o resto do formulário depois, por um iframe escondido. Só na página "satisfacao".
 */
(function(){
// ─── Estado global ─────────────────────────────────────────────────────
var autoSubmissionCompleted = false;
// ─── Remove chaves duplas de merge tag não resolvido (ex: "{{Marcos}}")
//     antes de qualquer valor vindo da URL seguir para a Emarsys ─────────
function limparValorTageamento(valor){
if (valor === null || valor === undefined) return valor;
return String(valor)
.replace(/^\s*\{{1,2}\s*/, '')   // remove "{{ " ou "{ " do início
.replace(/\s*\}{1,2}\s*$/, '')   // remove " }}" ou " }" do final
.trim();
}
// ─── Lê parâmetro de ?search OU de #hash?param (já higienizado) ───────
function getURLParameter(name){
var searchParams = new URLSearchParams(window.location.search);
if (searchParams.get(name) !== null) return limparValorTageamento(searchParams.get(name));
var hash = window.location.hash;
var qIdx = hash.indexOf('?');
if (qIdx !== -1){
var hashParams = new URLSearchParams(hash.substring(qIdx));
if (hashParams.get(name) !== null) return limparValorTageamento(hashParams.get(name));
}
return null;
}
// ─── Verifica presença de #nps ou ?nps no link ────────────────────────
function verificarAcessoNPS(){
var full = window.location.pathname + window.location.search + window.location.hash;
return full.indexOf('?nps') !== -1 || full.indexOf('#nps') !== -1;
}
// ─── Captura os dados enviados via tageamento na URL ──────────────────
function capturarDadosURL(){
return {
from:      getURLParameter('from'),
nps:       getURLParameter('nps'),
email:     getURLParameter('email'),
cpf:       getURLParameter('cpf'),
nome:      getURLParameter('nome'),
sobrenome: getURLParameter('sobrenome')
};
}
// ─── Cor do badge de acordo com a nota (0-10, vermelho→verde) ─────────
var npsColors = ["#B71C1C","#C62828","#D84315","#E64A19","#EF6C00","#F9A825","#FBC02D","#C0CA33","#8BC34A","#689F38","#33691E"];
// ─── Exibe a nota recebida via tageamento no badge de confirmação ─────
function exibirNotaRecebida(nps){
var badge = document.getElementById('npsModazaScoreBadge');
if (!badge) return;
var n = parseInt(nps, 10);
if (isNaN(n) || n < 0 || n > 10){
badge.textContent = nps || '–';
return;
}
badge.textContent = n;
badge.style.background = npsColors[n];
}
// ─── Preenche os campos ocultos com os dados capturados na URL ────────
function preencherCamposURL(dadosUrl){
if (dadosUrl.nome){
document.getElementById('inp_1').value = dadosUrl.nome;
}
if (dadosUrl.sobrenome){
document.getElementById('inp_2').value = dadosUrl.sobrenome;
}
if (dadosUrl.email){
document.getElementById('inp_3').value    = dadosUrl.email;
document.getElementById('emailField').value = dadosUrl.email;
}
if (dadosUrl.cpf){
document.getElementById('inp_12939').value = dadosUrl.cpf.replace(/\D/g, '');
}
if (dadosUrl.nps !== null && dadosUrl.nps !== undefined){
document.getElementById('inp_17594').value = dadosUrl.nps;
}
}
// ─── Envia via GET (iframe oculto) sem sair da página ─────────────────
function enviarViaIframe(fields){
return new Promise(function(resolve){
var iframe = document.createElement('iframe');
iframe.name = 'nps_modaza_' + Date.now();
Object.assign(iframe.style, {
display: 'none', width: '1px', height: '1px',
position: 'absolute', left: '-9999px', top: '-9999px',
visibility: 'hidden', opacity: '0'
});
iframe.sandbox = 'allow-forms allow-scripts allow-same-origin';
iframe.onload = function(){
setTimeout(function(){ if (iframe.parentNode) document.body.removeChild(iframe); }, 1000);
};
document.body.appendChild(iframe);
var form = document.createElement('form');
form.method = 'GET';
form.action = 'https://link.taqi.com.br/u/register.php';
form.target = iframe.name;
form.style.display = 'none';
Object.keys(fields).forEach(function(key){
var input = document.createElement('input');
input.type  = 'hidden';
input.name  = key;
input.value = fields[key];
form.appendChild(input);
});
document.body.appendChild(form);
form.submit();
setTimeout(function(){ if (form.parentNode) document.body.removeChild(form); }, 2000);
resolve();
});
}
// ─── Envio imediato dos dados capturados via tageamento ────────────────
function enviarDadosIniciais(dadosUrl){
var mainForm = document.getElementById('mainForm');
var fields = {
CID: mainForm.CID.value,
SID: mainForm.SID.value,
UID: mainForm.UID.value,
f:   mainForm.f.value,
p:   mainForm.p.value,
a:   mainForm.a.value,
el:  dadosUrl.email || '',
llid: mainForm.llid.value,
c: mainForm.c.value,
counted: mainForm.counted.value,
RID: mainForm.RID.value,
mailnow: mainForm.mailnow.value,
inp_1:     dadosUrl.nome      || '',
inp_2:     dadosUrl.sobrenome || '',
inp_3:     dadosUrl.email     || '',
inp_12939: dadosUrl.cpf ? dadosUrl.cpf.replace(/\D/g, '') : '',
inp_17594: dadosUrl.nps       || ''
};
return enviarViaIframe(fields);
}
// ─── Visual fixo (cor + boca) de cada uma das 5 posições da escala,
//     da mais positiva (verde) à mais negativa (vermelho). Rótulos e
//     valores reais variam por pergunta via data-labels / data-values. ─
var scaleVisuals = [
{ color:'#2E8B3D', mouth:'M7.5 14c1.6 2.6 7.4 2.6 9 0' },   // melhor
{ color:'#8DC63F', mouth:'M8 14.5c1.2 1.6 6.8 1.6 8 0' },
{ color:'#E8B923', mouth:'M8 15.5h8' },
{ color:'#E58A2E', mouth:'M8 16c1.2-1.2 6.8-1.2 8 0' },
{ color:'#D64545', mouth:'M8 16.5c1.2-2 6.8-2 8 0' }        // pior
];
function buildFaceSVG(mouthPath){
return '<svg viewBox="0 0 24 24" fill="none">' +
'<circle cx="8.5" cy="10" r="1.3" fill="#fff"/>' +
'<circle cx="15.5" cy="10" r="1.3" fill="#fff"/>' +
'<path d="' + mouthPath + '" stroke="#fff" stroke-width="1.6" stroke-linecap="round" fill="none"/>' +
'</svg>';
}
function montarEmojiRows(){
document.querySelectorAll('.nps-modaza-emoji-row').forEach(function(row){
var group       = row.getAttribute('data-group');
var hiddenField  = document.getElementById(row.getAttribute('data-hidden-field'));
var labels       = (row.getAttribute('data-labels') || '').split(',');
var values        = (row.getAttribute('data-values') || '').split(',');
scaleVisuals.forEach(function(visual, i){
var label = labels[i];
var value = values[i];
if (label === undefined || value === undefined) return;
var item = document.createElement('div');
item.className = 'nps-modaza-emoji-item';
var circleLabel = document.createElement('label');
circleLabel.className = 'nps-modaza-emoji-circle';
circleLabel.style.background = visual.color;
circleLabel.innerHTML = buildFaceSVG(visual.mouth);
var circleInput = document.createElement('input');
circleInput.type = 'radio';
circleInput.name = 'nps_modaza_opt_' + group;
circleInput.value = value;
circleInput.style.display = 'none';
circleLabel.prepend(circleInput);
var textLabel = document.createElement('label');
textLabel.className = 'nps-modaza-emoji-label';
var textInput = document.createElement('input');
textInput.type = 'radio';
textInput.name = 'nps_modaza_opt_' + group + '_radio';
textInput.value = value;
function selecionar(){
circleInput.checked = true;
textInput.checked   = true;
if (hiddenField) hiddenField.value = value;
}
textInput.addEventListener('change', selecionar);
circleInput.addEventListener('change', selecionar);
var span = document.createElement('span');
span.textContent = label;
textLabel.appendChild(textInput);
textLabel.appendChild(span);
item.appendChild(circleLabel);
item.appendChild(textLabel);
row.appendChild(item);
});
});
}
// ─── Sincroniza os checkboxes de "características valorizadas" em um
//     único campo oculto, com os valores marcados separados por vírgula ──
function sincronizarCheckboxLists(){
document.querySelectorAll('.nps-modaza-checkbox-list').forEach(function(list){
var hiddenField = document.getElementById(list.getAttribute('data-hidden-field'));
if (!hiddenField) return;
var checkboxes = list.querySelectorAll('.nps-modaza-checkbox-input');
function atualizar(){
var selecionados = [];
checkboxes.forEach(function(cb){ if (cb.checked) selecionados.push(cb.value); });
hiddenField.value = selecionados.join(',');
}
checkboxes.forEach(function(cb){
cb.addEventListener('change', atualizar);
});
});
}
// ─── Sincroniza os dois radios da pergunta "Recomendaria" (ícone + texto) ──
// Corrige o bug em que clicar apenas no radio de texto ("Sim"/"Não")
// não marcava o campo real inp_17595, deixando-o de fora do envio.
function sincronizarExpectativa(){
var hiddenRadios  = document.querySelectorAll('.nps-modaza-exp-hidden-radio');
var visibleRadios = document.querySelectorAll('.nps-modaza-exp-visible-radio');
function marcarPar(valor){
hiddenRadios.forEach(function(r){ r.checked = (r.dataset.pair === valor); });
visibleRadios.forEach(function(r){ r.checked = (r.dataset.pair === valor); });
}
hiddenRadios.forEach(function(r){
r.addEventListener('change', function(){ marcarPar(r.dataset.pair); });
});
visibleRadios.forEach(function(r){
r.addEventListener('change', function(){ marcarPar(r.dataset.pair); });
});
}
// ─── Submit do formulário (perguntas visíveis + dados do tageamento) ──
function handleFormSubmit(event){
event.preventDefault();
var form = document.getElementById('mainForm');
var btn  = document.getElementById('npsModazaSubmitBtn');
btn.disabled = true;
btn.textContent = 'Enviando...';
btn.classList.add('sending');
setTimeout(function(){
btn.textContent = 'Enviado!';
btn.classList.remove('sending');
btn.classList.add('sent');
setTimeout(function(){
var formData = new FormData(form);
var fields = {};
formData.forEach(function(value, key){ fields[key] = value; });
enviarViaIframe(fields).then(function(){
// Mantém a notificação da nota e o formulário visíveis — apenas
// acrescenta a confirmação acima do botão, sem esconder nada.
document.getElementById('npsModazaThankYou').classList.remove('nps-modaza-hidden');
btn.textContent = 'Resposta enviada';
});
}, 1200);
}, 900);
return false;
}
document.getElementById('mainForm').addEventListener('submit', handleFormSubmit);
// ─── Inicialização ──────────────────────────────────────────────────────
function initializePage(){
montarEmojiRows();
sincronizarExpectativa();
sincronizarCheckboxLists();
if (!verificarAcessoNPS()){
document.getElementById('npsModazaLoading').classList.add('nps-modaza-hidden');
document.getElementById('npsModazaAccessDenied').classList.remove('nps-modaza-hidden');
return;
}
var dadosUrl = capturarDadosURL();
preencherCamposURL(dadosUrl);
exibirNotaRecebida(dadosUrl.nps);
document.getElementById('npsModazaLoading').classList.add('nps-modaza-hidden');
document.getElementById('npsModazaPage').classList.remove('nps-modaza-hidden');
if (dadosUrl.email || dadosUrl.nome || dadosUrl.nps !== null){
enviarDadosIniciais(dadosUrl).then(function(){
autoSubmissionCompleted = true;
document.getElementById('npsModazaAutoSubmitted').classList.remove('nps-modaza-hidden');
});
}
}
if (document.readyState === 'loading'){
document.addEventListener('DOMContentLoaded', initializePage);
} else {
initializePage();
}
})();
