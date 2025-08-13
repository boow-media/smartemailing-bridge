(function(){
  function genToken(len){
    var chars='abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    var out=''; for(var i=0;i<len;i++){ out+=chars[Math.floor(Math.random()*chars.length)]; }
    return out;
  }
  document.addEventListener('DOMContentLoaded', function(){
    var btn = document.getElementById('seb-generate-token');
    var el  = document.getElementById('se_bridge_secret');
    if(btn && el){
      btn.addEventListener('click', function(){
        el.value = genToken(32);
      });
    }
  });
})();
