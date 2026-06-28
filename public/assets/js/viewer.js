/* ================================================================
   STATE
   ================================================================ */
var activeFilter  = 'all';
var searchQuery   = '';
var allLocations  = [];
var dpChart       = null;
var activeSwitchId = null;
var autoRefreshTimer = null;
var listSortable  = null;

/* ================================================================
   NORMALIZE
   ================================================================ */
function normalizeLocations(raw) {
  return raw.map(function(loc) {
    return {
      id      : loc.id,
      building: loc.building,
      floor   : loc.floor || null,
      room    : loc.room,
      switches: (loc.switches || []).map(function(sw) {
        var ll = sw.latest_log || sw.latestLog || null;
        var st = (sw.display_status || sw.status || 'unknown').toLowerCase();
        if (st === 'abnormal') st = 'anomaly';
        return {
          id       : sw.id,
          code     : sw.code || '—',
          name     : sw.name,
          ip       : sw.ip_address,
          status   : st,
          latency  : ll ? ll.latency : null,
          lastCheck: sw.last_check || (ll ? ll.checked_at : null),
          threshold: sw.threshold_latency || 150
        };
      })
    };
  });
}

/* ================================================================
   FETCH — auto-refresh
   ================================================================ */
function fetchLocations(cb) {
  fetch(window.NetWatchViewer.routes.locationsJson, {
    headers:{ 'Accept':'application/json', 'X-CSRF-TOKEN':window.NetWatchViewer.csrfToken }
  })
  .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
  .then(function(d){ cb(null, normalizeLocations(d.locations || d)); })
  .catch(function(e){ cb(e, null); });
}

/* ================================================================
   INIT
   ================================================================ */
document.addEventListener('DOMContentLoaded', function() {
  allLocations = normalizeLocations(INITIAL_DATA);
  loadSavedOrder();
  tick();
  setInterval(tick, 1000);
  renderLocations();
  initSortable();
  startAutoRefresh(30);
});

function startAutoRefresh(sec) {
  if (autoRefreshTimer) clearInterval(autoRefreshTimer);
  if (sec <= 0) return;
  autoRefreshTimer = setInterval(function() {
    fetchLocations(function(err, data) {
      if (err) return;
      var savedOrder = allLocations.map(function(l){ return l.id; });
      allLocations = data;
      allLocations.sort(function(a, b) {
        var ai = savedOrder.indexOf(a.id), bi = savedOrder.indexOf(b.id);
        if (ai===-1) return 1; if (bi===-1) return -1; return ai - bi;
      });
      renderLocations();
    });
  }, sec * 1000);
}

/* ================================================================
   CLOCK
   ================================================================ */
var DAYS = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
var MONTHS = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];

function tick() {
  var n = new Date();
  var ts = padZ(n.getHours())+':'+padZ(n.getMinutes())+':'+padZ(n.getSeconds());
  document.getElementById('viewer-clock').textContent = ts;
  document.getElementById('footer-time').textContent  = ts;
  document.getElementById('viewer-date').textContent  = DAYS[n.getDay()]+', '+n.getDate()+' '+MONTHS[n.getMonth()]+' '+n.getFullYear();
}

function padZ(v){ return String(v).padStart(2,'0'); }

/* ================================================================
   ORDER PERSISTENCE
   ================================================================ */
function loadSavedOrder() {
  try {
    var saved = localStorage.getItem('netwatch_loc_order');
    if (!saved) return;
    var order = JSON.parse(saved);
    allLocations.sort(function(a,b){
      var ai=order.indexOf(a.id), bi=order.indexOf(b.id);
      if(ai===-1) return 1; if(bi===-1) return -1; return ai-bi;
    });
  } catch(e){}
}

function saveOrder() {
  try { localStorage.setItem('netwatch_loc_order', JSON.stringify(allLocations.map(function(l){return l.id;}))); } catch(e){}
}

function showToast(msg) {
  var t = document.getElementById('order-toast');
  t.querySelector('span').textContent = msg;
  t.classList.add('show');
  setTimeout(function(){ t.classList.remove('show'); }, 2400);
}

/* ================================================================
   SORTABLE
   ================================================================ */
function initSortable() {
  var list = document.getElementById('loc-list');
  if (!list || typeof Sortable === 'undefined') return;
  if (listSortable) { listSortable.destroy(); listSortable = null; }
  listSortable = Sortable.create(list, {
    handle    : '.drag-handle',
    animation : 180,
    ghostClass: 'sortable-ghost',
    chosenClass:'sortable-chosen',
    onEnd: function() {
      var cards = list.querySelectorAll('.loc-card[data-id]');
      var newOrder = [];
      cards.forEach(function(c){ newOrder.push(parseInt(c.getAttribute('data-id'))); });
      allLocations.sort(function(a,b){ return newOrder.indexOf(a.id)-newOrder.indexOf(b.id); });
      saveOrder();
      showToast('Urutan tersimpan ✓');
    }
  });
}

/* ================================================================
   COMPUTE STATS
   ================================================================ */
function computeStats() {
  var total=0, up=0, down=0, anomaly=0;
  allLocations.forEach(function(loc) {
    loc.switches.forEach(function(sw) {
      total++;
      var s = sw.status;
      if (s==='up') up++;
      else if (s==='down') down++;
      else if (s==='anomaly') anomaly++;
    });
  });
  return { total:total, up:up, down:down, anomaly:anomaly };
}

function updateHero(stats) {
  document.getElementById('stat-total').textContent   = stats.total;
  document.getElementById('stat-up').textContent      = stats.up;
  document.getElementById('stat-down').textContent    = stats.down;
  document.getElementById('stat-anomaly').textContent = stats.anomaly;
  document.getElementById('stat-loc-count').textContent = 'di '+allLocations.length+' lokasi';
  document.getElementById('stat-up-pct').textContent  = stats.total ? Math.round(stats.up/stats.total*100)+'% dari total' : '—';
  document.getElementById('stat-down-sub').textContent    = stats.down    ? stats.down+' switch tidak merespons' : 'Semua switch merespons';
  document.getElementById('stat-anomaly-sub').textContent = stats.anomaly ? stats.anomaly+' switch terdeteksi anomaly' : 'Tidak ada anomaly';

  var pct = stats.total ? Math.round(stats.up/stats.total*100) : 0;
  var circ = 175.93;
  var fill = document.getElementById('health-ring-fill');
  fill.style.strokeDashoffset = circ - (circ * pct / 100);
  fill.className = 'health-ring-fill' + (pct >= 80 ? '' : pct >= 50 ? ' warn' : ' crit');
  document.getElementById('health-ring-pct').textContent = pct+'%';
  document.getElementById('health-info-sub').textContent = stats.up+'/'+stats.total+' switch aktif';

  var tag = document.getElementById('health-status-tag');
  if (pct >= 80) { tag.className='health-status-tag good'; tag.innerHTML='<span>● Baik</span>'; }
  else if (pct >= 50) { tag.className='health-status-tag warn'; tag.innerHTML='<span>⚠ Degraded</span>'; }
  else { tag.className='health-status-tag crit'; tag.innerHTML='<span>✕ Kritis</span>'; }

  document.getElementById('hero-sub-text').textContent =
    stats.down > 0
      ? stats.down+' switch DOWN · '+stats.anomaly+' anomaly terdeteksi'
      : (stats.anomaly > 0 ? stats.anomaly+' switch anomaly, semua lainnya UP' : 'Semua '+stats.total+' switch beroperasi normal');

  /* Alert banner */
  var ab = document.getElementById('alert-banner');
  if (stats.down > 0 || stats.anomaly > 0) {
    var problems = [];
    allLocations.forEach(function(loc){
      loc.switches.forEach(function(sw){ if(sw.status==='down'||sw.status==='anomaly') problems.push(sw.name); });
    });
    document.getElementById('alert-text').innerHTML = '<strong>'+problems.length+' switch bermasalah</strong> — '+problems.join(', ');
    ab.style.display = 'flex';
  } else {
    ab.style.display = 'none';
  }
}

/* ================================================================
   RENDER LOCATION CARDS (kiri)
   ================================================================ */
function renderLocations() {
  var stats = computeStats();
  updateHero(stats);

  var list = document.getElementById('loc-list');
  var q    = searchQuery;
  var f    = activeFilter;
  var vis  = 0;
  var html = '';

  allLocations.forEach(function(loc) {
    var hasUp  = loc.switches.some(function(s){ return s.status==='up'; });
    var hasDn  = loc.switches.some(function(s){ return s.status==='down'; });
    var hasAno = loc.switches.some(function(s){ return s.status==='anomaly'; });
    if (f==='up'      && !hasUp)  return;
    if (f==='down'    && !hasDn)  return;
    if (f==='anomaly' && !hasAno) return;
    var searchStr = (loc.building+' '+(loc.floor||'')+' '+loc.room+' '+loc.switches.map(function(s){return s.name+' '+s.ip_address;}).join(' ')).toLowerCase();
    if (q && !searchStr.includes(q)) return;
    vis++;

    var stClass = hasDn ? 'has-down' : hasAno ? 'has-anomaly' : loc.switches.length > 0 ? 'all-up' : 'no-switch';

    /* Uptime avg */
    var upCnt=0, total=loc.switches.length;
    loc.switches.forEach(function(s){ if(s.status==='up') upCnt++; });
    var upPct = total > 0 ? Math.round(upCnt/total*100) : 0;
    var upFillCls = upPct >= 80 ? '' : upPct >= 50 ? ' warn' : ' crit';

    /* Mini badges */
    var badges = '';
    var cnts = { up:0, down:0, anomaly:0 };
    loc.switches.forEach(function(s){ if(cnts[s.status]!==undefined) cnts[s.status]++; });
    if (cnts.up > 0)      badges += '<span class="loc-mini-badge up">'+cnts.up+' UP</span>';
    if (cnts.down > 0)    badges += '<span class="loc-mini-badge down">'+cnts.down+' DOWN</span>';
    if (cnts.anomaly > 0) badges += '<span class="loc-mini-badge anomaly">'+cnts.anomaly+' ANOMALY</span>';

    /* Last check */
    var lastCheck = null;
    loc.switches.forEach(function(s){ if(s.lastCheck && (!lastCheck || new Date(s.lastCheck)>new Date(lastCheck))) lastCheck=s.lastCheck; });

    /* Switch pills */
    var pills = '';
    if (!loc.switches.length) {
      pills = '<span class="no-sw-msg">Tidak ada switch</span>';
    } else {
      loc.switches.forEach(function(sw) {
        var latBadge = sw.latency != null ? '<span class="sw-latency-badge">'+sw.latency+'ms</span>' : '';
        var activeClass = sw.id === activeSwitchId ? ' active-pill' : '';
        pills += '<div class="sw-pill '+sw.status+activeClass+'" onclick="openDetail('+sw.id+')" data-sw-id="'+sw.id+'">'
               + '<span class="sw-pill-dot"></span>'
               + sw.name
               + latBadge
               + '</div>';
      });
    }

    html += '<div class="loc-card '+stClass+'" data-id="'+loc.id+'">'
          + '<div class="loc-card-head">'
          +   '<div class="loc-badge-icon">'
          +     '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z" stroke-width="2"/><circle cx="12" cy="10" r="3" stroke-width="2"/></svg>'
          +   '</div>'
          +   '<div style="flex:1;min-width:0;">'
          +     '<div class="loc-building">'+loc.building+'</div>'
          +     '<div class="loc-detail">'+(loc.floor||'—')+' &nbsp;·&nbsp; '+loc.room+'</div>'
          +   '</div>'
          +   '<div class="loc-sw-count"><div class="loc-sw-count-n">'+total+'</div><div class="loc-sw-count-l">Switch</div></div>'
          +   '<div class="drag-handle" title="Seret untuk atur urutan" style="cursor:grab;color:var(--gray-300);display:flex;align-items:center;padding:0 4px;margin-left:6px;">'
          +     '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="5" r="1.5"/><circle cx="15" cy="5" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="19" r="1.5"/><circle cx="15" cy="19" r="1.5"/></svg>'
          +   '</div>'
          + '</div>'
          + '<div class="loc-uptime-row">'
          +   '<div class="loc-uptime-bar"><div class="loc-uptime-fill'+upFillCls+'" style="width:'+upPct+'%"></div></div>'
          +   '<span class="loc-uptime-pct">'+upPct+'%</span>'
          + '</div>'
          + '<div class="loc-sw-wrap">'+pills+'</div>'
          + '<div class="loc-card-foot">'
          +   '<span class="loc-card-foot-time">Last check: '+(lastCheck ? diffForHumans(new Date(lastCheck)) : '—')+'</span>'
          +   '<div class="loc-mini-badges">'+badges+'</div>'
          + '</div>'
          + '</div>';
  });

  list.innerHTML = html || '<div style="text-align:center;padding:48px 24px;color:var(--gray-400);font-size:13px;">Tidak ada lokasi yang sesuai filter</div>';
  document.getElementById('visible-count').textContent = vis+' lokasi';
}

/* ================================================================
   FILTER / SEARCH
   ================================================================ */
function setFilter(el) {
  document.querySelectorAll('.fchip').forEach(function(c){ c.classList.remove('active'); });
  el.classList.add('active');
  activeFilter = el.getAttribute('data-f');
  renderLocations();
}

function applyFilters() {
  searchQuery = (document.getElementById('viewer-search').value||'').toLowerCase().trim();
  renderLocations();
}

/* ================================================================
   HELPERS
   ================================================================ */
function diffForHumans(d) {
  var s = Math.floor((new Date() - d) / 1000);
  if (s < 10)  return 'baru saja';
  if (s < 60)  return s+' dtk lalu';
  if (s < 3600) return Math.floor(s/60)+' mnt lalu';
  if (s < 86400) return Math.floor(s/3600)+' jam lalu';
  return Math.floor(s/86400)+' hari lalu';
}

function fmtTime(str) {
  if (!str) return '—';
  var d = new Date(str);
  return padZ(d.getHours())+':'+padZ(d.getMinutes())+':'+padZ(d.getSeconds());
}

/* ================================================================
   DETAIL PANEL — open
   ================================================================ */
function openDetail(id) {
  activeSwitchId = id;

  var swStatus = 'default';
  allLocations.forEach(function(loc){
    loc.switches.forEach(function(sw){ if(sw.id===id) swStatus=sw.status; });
  });

  document.querySelectorAll('.sw-pill').forEach(function(p){
    p.classList.toggle('active-pill', parseInt(p.getAttribute('data-sw-id')) === id);
  });

  document.getElementById('dp-empty').style.display   = 'none';
  document.getElementById('dp-loading').style.display = 'flex';
  document.getElementById('dp-content').style.display = 'none';

  document.getElementById('dp-loading').innerHTML =
    '<svg class="c-'+swStatus+'" fill="none" stroke="currentColor" viewBox="0 0 24 24">'
    + '<polyline points="1 4 1 10 7 10" stroke-width="2"/>'
    + '<path d="M3.51 15a9 9 0 1 0 .49-3.96" stroke-width="2"/>'
    + '</svg>'
    + '<p>Memuat data switch...</p>';

  var url = window.NetWatchViewer.routes.switchDetail.replace(':id', id);
  fetch(url, {
    headers:{ 'Accept':'application/json', 'X-CSRF-TOKEN':window.NetWatchViewer.csrfToken }
  })
  .then(function(r){ if(!r.ok) throw new Error('HTTP '+r.status); return r.json(); })
  .then(function(data){
    if(data.error) throw new Error(data.message||'Gagal memuat data');
    renderDetail(data);
  })
  .catch(function(err){
    document.getElementById('dp-loading').innerHTML =
      '<div style="color:var(--red-600);font-size:13px;padding:32px;text-align:center;">&#9888; '+err.message+'</div>';
  });
}

function closeDetail() {
  activeSwitchId = null;
  document.querySelectorAll('.sw-pill').forEach(function(p){ p.classList.remove('active-pill'); });
  document.getElementById('dp-empty').style.display   = 'flex';
  document.getElementById('dp-loading').style.display = 'none';
  document.getElementById('dp-content').style.display = 'none';
  if (dpChart) { dpChart.destroy(); dpChart = null; }
}

/* ================================================================
   DETAIL PANEL — render
   ================================================================ */
function renderDetail(data) {
  var sw = data.switch, logs = data.logs||[], stats = data.stats||{}, incidents = data.incidents||[];
  var st = (sw.status||'unknown').toLowerCase(); if(st==='abnormal') st='anomaly';

  /* Header */
  document.getElementById('dp-icon').className = 'dp-status-icon '+st;
  document.getElementById('dp-name').textContent = sw.name||'—';
  document.getElementById('dp-ip').textContent   = sw.ip_address||'—';

  /* Badge */
  var bcl = st==='up'?'badge-up':st==='down'?'badge-down':st==='anomaly'?'badge-anomaly':'badge-unknown';
  var badgeEl = document.getElementById('dp-badge');
  badgeEl.className = 'badge '+bcl;
  badgeEl.innerHTML = '<span class="badge-dot"></span>'+st.toUpperCase();

  /* Lokasi */
  var loc = sw.location;
  document.getElementById('dp-loc').textContent = loc ? [loc.building,loc.floor||null,loc.room].filter(Boolean).join(' — ') : '—';

  /* Anomaly banner */
  var ab = document.getElementById('dp-anomaly-banner');
  if (data.anomaly_reason) { ab.style.display='flex'; document.getElementById('dp-anomaly-text').textContent=data.anomaly_reason; }
  else ab.style.display='none';

  /* Info */
  document.getElementById('dp-code').textContent = sw.code||'—';
  document.getElementById('dp-ip2').textContent  = sw.ip_address||'—';
  document.getElementById('dp-lc').textContent   = fmtTime(sw.last_check);
  var lastLog = logs.length ? logs[0] : null;
  document.getElementById('dp-ping').textContent = (lastLog&&lastLog.latency!=null) ? lastLog.latency+' ms' : 'Timeout';

  /* Uptime */
  var pct = sw.uptime_pct;
  if (pct==null && logs.length) { var uc=logs.filter(function(l){return l.status==='up';}).length; pct=Math.round(uc/logs.length*100); }
  document.getElementById('dp-uptime-bar').style.width = (pct!=null?pct:0)+'%';
  document.getElementById('dp-uptime-pct').textContent = pct!=null ? pct+'%' : '—';

  /* Latency stats */
  var avg=stats.avg_latency!=null?stats.avg_latency:null;
  var min=stats.min_latency!=null?stats.min_latency:null;
  var max=stats.max_latency!=null?stats.max_latency:null;
  var loss=stats.packet_loss!=null?stats.packet_loss:null;
  document.getElementById('dp-avg').textContent  = avg!=null?avg:'—';
  document.getElementById('dp-min').textContent  = min!=null?min:'—';
  document.getElementById('dp-max').textContent  = max!=null?max:'—';
  document.getElementById('dp-loss').textContent = loss!=null?loss+'%':'—';

  /* Threshold */
  var thr=data.threshold||sw.threshold_latency||null;
  var thrBox=document.getElementById('dp-thr-box');
  var thrTag=document.getElementById('dp-thr-avg');
  var toCnt=stats.timeout_count!=null?stats.timeout_count:0;
  var totPing=stats.total!=null?stats.total:logs.length;
  document.getElementById('dp-thr').textContent     = thr?thr+' ms':'Tidak dikonfigurasi';
  document.getElementById('dp-timeout').textContent = toCnt+'x timeout / '+totPing+' ping';
  if (thr&&avg!=null) {
    thrTag.textContent=avg+' ms';
    if(avg>thr){thrTag.className='dp-thr-tag bad';thrBox.className='dp-thr-box crit';}
    else if(avg>thr*.8){thrTag.className='dp-thr-tag warn';thrBox.className='dp-thr-box warn';}
    else{thrTag.className='dp-thr-tag ok';thrBox.className='dp-thr-box ok';}
  } else {
    thrTag.textContent=avg!=null?avg+' ms':'—';thrTag.className='dp-thr-tag ok';
    thrBox.className=st==='down'?'dp-thr-box crit':st==='anomaly'?'dp-thr-box warn':'dp-thr-box ok';
  }
  var rRow=document.getElementById('dp-reason-row');
  if(data.anomaly_reason){document.getElementById('dp-reason').textContent=data.anomaly_reason;rRow.style.display='';}
  else rRow.style.display='none';

  /* Chart */
  var chartLogs = logs.slice().reverse().slice(-40);
  var canvas    = document.getElementById('dp-chart');
  if(dpChart){dpChart.destroy();dpChart=null;}
  canvas.getContext('2d').clearRect(0,0,canvas.width,canvas.height);
  var hasLat = chartLogs.some(function(l){return l.latency!=null;});
  if (hasLat) {
    var labels  = chartLogs.map(function(l){return fmtTime(l.checked_at).substring(0,5);});
    var values  = chartLogs.map(function(l){return l.latency!=null?parseFloat(l.latency):null;});
    var ptClrs  = chartLogs.map(function(l){var s=(l.status||'').toLowerCase();return s==='up'?'#22c55e':s==='down'?'#ef4444':'#f59e0b';});
    var datasets= [{
      label:'Latency',data:values,borderColor:'#ef4444',backgroundColor:'rgba(239,68,68,.07)',
      borderWidth:2,pointRadius:4,pointBackgroundColor:ptClrs,pointBorderColor:'#fff',pointBorderWidth:2,
      fill:true,tension:.35,spanGaps:true
    }];
    if(thr) datasets.push({label:'Threshold ('+thr+' ms)',data:new Array(chartLogs.length).fill(thr),borderColor:'rgba(239,68,68,.35)',borderDash:[5,4],borderWidth:1.5,pointRadius:0,fill:false});
    dpChart = new Chart(canvas.getContext('2d'),{
      type:'line',data:{labels:labels,datasets:datasets},
      options:{
        responsive:true,maintainAspectRatio:false,
        plugins:{
          legend:{display:!!thr,labels:{font:{size:10},boxWidth:18,padding:10}},
          tooltip:{callbacks:{label:function(ctx){
            if(ctx.datasetIndex>0)return'Threshold: '+thr+' ms';
            var l=chartLogs[ctx.dataIndex];
            return(ctx.raw!=null?ctx.raw+' ms':'timeout')+'  ·  '+(l?l.status.toUpperCase():'');
          }}},
        },
        scales:{
          x:{grid:{display:false},ticks:{font:{size:10,family:'JetBrains Mono'},maxTicksLimit:8}},
          y:{grid:{color:'#f1f5f9'},beginAtZero:true,ticks:{font:{size:10},callback:function(v){return v+' ms';}}}
        }
      }
    });
  }

  /* 24h bar */
  var barEl=document.getElementById('dp-24h-bar');
  var segs=[];
  for(var h=0;h<24;h++){
    var hl=logs.filter(function(l){return new Date(l.checked_at).getHours()===h;});
    if(!hl.length) segs.push('unknown');
    else{
      var anyDn=hl.some(function(l){return l.status==='down';});
      var allOk=hl.every(function(l){return l.status==='up';});
      segs.push(allOk?'ok':anyDn?'fail':'warn');
    }
  }
  barEl.innerHTML=segs.map(function(s,h){return '<div class="dp-24h-seg '+s+'" title="'+padZ(h)+':00"></div>';}).join('');

  /* Incidents */
  var incBody=document.getElementById('dp-incidents');
  if(!incidents.length){
    incBody.innerHTML='<tr><td colspan="5" style="text-align:center;color:var(--green-600);padding:14px 0;font-size:11.5px;font-weight:600;">✓ Tidak ada incident hari ini</td></tr>';
  } else {
    incBody.innerHTML=incidents.map(function(inc,i){
      var dur=inc.duration;
      var dc=dur==null?'short':dur>=300?'long':dur>=60?'medium':'short';
      var ds=dur==null?'—':dur<60?dur+' dtk':dur<3600?Math.floor(dur/60)+' mnt':Math.floor(dur/3600)+' jam '+Math.floor((dur%3600)/60)+' mnt';
      return '<tr><td style="color:var(--gray-400);">'+(i+1)+'</td>'
        +'<td style="color:var(--red-600);font-weight:600;">'+fmtTime(inc.start)+'</td>'
        +'<td class="'+(inc.resolved?'dp-inc-resolved':'dp-inc-ongoing')+'">'+(inc.resolved?fmtTime(inc.end):'● Berlangsung')+'</td>'
        +'<td><span class="dp-inc-dur '+dc+'">'+ds+'</span></td>'
        +'<td style="font-size:10.5px;font-weight:700;'+(inc.resolved?'color:var(--green-600)':'color:var(--red-600)')+';">'+(inc.resolved?'RESOLVED':'ONGOING')+'</td></tr>';
    }).join('');
  }

  /* Show content */
  document.getElementById('dp-loading').style.display = 'none';
  document.getElementById('dp-content').style.display = 'block';
}

(function () {
    var twoCol   = document.getElementById('two-col');
    var splitter = document.getElementById('col-splitter');
    var locList  = document.getElementById('loc-list');
    var detPanel = document.getElementById('detail-panel');

    if (!twoCol || !splitter || !locList || !detPanel) return;

    var STORAGE_KEY  = 'nw_col_left_pct';
    var MIN_LEFT_PX  = 260;
    var MIN_RIGHT_PX = 280;
    var isDragging   = false;
    var startX       = 0;
    var startLeftPx  = 0;

    // Terapkan posisi tersimpan
    var saved = localStorage.getItem(STORAGE_KEY);
    if (saved) applyWidth(parseFloat(saved));

    /* ── Mouse drag ── */
    splitter.addEventListener('mousedown', function (e) {
        if (e.button !== 0) return;
        isDragging  = true;
        startX      = e.clientX;
        startLeftPx = locList.getBoundingClientRect().width;
        splitter.classList.add('dragging');
        document.body.classList.add('is-resizing');
        e.preventDefault();
    });

    document.addEventListener('mousemove', function (e) {
        if (!isDragging) return;
        var totalW    = twoCol.getBoundingClientRect().width - 18;
        var newLeft   = Math.max(MIN_LEFT_PX, Math.min(startLeftPx + (e.clientX - startX), totalW - MIN_RIGHT_PX));
        applyWidth((newLeft / totalW) * 100);
    });

    document.addEventListener('mouseup', function () {
        if (!isDragging) return;
        isDragging = false;
        splitter.classList.remove('dragging');
        document.body.classList.remove('is-resizing');
        localStorage.setItem(STORAGE_KEY, parseFloat(locList.style.width) || 42);
    });

    /* ── Touch drag ── */
    splitter.addEventListener('touchstart', function (e) {
        isDragging  = true;
        startX      = e.touches[0].clientX;
        startLeftPx = locList.getBoundingClientRect().width;
        splitter.classList.add('dragging');
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
        if (!isDragging) return;
        var totalW  = twoCol.getBoundingClientRect().width - 18;
        var newLeft = Math.max(MIN_LEFT_PX, Math.min(startLeftPx + (e.touches[0].clientX - startX), totalW - MIN_RIGHT_PX));
        applyWidth((newLeft / totalW) * 100);
    }, { passive: true });

    document.addEventListener('touchend', function () {
        if (!isDragging) return;
        isDragging = false;
        splitter.classList.remove('dragging');
        localStorage.setItem(STORAGE_KEY, parseFloat(locList.style.width) || 42);
    });

    /* ── Double-click: reset ke default 42/58 ── */
    splitter.addEventListener('dblclick', function () {
        applyWidth(42);
        localStorage.setItem(STORAGE_KEY, 42);
    });

    function applyWidth(pct) {
        locList.style.flex  = '0 0 ' + pct + '%';
        locList.style.width = pct + '%';
    }
})();

/* Keyboard ESC */
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeDetail(); });
