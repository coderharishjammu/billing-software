$(function(){
  if($.fn.DataTable){
    $('.data-table').DataTable({pageLength:10,responsive:true,order:[]});
  }
  const savedTheme=localStorage.getItem('niva-theme');
  if(savedTheme==='dark') document.body.classList.add('dark');
  $('#themeToggle').on('click',function(){document.body.classList.toggle('dark');localStorage.setItem('niva-theme',document.body.classList.contains('dark')?'dark':'light')});
  $('#sidebarToggle').on('click',function(){$('.sidebar').toggleClass('open')});
  setTimeout(()=>$('.toast-notice').fadeOut(),4000);

  const chartEl=document.getElementById('revenueChart');
  if(chartEl){
    const labels=JSON.parse(chartEl.dataset.labels||'[]');
    const values=JSON.parse(chartEl.dataset.values||'[]');
    if(window.Chart){
      new Chart(chartEl,{type:'line',data:{labels:labels,datasets:[{label:'Revenue',data:values,borderColor:'#2457d6',backgroundColor:'rgba(36,87,214,.14)',fill:true,tension:.38,pointRadius:4,pointHoverRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{label:function(ctx){return formatINR(ctx.parsed.y)}}}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return 'Rs. '+Number(v).toLocaleString('en-IN')}}}}}});
    }else{
      drawFallbackChart(chartEl,labels,values);
    }
  }

  function formatINR(v){return 'Rs. '+new Intl.NumberFormat('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}).format(v||0)}
  function drawFallbackChart(canvas,labels,values){
    const ctx=canvas.getContext('2d'),dpr=window.devicePixelRatio||1;
    const box=canvas.parentElement.getBoundingClientRect();
    canvas.width=box.width*dpr;canvas.height=320*dpr;ctx.scale(dpr,dpr);
    const w=box.width,h=320,p=38,max=Math.max(...values,1);
    ctx.clearRect(0,0,w,h);ctx.strokeStyle='#d8dee8';ctx.lineWidth=1;
    for(let i=0;i<5;i++){let y=p+(h-p*2)*i/4;ctx.beginPath();ctx.moveTo(p,y);ctx.lineTo(w-p,y);ctx.stroke()}
    ctx.strokeStyle='#2457d6';ctx.fillStyle='rgba(36,87,214,.12)';ctx.lineWidth=3;ctx.beginPath();
    values.forEach((v,i)=>{let x=p+(w-p*2)*(i/(values.length-1||1));let y=h-p-((v/max)*(h-p*2));i?ctx.lineTo(x,y):ctx.moveTo(x,y)});ctx.stroke();
    ctx.lineTo(w-p,h-p);ctx.lineTo(p,h-p);ctx.closePath();ctx.fill();
    ctx.fillStyle='#667085';ctx.font='12px Segoe UI, Arial';
    labels.forEach((label,i)=>{let x=p+(w-p*2)*(i/(labels.length-1||1));ctx.fillText(label,x-12,h-12)});
  }
  function addRow(){
    const row=$($('#itemTemplate').html());
    $('#invoiceItems tbody').append(row);
    recalc();
  }
  function recalc(){
    let subtotal=0,cgst=0,sgst=0,igst=0;
    const taxMode=$('#taxMode').val()||'exclusive';
    const customerState=$('#customerSelect option:selected').data('state')||window.companyState;
    const sameState=String(customerState).toLowerCase()===String(window.companyState||'').toLowerCase();
    $('#invoiceItems tbody tr').each(function(){
      const qty=parseFloat($(this).find('.qty').val())||0;
      const rate=parseFloat($(this).find('.rate').val())||0;
      let gst=parseFloat($(this).find('.gst').val())||0;
      if(taxMode==='none') gst=0;
      const gross=qty*rate;
      let taxable,tax,total;
      if(taxMode==='inclusive' && gst>0){
        taxable=gross/(1+(gst/100));
        tax=gross-taxable;
        total=gross;
      }else if(taxMode==='none'){
        taxable=gross;
        tax=0;
        total=gross;
      }else{
        taxable=gross;
        tax=taxable*gst/100;
        total=taxable+tax;
      }
      subtotal+=taxable;
      if(sameState){cgst+=tax/2;sgst+=tax/2}else{igst+=tax}
      $(this).find('.line-total').text(formatINR(total));
    });
    const beforeRound=subtotal+cgst+sgst+igst;
    const grand=Math.round(beforeRound);
    $('#subtotal').text(formatINR(subtotal));$('#cgst').text(formatINR(cgst));$('#sgst').text(formatINR(sgst));$('#igst').text(formatINR(igst));$('#roundOff').text(formatINR(grand-beforeRound));$('#grandTotal').text(formatINR(grand));
  }
  $('#addItem').on('click',addRow);
  $(document).on('change','.product-select',function(){
    const opt=$(this).find(':selected'),row=$(this).closest('tr');
    row.find('.hsn').val(opt.data('hsn')||'');
    row.find('.rate').val(opt.data('rate')||0);
    row.find('.gst').val(opt.data('gst')||0);
    recalc();
  });
  $(document).on('input change','.qty,.rate,.gst,#customerSelect,#taxMode',function(){
    const noGst=$('#taxMode').val()==='none';
    $('.gst').prop('readonly',noGst).toggleClass('is-muted',noGst);
    recalc();
  });
  $(document).on('click','.remove-row',function(){$(this).closest('tr').remove();recalc()});
  if($('#invoiceItems').length){addRow()}

  if(window.nivaPurchaseInline) return;

  function recalcPurchase(){
    let subtotal=0,gstTotal=0,grand=0;
    $('#purchaseItems tbody tr').each(function(){
      const qty=parseFloat($(this).find('.purchase-qty').val())||0;
      const rate=parseFloat($(this).find('.purchase-rate').val())||0;
      const gst=parseFloat($(this).find('.purchase-gst').val())||0;
      const taxable=qty*rate,tax=taxable*gst/100,total=taxable+tax;
      subtotal+=taxable;gstTotal+=tax;grand+=total;
      $(this).find('.purchase-line-total').text(formatINR(total));
    });
    $('#purchaseSubtotal').text(formatINR(subtotal));
    $('#purchaseGst').text(formatINR(gstTotal));
    $('#purchaseGrand').text(formatINR(grand));
  }
  function addPurchaseRow(){
    const tpl=$('#purchaseItemTemplate');
    if(!tpl.length) return;
    $('#purchaseItems tbody').append($(tpl.html()));
    recalcPurchase();
  }
  $('#addPurchaseItem').off('click.nivaPurchase').on('click.nivaPurchase',addPurchaseRow);
  $(document).on('change','.purchase-product',function(){
    const opt=$(this).find(':selected'),row=$(this).closest('tr');
    row.find('.purchase-rate').val(opt.data('rate')||0);
    row.find('.purchase-gst').val(opt.data('gst')||0);
    recalcPurchase();
  });
  $(document).on('input change','.purchase-qty,.purchase-rate,.purchase-gst',recalcPurchase);
  $(document).on('click','.purchase-remove',function(){$(this).closest('tr').remove();recalcPurchase()});
  if($('#purchaseItems').length && !$('#purchaseItems tbody tr').length){addPurchaseRow()}
});
