(()=>{
const G=window.GP, itens=G.itens;
let fila=Promise.resolve(), pendentes=0, falhou=false;
const clone=v=>v==null?v:JSON.parse(JSON.stringify(v));
const post=(acao,corpo)=>fetch('api.php?acao='+acao,{method:'POST',headers:{'X-CSRF':G.csrf,'Content-Type':'application/json'},body:JSON.stringify(corpo||{})});
function salvar(chave,valor){
  pendentes++;
  fila=fila.then(async()=>{
    if(falhou)return;
    try{
      const r=await post('salvar',{chave,valor,versao:itens[chave].n}), j=await r.json();
      if(!j.ok)throw new Error(j.msg);
      itens[chave].n=j.versao;
    }catch(e){falhou=true;alert('Não foi possível salvar: '+e.message+'\nA página será recarregada; refaça a última alteração.');pendentes=0;location.reload();}
  }).finally(()=>pendentes--);
}
window.GPStore={
  get(k,p=null){ if(k==='tema')return localStorage.getItem('gp:tema')||p; return itens[k]?clone(itens[k].v):p; },
  set(k,v){ if(k==='tema'){localStorage.setItem('gp:tema',v);return true;} (itens[k]??={n:0}).v=clone(v); salvar(k,clone(v)); return true; },
  del(){}
};
window.GPApi=(acao,corpo)=>{
  const x=new XMLHttpRequest(); x.open('POST','api.php?acao='+acao,false);
  x.setRequestHeader('X-CSRF',G.csrf); x.send(JSON.stringify(corpo||{}));
  try{return JSON.parse(x.responseText)}catch{return{ok:false,msg:'Erro no servidor.'}}
};
window.GPSair=async()=>{await fila;await post('sair');location.href='login.php';};
addEventListener('beforeunload',e=>{if(pendentes&&!falhou)e.preventDefault();});
})();
