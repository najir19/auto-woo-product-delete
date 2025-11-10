jQuery(function($){
  function data(){
    var o={}, $f=$('.awpd-form'), arr=$f.serializeArray();
    arr.forEach(function(it){
      var nm = it.name;
      var isArray = false;
      if(nm.endsWith('[]')){ nm = nm.slice(0,-2); isArray = true; }
      var m = nm.match(/^awpd_settings\[(.+?)\]$/); if(!m) return;
      var key = m[1];
      if(isArray){ (o[key]||(o[key]=[])).push(it.value); }
      else { o[key] = it.value; }
    });
    $f.find('input[type=checkbox][name^="awpd_settings"]').each(function(){
      var nm=this.name; if(nm.endsWith('[]')) nm=nm.slice(0,-2);
      var m=nm.match(/^awpd_settings\[(.+?)\]$/); if(!m) return;
      o[m[1]] = this.checked ? '1' : '';
    });
    return o;
  }
  function preview(){
    $('#awpd-status').text('…');
    $.post(AWPD.ajax,{action:'awpd_preview',nonce:AWPD.nonce,overrides:JSON.stringify(data())},function(res){
      if(res&&res.success){ $('#awpd-status').text(AWPD.i18n.preview.replace('%1$d', res.data.remaining||0)); }
      else { $('#awpd-status').text('Preview failed'); }
    });
  }
  var total=0;
  function runBatch(){
    $.post(AWPD.ajax,{action:'awpd_run_batch',nonce:AWPD.nonce,overrides:JSON.stringify(data())},function(res){
      if(!res||!res.success){ $('#awpd-status').text('Error'); return; }
      var d=res.data||{deleted:0,found:0};
      total+=(d.deleted||0);
      $('#awpd-status').text(AWPD.i18n.progress.replace('%1$d', total).replace('%2$d', d.deleted||0));
      if((d.deleted||0)>0 || (d.found||0)>0){ setTimeout(runBatch, 300); }
      else { $('#awpd-status').append(' — '+AWPD.i18n.done); $('#awpd-run').prop('disabled',false).text('Run Delete Now'); }
    });
  }
  $('#awpd-preview').on('click', function(e){ e.preventDefault(); preview(); });
  $('#awpd-export').on('click', function(e){ e.preventDefault(); window.location = AWPD.ajax+'?action=awpd_export_preview&nonce='+encodeURIComponent(AWPD.nonce)+'&overrides='+encodeURIComponent(JSON.stringify(data())); });
  $('#awpd-confirm').on('change', function(){ $('#awpd-run').prop('disabled', !this.checked); });
  $('#awpd-run').on('click', function(e){ e.preventDefault(); if($(this).prop('disabled')) return; total=0; $(this).prop('disabled',true).text(AWPD.i18n.running); runBatch(); });
});
