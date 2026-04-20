// ===== DATA ENGINE – MULTI-COMPARTMENT TANKER =====
const FUEL_TYPES = {
  pertalite:{ name:'Pertalite', color:'#22c55e', bg:'rgba(34,197,94,.8)'  },
  solar:    { name:'Solar',     color:'#3b82f6', bg:'rgba(59,130,246,.8)' },
  pertamax: { name:'Pertamax',  color:'#f97316', bg:'rgba(249,115,22,.8)' },
  dexlite:  { name:'Dexlite',   color:'#a855f7', bg:'rgba(168,85,247,.8)' },
};
const FRAUD_THRESHOLD = 5.0;
const TRUCK_COLORS    = ['#3b82f6','#10b981','#f97316','#a855f7','#f59e0b','#14b8a6','#ec4899','#84cc16','#06b6d4','#f43f5e'];
const DRIVER_NAMES    = ['Budi Santoso','Ahmad Fauzi','Dedi Kurniawan','Rudi Hermawan','Eko Prasetyo','Sari Wulandari','Hendra Gunawan','Wahyu Saputra','Agus Purnomo','Bambang Irawan','Joko Widodo','Sugeng Rahayu','Mulyono Hadi','Supriyanto','Nining Rahayu'];
const ROUTES = ['Dumai → Pekanbaru','Pekanbaru → Rengat','Siak → Bangkinang','Minas → Pangkalan Kerinci','Lirik → Tembilahan','Duri → Bangkinang','Minas → Dumai','Siak → Pekanbaru'];
const UNITS  = ['PHR Unit Riau','PHR Unit Dumai','PHR Unit Sumbar','Mitra Riau Jaya','Trans Petroleum ID','Sari Energi Nusantara'];
// Kapasitas variasi per kompartemen (4 kompartemen per armada)
const COMP_CAPS = [
  [8000, 7000, 6500, 6000],
  [10000, 9000, 8500, 8000],
  [7000, 7000, 7000, 7000],
  [12000, 10000, 9000, 8000],
  [5000, 5000, 5000, 5000],
  [9000, 8000, 7500, 6500],
  [6000, 6000, 6000, 6000],
  [11000, 10000, 9500, 8500],
];
// Daftar BBM yang tersedia
const FUEL_TYPE_KEYS = ['pertalite','solar','pertamax','dexlite'];

function makeCompartments(truckIdx, truckId) {
  // Satu armada hanya membawa satu jenis BBM
  const fuelType = FUEL_TYPE_KEYS[truckIdx % FUEL_TYPE_KEYS.length];
  const caps = COMP_CAPS[truckIdx % COMP_CAPS.length];
  // Selalu 4 kompartemen
  return Array.from({length: 4}, (_, i) => ({
    id: `${truckId}-C${i+1}`,
    type: fuelType,
    capacity: caps[i],
    current: parseFloat((caps[i] * (0.7 + Math.random() * 0.28)).toFixed(0)),
    psi: parseFloat((25 + Math.random() * 12).toFixed(2)),
    calibFactor: 1.000,
    psiReadings: Array.from({length: 30}, (_, j) => ({
      psi: parseFloat((25 + Math.random() * 12).toFixed(2)),
      time: new Date(Date.now() - (30 - j) * 4000)
    })),
  }));
}

function genTrucks(count) {
  const arr = [];
  for(let i=1;i<=count;i++){
    const id = `TRK-${String(i).padStart(3,'0')}`;
    arr.push({
      id, idx:i,
      driver: DRIVER_NAMES[(i-1)%DRIVER_NAMES.length],
      number: `BM ${1000+i} ${String.fromCharCode(65+(i%26))}${String.fromCharCode(65+((i+3)%26))}`,
      route:  ROUTES[(i-1)%ROUTES.length],
      unit:   UNITS[(i-1)%UNITS.length],
      compartments: makeCompartments(i - 1, id),
      status:'normal',
      lastTime: new Date(Date.now()-Math.random()*300000),
      color: TRUCK_COLORS[(i-1)%TRUCK_COLORS.length],
    });
  }
  return arr;
}

const AppState = {
  trucks: [], alerts:[], listeners:[], nextAlertId:10,
  role:'admin', filterUnit:'', filterStatus:'', searchQ:'',
  calibrations:{},

  init(count=20){
    this.trucks = genTrucks(count);
    // Pre-seed alerts
    this.alerts = [
      // TRK-002: idx=1 → solar
      { id:1,truckId:'TRK-002',compId:'TRK-002-C1',driver:'Ahmad Fauzi',number:'BM 1002 BE',fuelType:'solar',psiBefore:31.2,psiAfter:18.5,psiDrop:12.7,volume:190.5,desc:'Penurunan tekanan mendadak kompartemen Solar: 31.2 → 18.5 PSI',status:'baru',time:new Date(Date.now()-7*60000).toISOString() },
      // TRK-005: idx=4 → pertalite
      { id:2,truckId:'TRK-005',compId:'TRK-005-C2',driver:'Eko Prasetyo',number:'BM 1005 BH',fuelType:'pertalite',psiBefore:28.4,psiAfter:19.8,psiDrop:8.6,volume:129.0,desc:'Penurunan tekanan mendadak kompartemen Pertalite: 28.4 → 19.8 PSI',status:'diproses',time:new Date(Date.now()-2.5*3600000).toISOString() },
      // TRK-001: idx=0 → pertalite
      { id:3,truckId:'TRK-001',compId:'TRK-001-C3',driver:'Budi Santoso',number:'BM 1001 BD',fuelType:'pertalite',psiBefore:35.0,psiAfter:24.5,psiDrop:10.5,volume:157.5,desc:'Penurunan tekanan mendadak kompartemen Pertalite: 35.0 → 24.5 PSI',status:'selesai',time:new Date(Date.now()-26*3600000).toISOString() },
    ];
    // Mark TRK-002 alert
    const t2 = this.trucks.find(t=>t.id==='TRK-002'); if(t2) t2.status='alert';
    this.nextAlertId=10;
    this.notify();
  },

  simulate(){
    const newAlerts=[];
    this.trucks.forEach(truck=>{
      truck.lastTime=new Date();
      truck.compartments.forEach(comp=>{
        let change=(Math.random()-.5)*.4;
        const fraud=Math.random()<.08;
        if(fraud) change=-(6+Math.random()*9);
        const cal=comp.calibFactor||1;
        const raw=comp.psi+change;
        comp.psi=parseFloat(Math.max(0,raw*cal).toFixed(2));
        comp.psiReadings.push({psi:comp.psi,time:new Date()});
        if(comp.psiReadings.length>50) comp.psiReadings.shift();
        if(fraud){
          const volLost=parseFloat((Math.abs(change)*15).toFixed(1));
          comp.current=Math.max(0,comp.current-volLost*10);
        }
        // Detect
        if(comp.psiReadings.length>=5){
          const recent=comp.psiReadings.slice(-6);
          const baseline=Math.max(...recent.slice(0,-1).map(r=>r.psi));
          const drop=baseline-comp.psi;
          if(drop>=FRAUD_THRESHOLD){
            const last=this.alerts.find(a=>a.compId===comp.id&&a.status!=='selesai');
            const age=last?Date.now()-new Date(last.time).getTime():Infinity;
            if(age>300000){
              const a={
                id:this.nextAlertId++,truckId:truck.id,compId:comp.id,
                driver:truck.driver,number:truck.number,fuelType:comp.type,
                psiBefore:parseFloat(baseline.toFixed(2)),psiAfter:parseFloat(comp.psi.toFixed(2)),
                psiDrop:parseFloat(drop.toFixed(2)),volume:parseFloat((drop*15).toFixed(1)),
                desc:`Penurunan tekanan kompartemen ${FUEL_TYPES[comp.type]?.name}: ${baseline.toFixed(1)} → ${comp.psi.toFixed(1)} PSI`,
                status:'baru',time:new Date().toISOString()
              };
              this.alerts.unshift(a);
              truck.status='alert';
              newAlerts.push(a);
            }
          }
        }
      });
    });
    this.notify();
    return newAlerts;
  },

  acknowledgeAlert(id,action){
    const a=this.alerts.find(x=>x.id===id); if(!a) return false;
    a.status=action;
    if(action==='selesai'){
      const t=this.trucks.find(x=>x.id===a.truckId);
      if(t&&!this.alerts.find(x=>x.truckId===t.id&&x.status==='baru')) t.status='normal';
    }
    this.notify(); return true;
  },

  getStats(){
    const today=new Date().toDateString();
    const todayAlerts=this.alerts.filter(a=>new Date(a.time).toDateString()===today);
    const byFuel={pertalite:0,solar:0,pertamax:0,dexlite:0};
    this.trucks.forEach(t=>t.compartments.forEach(c=>{if(byFuel[c.type]!==undefined)byFuel[c.type]+=c.current;}));
    return {
      totalTrucks:this.trucks.length,
      alertToday:todayAlerts.length,
      alertTrucks:this.trucks.filter(t=>t.status==='alert').length,
      normalTrucks:this.trucks.filter(t=>t.status==='normal').length,
      totalAlerts:this.alerts.length,
      volHilang:parseFloat(todayAlerts.reduce((s,a)=>s+a.volume,0).toFixed(1)),
      byFuel,
    };
  },

  getFilteredTrucks(page=1,limit=10){
    let list=this.trucks;
    if(this.filterUnit) list=list.filter(t=>t.unit===this.filterUnit);
    if(this.filterStatus) list=list.filter(t=>t.status===this.filterStatus);
    if(this.searchQ) list=list.filter(t=>t.driver.toLowerCase().includes(this.searchQ.toLowerCase())||t.number.toLowerCase().includes(this.searchQ.toLowerCase())||t.id.toLowerCase().includes(this.searchQ.toLowerCase()));
    const total=list.length;
    const pages=Math.ceil(total/limit);
    const data=list.slice((page-1)*limit,page*limit);
    return {data,total,pages,page};
  },

  getAlerts(statusFilter=null,page=1,limit=15){
    let list=statusFilter?this.alerts.filter(a=>a.status===statusFilter):this.alerts;
    const total=list.length;
    const pages=Math.ceil(total/limit)||1;
    return {data:list.slice((page-1)*limit,page*limit),total,pages,page};
  },

  calibrateComp(truckId,compId,factor){
    const truck=this.trucks.find(t=>t.id===truckId);
    if(!truck) return;
    const comp=truck.compartments.find(c=>c.id===compId);
    if(comp){ comp.calibFactor=parseFloat(factor); this.notify(); }
  },

  subscribe(fn){this.listeners.push(fn)},
  notify(){this.listeners.forEach(fn=>fn())},
  UNITS,FUEL_TYPES,
};

AppState.init(20);
