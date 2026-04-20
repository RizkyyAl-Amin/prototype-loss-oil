// ===== SHARED APP UTILITIES =====

// —— THEME ——
function applyTheme(t){document.documentElement.setAttribute('data-theme',t);localStorage.setItem('fol_theme',t);const btn=document.getElementById('btn-theme');if(btn)btn.textContent=t==='dark'?'☀️':'🌙';}
function toggleTheme(){applyTheme(document.documentElement.getAttribute('data-theme')==='dark'?'light':'dark');}

// —— ROLE ——
const ROLES={admin:{label:'Administrator',icon:'👑',cls:'role-admin',desc:'Akses penuh semua fitur'},unit:{label:'Perusahaan Unit',icon:'🏢',cls:'role-unit',desc:'Akses data unit sendiri'},operator:{label:'Operator Lapangan',icon:'🔧',cls:'role-operator',desc:'Akses armada yang ditugaskan'}};
function getCurrentRole(){return localStorage.getItem('fol_role')||'admin';}
function applyRole(r){localStorage.setItem('fol_role',r);AppState.role=r;document.querySelectorAll('.role-badge-el').forEach(el=>{el.className='role-badge role-badge-el '+ROLES[r].cls;el.innerHTML=`${ROLES[r].icon} ${ROLES[r].label}`;});AppState.notify();}

// —— CLOCK ——
function startClock(){const el=document.getElementById('clock');if(!el)return;const tick=()=>{el.textContent=new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});};tick();setInterval(tick,1000);}

// —— TOAST ——
function showToast(msg,type='success'){let c=document.getElementById('toast-container');if(!c){c=document.createElement('div');c.id='toast-container';document.body.appendChild(c);}const icons={success:'✅',error:'❌',warning:'⚠️',info:'ℹ️'};const t=document.createElement('div');t.className=`toast ${type}`;t.innerHTML=`<span style="font-size:20px">${icons[type]||'ℹ️'}</span><span>${msg}</span>`;c.appendChild(t);setTimeout(()=>{t.classList.add('toast-out');setTimeout(()=>t.remove(),300);},3800);}

// —— ANIMATE NUMBER ——
function animateNumber(el,target,dur=600,dec=0){if(!el)return;const s=parseFloat(el.textContent)||0;const t0=performance.now();const up=now=>{const p=Math.min((now-t0)/dur,1);const e=1-Math.pow(1-p,3);el.textContent=(s+(target-s)*e).toFixed(dec);if(p<1)requestAnimationFrame(up);};requestAnimationFrame(up);}

// —— PSI HELPERS ——
function psiClass(v){return v<10?'danger':v<20?'warn':'ok';}
function psiCls(v){return v<10?'psi-danger':v<20?'psi-warn':'psi-ok';}

// —— BADGES ——
function statusBadge(s){const m={normal:'Normal',alert:'⚠ Kecurangan!',offline:'Offline'};return `<span class="badge ${s}"><span class="badge-dot"></span>${m[s]||s}</span>`;}
function alertStatusBadge(s){const m={baru:'Baru',diproses:'Diproses',selesai:'Selesai'};return `<span class="badge ${s}">${m[s]||s}</span>`;}
function fuelBadge(type){const f=AppState.FUEL_TYPES[type];return f?`<span class="fuel-badge fuel-${type}">${f.name}</span>`:type;}

// —— TIME ——
function relTime(d){const diff=(Date.now()-new Date(d).getTime())/1000;if(diff<60)return'Baru saja';if(diff<3600)return Math.floor(diff/60)+' mnt lalu';if(diff<86400)return Math.floor(diff/3600)+' jam lalu';return Math.floor(diff/86400)+' hari lalu';}

// —— CHART DEFAULTS ——
function chartOpts(){return{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{backgroundColor:'rgba(5,11,26,.97)',borderColor:'rgba(255,255,255,.12)',borderWidth:1,titleColor:'#fff',bodyColor:'#e2e8f0',padding:12,cornerRadius:8}},scales:{x:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#64748b',font:{size:10}}},y:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#64748b',font:{size:10}}}}};}

// —— TRUCK TANK HTML ——
function truckTankHTML(truck){
  const comps=truck.compartments;
  const segsHTML=comps.map(c=>{
    const f=AppState.FUEL_TYPES[c.type];
    const pct=Math.min(100,(c.current/c.capacity)*100);
    const alertCls=truck.status==='alert'&&c.psi<20?' tank-alert-glow':'';
    return `<div class="tank-seg${alertCls}" title="${f?.name}: ${c.current}/${c.capacity}L | ${c.psi} PSI" style="flex:${c.capacity/1000}">
      <div class="tank-fill" style="height:${pct.toFixed(1)}%;background:${f?.bg||'#888'}"></div>
      <div class="tank-seg-info">
        <div class="tank-seg-pct">${pct.toFixed(0)}%</div>
        <div class="tank-seg-label">${f?.name||c.type}</div>
        <div class="tank-seg-vol">${(c.current/1000).toFixed(1)}k L</div>
      </div>
    </div>`;
  }).join('');
  return `<div class="truck-visual">
    <div class="truck-cab" title="${truck.id}">🚛</div>
    <div class="truck-tank-body">${segsHTML}</div>
  </div>
  <div class="truck-info-row">
    <div><strong>${truck.driver}</strong> <span class="truck-number">${truck.number}</span></div>
    <div>${truck.route}</div>
    <div>${statusBadge(truck.status)}</div>
  </div>`;
}

// —— SIMULATE ——
async function simulateData(){
  const btn=document.getElementById('btn-sim');
  if(btn){btn.disabled=true;btn.innerHTML='⏳ Mengirim...';}
  await new Promise(r=>setTimeout(r,350));
  const newAlerts=AppState.simulate();
  if(newAlerts.length>0) newAlerts.forEach(a=>showToast(`🚨 Kecurangan! ${a.driver} – ${AppState.FUEL_TYPES[a.fuelType]?.name} drop ${a.psiDrop} PSI`,'error'));
  else showToast('Data sensor dikirim – semua normal','success');
  if(btn){btn.disabled=false;btn.innerHTML='▶ Simulasi Data IoT';}
}

// —— ROLE MODAL ——
function showRoleModal(){
  const cur=getCurrentRole();
  const html=`<div class="modal-overlay" id="role-modal" onclick="if(event.target.id==='role-modal')closeRoleModal()">
    <div class="modal">
      <h2>👤 Pilih Role Pengguna</h2>
      ${Object.entries(ROLES).map(([k,v])=>`
        <div class="modal-option${cur===k?' selected':''}" onclick="applyRole('${k}');closeRoleModal()">
          <div class="modal-option-icon">${v.icon}</div>
          <div class="modal-option-info"><h3>${v.label}</h3><p>${v.desc}</p></div>
        </div>`).join('')}
      <button class="btn btn-primary" style="width:100%;justify-content:center;margin-top:10px" onclick="closeRoleModal()">Tutup</button>
    </div>
  </div>`;
  document.body.insertAdjacentHTML('beforeend',html);
}
function closeRoleModal(){document.getElementById('role-modal')?.remove();}

// —— ACTIVE NAV ——
function setActiveNav(p){document.querySelectorAll('.nav-item[data-page]').forEach(a=>a.classList.toggle('active',a.dataset.page===p));}

// —— INIT ——
document.addEventListener('DOMContentLoaded',()=>{
  applyTheme(localStorage.getItem('fol_theme')||'dark');
  applyRole(getCurrentRole());
  startClock();
  document.getElementById('btn-theme')?.addEventListener('click',toggleTheme);
});
