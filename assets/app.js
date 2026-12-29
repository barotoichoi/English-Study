document.querySelectorAll('.auth-tab').forEach(tab=>tab.addEventListener('click',()=>{document.querySelectorAll('.auth-tab').forEach(t=>t.classList.remove('active'));tab.classList.add('active');document.querySelectorAll('.auth-form').forEach(f=>f.classList.add('hidden'));document.getElementById(tab.dataset.form).classList.remove('hidden')}));
document.querySelectorAll('[data-say]').forEach(button=>button.addEventListener('click',()=>{if(!('speechSynthesis'in window))return;window.speechSynthesis.cancel();const utterance=new SpeechSynthesisUtterance(button.dataset.say);utterance.lang=button.dataset.voice;utterance.rate=.88;window.speechSynthesis.speak(utterance)}));
const menu=document.querySelector('#menu-toggle'),sidebar=document.querySelector('.sidebar');if(menu&&sidebar){menu.addEventListener('click',()=>sidebar.classList.toggle('open'));document.addEventListener('click',e=>{if(!sidebar.contains(e.target)&&!menu.contains(e.target))sidebar.classList.remove('open')})}

const flashcardDeck=document.querySelector('[data-flashcard-deck]');
if(flashcardDeck){
 const dataNode=document.querySelector('#flashcards-data');
 const startScreen=document.querySelector('#flashcard-start-screen');
 const session=document.querySelector('#flashcard-session');
 const startButton=document.querySelector('#flashcard-start');
 const flashcardCard=document.querySelector('#flashcard-card');
 const termNode=document.querySelector('#flashcard-term');
 const pronunciationNode=document.querySelector('#flashcard-pronunciation');
 const meaningNode=document.querySelector('#flashcard-meaning');
 const exampleNode=document.querySelector('#flashcard-example');
 const languageNode=document.querySelector('#flashcard-language');
 const progressNode=document.querySelector('#flashcard-progress');
 const flipButton=document.querySelector('#flashcard-flip');
 let cards=[];
 try{cards=JSON.parse(dataNode?.textContent||'[]')}catch{}
 let current=0;
 let flipped=false;
 const render=()=>{
  if(!cards.length)return;
  const item=cards[current];
  termNode.textContent=item.term;
  pronunciationNode.textContent=item.pronunciation;
  pronunciationNode.hidden=!item.pronunciation;
  meaningNode.textContent=item.meaning;
  exampleNode.textContent=item.example;
  languageNode.textContent=item.language;
  progressNode.textContent=`${current+1} / ${cards.length}`;
  flashcardCard.classList.toggle('is-flipped',flipped);
  flashcardCard.setAttribute('aria-pressed',String(flipped));
  flipButton.textContent=flipped?'Xem từ':'Lật thẻ';
 };
 const flip=()=>{flipped=!flipped;render()};
 startButton.addEventListener('click',()=>{startScreen.hidden=true;session.hidden=false;render()});
 flashcardCard.addEventListener('click',flip);
 flipButton.addEventListener('click',flip);
 document.querySelector('#flashcard-prev')?.addEventListener('click',()=>{current=(current-1+cards.length)%cards.length;flipped=false;render()});
 document.querySelector('#flashcard-next')?.addEventListener('click',()=>{current=(current+1)%cards.length;flipped=false;render()});
 document.querySelector('#flashcard-shuffle')?.addEventListener('click',()=>{for(let i=cards.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[cards[i],cards[j]]=[cards[j],cards[i]]}current=0;flipped=false;render()});
}
const wordGrid=document.querySelector('.word-grid[data-view-token]');
if(wordGrid&&'IntersectionObserver'in window){
 const viewToken=wordGrid.dataset.viewToken;
 const observer=new IntersectionObserver(entries=>{
  entries.forEach(entry=>{
   if(!entry.isIntersecting)return;
   const card=entry.target;
   observer.unobserve(card);
   const payload=new URLSearchParams({action:'track_word_view',word_id:card.dataset.wordId||'',language:card.dataset.language||'',view_token:viewToken});
   fetch('index.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:payload,keepalive:true}).catch(()=>{});
  });
 },{threshold:.35});
 wordGrid.querySelectorAll('[data-word-id]').forEach(card=>observer.observe(card));
}
const wordDetailDialog=document.querySelector('#word-detail-dialog');
if(wordDetailDialog){
 const detailNodes={title:document.querySelector('#word-detail-title'),topic:document.querySelector('#word-detail-topic'),pronunciation:document.querySelector('#word-detail-pronunciation'),meaning:document.querySelector('#word-detail-meaning'),usage:document.querySelector('#word-detail-usage'),wordForms:document.querySelector('#word-detail-word-forms'),commonPhrases:document.querySelector('#word-detail-common-phrases'),synonyms:document.querySelector('#word-detail-synonyms'),antonyms:document.querySelector('#word-detail-antonyms'),example:document.querySelector('#word-detail-example'),exampleTranslation:document.querySelector('#word-detail-example-translation')};
 const setDetail=(node,value,fallback)=>{if(!node)return;node.textContent=value||fallback||'';node.classList.toggle('is-empty',!value)};
 document.querySelectorAll('.word-detail-button').forEach(button=>button.addEventListener('click',()=>{
  const data=button.dataset;
  setDetail(detailNodes.title,data.detailWord,'');
  setDetail(detailNodes.topic,data.detailTopic,'');
  setDetail(detailNodes.pronunciation,data.detailPronunciation,'');
  detailNodes.pronunciation.hidden=!data.detailPronunciation;
  setDetail(detailNodes.meaning,data.detailMeaning,'');
  setDetail(detailNodes.usage,data.detailUsage,'Chưa bổ sung cách dùng cho từ này.');
  setDetail(detailNodes.wordForms,data.detailWordForms,'Chưa bổ sung từ loại hoặc dạng liên quan.');
  setDetail(detailNodes.commonPhrases,data.detailCommonPhrases,'Chưa bổ sung cụm từ thường dùng.');
  setDetail(detailNodes.synonyms,data.detailSynonyms,'Chưa bổ sung từ đồng nghĩa.');
  setDetail(detailNodes.antonyms,data.detailAntonyms,'Chưa bổ sung từ trái nghĩa.');
  setDetail(detailNodes.example,data.detailExample,'');
  setDetail(detailNodes.exampleTranslation,data.detailExampleTranslation,'');
  detailNodes.exampleTranslation.hidden=!data.detailExampleTranslation;
  wordDetailDialog.showModal();
 }));
 document.querySelector('[data-word-detail-close]')?.addEventListener('click',()=>wordDetailDialog.close());
 wordDetailDialog.addEventListener('click',event=>{if(event.target===wordDetailDialog)wordDetailDialog.close()});
}