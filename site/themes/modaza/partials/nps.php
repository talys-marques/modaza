<?php
/**
 * Pesquisa de satisfação (NPS), aberta pelo link dos e-mails da Emarsys (#nps ou ?nps com nome,
 * e-mail, CPF e nota). Marcação do site antigo como está; estilo em assets/nps.css e funcionamento
 * em assets/nps.js. Envia para o formulário 1499 da Emarsys.
 */
?>
<div id="npsModazaWidget">
<!-- Carregando (checagem instantânea do tageamento) -->
<div id="npsModazaLoading" class="nps-modaza-state nps-modaza-loading">
<h3>⏳ Carregando sua avaliação...</h3>
<p>Estamos processando os seus dados.</p>
</div>
<!-- Acesso negado: exibido quando a página é aberta sem o tageamento #nps -->
<div id="npsModazaAccessDenied" class="nps-modaza-state nps-modaza-access-denied nps-modaza-hidden">
<div class="nps-modaza-access-denied-box">
<p class="nps-modaza-access-denied-title">
<svg viewBox="0 0 24 24" fill="none"><path d="M5 5l14 14M19 5L5 19" stroke="#9E1B2E" stroke-width="3" stroke-linecap="round"/></svg>
<span>Acesso Negado</span>
</p>
<p>Esta página só pode ser acessada através de um link personalizado encaminhado por e-mail.</p>
</div>
</div>
<!-- Página completa: só é exibida quando o acesso via tageamento é validado -->
<div id="npsModazaPage" class="nps-modaza-hidden">
<div class="nps-modaza-hero-wrap">
<div class="nps-modaza-hero">
<div class="nps-modaza-hero-inner">
<img decoding="async" class="nps-modaza-hero-banner" src="https://link.taqi.com.br/custloads/1091684449/md_311199.png" alt="Modaza" style="display:block !important; width:100% !important; max-width:420px !important; height:auto !important; margin:0 auto !important;">
</div>
</div>
</div>
<div class="nps-modaza-content-wrap">
<!-- Confirmação: nome/sobrenome/e-mail/cpf/nota já foram enviados via tageamento -->
<div id="npsModazaAutoSubmitted" class="nps-modaza-auto-submitted nps-modaza-hidden">
<p>
✅ Obrigado pela sua avaliação! Recebemos a nota
<span id="npsModazaScoreBadge" class="nps-modaza-score-badge">–</span>
que você deu para a Modaza.
</p>
<p class="nps-modaza-auto-submitted-sub">Se puder, responda também as perguntas abaixo — isso nos ajuda a melhorar ainda mais a sua experiência.</p>
</div>
<form name="ProfileForm" action="https://link.taqi.com.br/u/register.php" method="get" id="mainForm" class="nps-modaza-survey">
<!-- Campos ocultos Emarsys (sistema) -->
<input type="hidden" name="CID" value="1091684449">
<input type="hidden" name="SID" value="">
<input type="hidden" name="UID" value="">
<input type="hidden" name="f" value="1499">
<input type="hidden" name="p" value="2">
<input type="hidden" name="a" value="r">
<input type="hidden" name="el" value="" id="emailField">
<input type="hidden" name="llid" value="">
<input type="hidden" name="c" value="">
<input type="hidden" name="counted" value="">
<input type="hidden" name="RID" value="">
<input type="hidden" name="mailnow" value="">
<!-- Campos ocultos preenchidos via tageamento do link enviado por e-mail -->
<input type="hidden" name="inp_1" value="" id="inp_1">          <!-- nome -->
<input type="hidden" name="inp_2" value="" id="inp_2">          <!-- sobrenome -->
<input type="hidden" name="inp_3" value="" id="inp_3">          <!-- e-mail -->
<input type="hidden" name="inp_12939" value="" id="inp_12939">  <!-- cpf -->
<input type="hidden" name="inp_17594" value="" id="inp_17594">  <!-- pergunta 1: nota 0-10 (NPS) -->
<!-- Campos ocultos sincronizados a partir das perguntas visíveis de escala -->
<input type="hidden" name="inp_17596" value="" id="inp_17596">  <!-- pergunta 3: facilidade de instalação -->
<input type="hidden" name="inp_17611" value="" id="inp_17611">  <!-- pergunta 4: características mais valorizadas -->
<input type="hidden" name="inp_17598" value="" id="inp_17598">  <!-- pergunta 5: avaliação da entrega -->
<!-- Pergunta 2: Recomendaria -->
<div class="nps-modaza-question-block">
<p class="nps-modaza-question-title">Você recomendaria a Modaza para um amigo, familiar ou colega de profissão?</p>
<div class="nps-modaza-thumb-row">
<div class="nps-modaza-thumb-item">
<label class="nps-modaza-thumb-circle" style="background:#2E8B3D;">
<input type="radio" name="inp_17595" value="Sim" class="nps-modaza-exp-hidden-radio" data-pair="sim" style="display:none;">
<svg viewBox="0 0 24 24" fill="none"><path d="M7 22V11M2 13v7a2 2 0 0 0 2 2h12.6a2 2 0 0 0 2-1.7l1.3-8A2 2 0 0 0 18 10h-5V5a2 2 0 0 0-2-2L9 11" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</label>
<label class="nps-modaza-thumb-label"><input type="radio" name="recomenda_radio" value="Sim" class="nps-modaza-exp-visible-radio" data-pair="sim"><span>Sim</span></label>
</div>
<div class="nps-modaza-thumb-item">
<label class="nps-modaza-thumb-circle" style="background:#D64545;">
<input type="radio" name="inp_17595" value="Não" class="nps-modaza-exp-hidden-radio" data-pair="nao" style="display:none;">
<svg viewBox="0 0 24 24" fill="none"><path d="M17 2v11M22 11V4a2 2 0 0 0-2-2H7.4a2 2 0 0 0-2 1.7l-1.3 8A2 2 0 0 0 6 14h5v5a2 2 0 0 0 2 2l2-8" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</label>
<label class="nps-modaza-thumb-label"><input type="radio" name="recomenda_radio" value="Não" class="nps-modaza-exp-visible-radio" data-pair="nao"><span>Não</span></label>
</div>
</div>
</div>
<!-- Pergunta 3: Facilidade de instalação -->
<div class="nps-modaza-question-block">
<p class="nps-modaza-question-title">Como você avalia a facilidade de instalação dos produtos Modaza?</p>
<div class="nps-modaza-emoji-row"
data-group="facilidade-instalacao"
data-hidden-field="inp_17596"
data-labels="Muito fácil,Fácil,Moderado,Difícil,Muito difícil"
data-values="muito_facil,facil,moderado,dificil,muito_dificil"></div>
</div>
<!-- Pergunta 4: Características mais valorizadas -->
<div class="nps-modaza-question-block">
<p class="nps-modaza-question-title">Quais características você mais valoriza nos produtos Modaza?</p>
<div class="nps-modaza-checkbox-list" data-hidden-field="inp_17611">
<label class="nps-modaza-checkbox-option"><input type="checkbox" class="nps-modaza-checkbox-input" value="qualidade_materiais"><span>Qualidade dos materiais</span></label>
<label class="nps-modaza-checkbox-option"><input type="checkbox" class="nps-modaza-checkbox-input" value="design_estetica"><span>Design e estética</span></label>
<label class="nps-modaza-checkbox-option"><input type="checkbox" class="nps-modaza-checkbox-input" value="variedade_opcoes"><span>Variedade de opções</span></label>
<label class="nps-modaza-checkbox-option"><input type="checkbox" class="nps-modaza-checkbox-input" value="custo_beneficio"><span>Custo-benefício</span></label>
<label class="nps-modaza-checkbox-option"><input type="checkbox" class="nps-modaza-checkbox-input" value="durabilidade"><span>Durabilidade</span></label>
</div>
</div>
<!-- Pergunta 5: Avaliação da entrega -->
<div class="nps-modaza-question-block">
<p class="nps-modaza-question-title">Como você avalia a entrega do produto (prazo de entrega e estado físico do produto no momento da entrega)?</p>
<div class="nps-modaza-emoji-row"
data-group="avaliacao-entrega"
data-hidden-field="inp_17598"
data-labels="Muito bom,Bom,Razoável,Ruim,Muito ruim"
data-values="muito_bom,bom,razoavel,ruim,muito_ruim"></div>
</div>
<!-- Pergunta 6: Opinião / comentário -->
<div class="nps-modaza-question-block">
<p class="nps-modaza-question-title">Pensando em sua experiência com o produto, quais foram os aspectos que você mais gostou e/ou menos gostou? Você teria algum elogio, crítica ou sugestão?</p>
<p class="nps-modaza-question-hint">Resposta opcional.</p>
<textarea class="nps-modaza-textarea" name="inp_17599" id="inp_17599" placeholder=""></textarea>
</div>
<!-- Agradecimento final: exibido acima do botão após o envio, sem esconder o formulário -->
<div id="npsModazaThankYou" class="nps-modaza-final-thankyou nps-modaza-hidden">
<p>✅ <b>Obrigado pela sua avaliação!</b> Suas respostas foram registradas com sucesso.</p>
</div>
<div class="nps-modaza-submit-row">
<button type="submit" id="npsModazaSubmitBtn" class="nps-modaza-submit-btn">Enviar</button>
</div>
</form>
</div>
</div>
