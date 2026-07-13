jQuery(function($){
  let utter=null,currentCard=null;
  function textFromCard($card){return $.trim($card.find('h3').first().text()+'. '+$card.find('.lb-content').text());}
  function esc(s){return $('<div>').text(s==null?'':String(s)).html();}
  function progress(byteId,event){
    if(!byteId)return;
    $.post(LearnByteAjax.ajaxurl,{action:'learnbyte_update_progress',nonce:LearnByteAjax.nonce,byte_id:byteId,event:event});
  }
  function setStatus($card,status,label){
    $card.removeClass(function(i,c){return (c.match(/(^|\s)status-\S+/g)||[]).join(' ');}).addClass('status-'+status);
    const $status=$card.find('.lb-status').first();
    $status.attr('class','lb-status lb-status-'+status).find('span:last').text(label);
  }
  $(document).on('click','.lb-listen',function(){
    if(!('speechSynthesis' in window)){alert('Audio reading is not supported in this browser.');return;}
    const $card=$(this).closest('.lb-byte'); currentCard=$card; speechSynthesis.cancel();
    utter=new SpeechSynthesisUtterance(textFromCard($card)); utter.rate=parseFloat($card.find('.lb-speed').val()||1);
    utter.onend=function(){$card.find('.lb-pause span').text('Pause');}; speechSynthesis.speak(utter);
    progress($card.data('byte'),'audio'); setStatus($card,'in_progress','In Progress');
  });
  $(document).on('click','.lb-pause',function(){
    if(!('speechSynthesis' in window))return; const $label=$(this).find('span');
    if(speechSynthesis.paused){speechSynthesis.resume();$label.text('Pause');}else{speechSynthesis.pause();$label.text('Resume');}
  });
  $(document).on('click','.lb-stop',function(){if('speechSynthesis' in window)speechSynthesis.cancel();$(this).closest('.lb-byte').find('.lb-pause span').text('Pause');});
  $(document).on('click','.lb-read-more',function(){
    const $card=$(this).closest('.lb-byte'),$content=$card.find('.lb-collapsible');
    $content.toggleClass('is-collapsed'); const open=!$content.hasClass('is-collapsed');
    $(this).html('<span class="dashicons dashicons-arrow-'+(open?'up':'down')+'-alt2"></span> '+(open?'Show Less':'Read More'));
    if(open){progress($card.data('byte'),'read');setStatus($card,'in_progress','In Progress');}
  });
  $(document).on('click','.lb-save',function(){
    const id=String($(this).data('byte')),key='learnbyte_saved_bytes',saved=JSON.parse(localStorage.getItem(key)||'[]'),i=saved.indexOf(id);
    if(i>=0)saved.splice(i,1);else saved.push(id);localStorage.setItem(key,JSON.stringify(saved));
    $(this).toggleClass('is-saved',i<0).html('<span class="dashicons dashicons-bookmark"></span> '+(i<0?'Saved':'Save for Later'));
  });
  $('.lb-save').each(function(){const saved=JSON.parse(localStorage.getItem('learnbyte_saved_bytes')||'[]');if(saved.indexOf(String($(this).data('byte')))>=0)$(this).addClass('is-saved').html('<span class="dashicons dashicons-bookmark"></span> Saved');});
  function openQuiz(bid){
    const box=$('#lb-quiz-'+bid),$card=box.closest('.lb-byte');box.html('<div class="lb-quiz-card">Loading Knowledge Check…</div>');
    progress(bid,'assessment');setStatus($card,'assessment_pending','Assessment Pending');
    $.post(LearnByteAjax.ajaxurl,{action:'learnbyte_get_quiz',nonce:LearnByteAjax.nonce,byte_id:bid},function(res){
      if(!res.success){const msg=(res.data&&res.data.message)?res.data.message:'Knowledge Check could not be loaded.';box.html('<div class="lb-quiz-card lb-quiz-error"><strong>Knowledge Check unavailable</strong><p>'+esc(msg)+'</p></div>');box[0].scrollIntoView({behavior:'smooth',block:'center'});return;}
      if(!res.data||!res.data.length){box.html('<div class="lb-quiz-card lb-quiz-error"><strong>Knowledge Check unavailable</strong><p>No question has been added yet.</p></div>');box[0].scrollIntoView({behavior:'smooth',block:'center'});return;}
      let html='<div class="lb-quiz-card"><h4>Knowledge Check</h4>';
      res.data.forEach(function(q){let opts=Array.isArray(q.options)?q.options:[];if(!opts.length){try{opts=JSON.parse(q.options||'[]')}catch(e){opts=[]}}const multi=q.type==='multiple';html+='<div class="lb-question"><p><b>'+esc(q.question)+'</b></p>';opts.forEach(function(o,i){html+='<label><input type="'+(multi?'checkbox':'radio')+'" name="q'+parseInt(q.id,10)+'" value="'+i+'"> '+esc(o)+'</label>';});html+='</div>';});
      html+='<button class="lb-btn lb-submit" type="button" data-byte="'+bid+'">Submit Knowledge Check</button></div>';box.html(html);box[0].scrollIntoView({behavior:'smooth',block:'center'});
    });
  }
  $(document).on('click','.lb-check',function(){openQuiz($(this).data('byte'));});
  $(document).on('click','.lb-continue',function(){openQuiz($(this).data('byte'));});
  $(document).on('click','.lb-view-result',function(){
    const bid=$(this).data('byte'),score=parseFloat($(this).data('score')||0),max=parseFloat($(this).data('max')||0),passed=parseInt($(this).data('passed'),10)===1,pct=max?Math.round(score/max*100):0;
    $('#lb-quiz-'+bid).html('<div class="lb-quiz-card lb-result-card"><h4>'+(passed?'Passed':'Retry Required')+'</h4><p><b>Score: '+score+'/'+max+' ('+pct+'%)</b></p>'+(passed?'':'<button class="lb-btn lb-check" data-byte="'+bid+'">Try Again</button>')+'</div>')[0].scrollIntoView({behavior:'smooth',block:'center'});
  });
  $(document).on('click','.lb-submit',function(){
    const bid=$(this).data('byte'),box=$('#lb-quiz-'+bid),$card=box.closest('.lb-byte'),answers={};
    box.find('input:checked').each(function(){const id=$(this).attr('name').replace('q','');if(!answers[id])answers[id]=[];answers[id].push(parseInt($(this).val(),10));});
    $.post(LearnByteAjax.ajaxurl,{action:'learnbyte_submit_quiz',nonce:LearnByteAjax.nonce,byte_id:bid,answers:JSON.stringify(answers)},function(res){
      if(!res.success){const msg=(res.data&&res.data.message)?res.data.message:LearnByteAjax.labels.loginRequired;box.html('<div class="lb-quiz-card"><p>'+esc(msg)+'</p><a class="lb-btn" href="'+LearnByteAjax.loginUrl+'">Log In</a></div>');return;}
      const label=res.data.passed?'Passed':'Retry Required';setStatus($card,res.data.status,label);
      $card.find('.lb-result-summary').remove();$card.find('.lb-status-row').append('<span class="lb-result-summary">Latest result: '+res.data.percent+'%</span>');
      if(!$card.find('.lb-view-result').length)$card.find('.lb-save').before('<button class="lb-view-result" data-byte="'+bid+'" data-score="'+res.data.score+'" data-max="'+res.data.max+'" data-passed="'+res.data.passed+'"><span class="dashicons dashicons-visibility"></span> View Result</button>');
      box.html('<div class="lb-quiz-card lb-result-card"><h4>'+label+'</h4><p><b>Score: '+res.data.score+'/'+res.data.max+' ('+res.data.percent+'%)</b></p>'+(res.data.passed?'':'<button class="lb-btn lb-check" data-byte="'+bid+'">Try Again</button>')+'</div>');
    });
  });
  $('.lb-menu-toggle').on('click',function(){$(this).closest('.lb-header').toggleClass('is-open');});
});
