const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const money=n=>new Intl.NumberFormat('vi-VN').format(Math.round(n))+'đ';
const tr=n=>(n/1e6).toFixed(1).replace('.0','').replace('.',',')+'tr';
const dmy=d=>d?d.split('-').reverse().join('/'):'';
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const NOW='2026-11',OPENING=2500000;
const ICONS={'Ăn uống':'🍲','Sinh hoạt':'⌂','Di chuyển':'➤','Y tế':'♡','Giáo dục':'▣','Khác':'✦'};
const KIND={co_dinh:'Cố định',dot_xuat:'Đột xuất',dinh_ky:'Định kỳ'};
const COLORS=['#2563eb','#0f9d6e','#e0a21b','#8b5cf6','#d9622b','#64748b'];
const store={get(k){try{return JSON.parse(localStorage.getItem('finhome_'+k))}catch(e){return null}},set(k,v){try{localStorage.setItem('finhome_'+k,JSON.stringify(v))}catch(e){}}};

const DEF=[['Lương','income'],['Thưởng','income'],['Bán đồ cũ','income'],['Khác','income'],['Ăn uống','expense',5000000],['Sinh hoạt','expense',3000000],['Di chuyển','expense',1500000],['Y tế','expense',1000000],['Giáo dục','expense',2000000],['Khác','expense',1500000]].map(([name,type,limit=0])=>({name,type,limit}));
let cats = [];

const CATS = {
    income: [],
    expense: []
};

const LIMITS = {};

function rebuildCats() {
    CATS.income = cats
        .filter(c => c.type === 'income')
        .map(c => c.name);

    CATS.expense = cats
        .filter(c => c.type === 'expense')
        .map(c => c.name);

    Object.keys(LIMITS).forEach(k => delete LIMITS[k]);

    cats
        .filter(c => c.type === 'expense' && c.limit > 0)
        .forEach(c => {
            LIMITS[c.name] = c.limit;
        });
}

// Lấy danh mục từ MySQL
async function loadCategories() {
    try {
        const response = await fetch('api/categories.php');

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Không thể tải danh mục.');
        }

        cats = data.categories.map(c => ({
            id: c.id,
            name: c.name,
            type: c.type,
            limit: Number(c.limit) || 0
        }));

        rebuildCats();

        return true;

    } catch (error) {
        console.error('Lỗi tải danh mục:', error);
        alert('Không thể tải danh mục từ máy chủ.');
        return false;
    }
}
const T=(type,title,amount,date,category,kind='',x={})=>({id:nid++,type,title,amount,date,category,kind,cycle:'',endDate:'',note:'',...x});
function seed(){
  const a=[T('income','Lương tháng 11',18000000,'2026-11-05','Lương'),T('income','Bán đồ cũ',1200000,'2026-11-08','Bán đồ cũ'),
  T('expense','Mua thực phẩm',3200000,'2026-11-12','Ăn uống','dot_xuat'),T('expense','Tiền điện nước',1800000,'2026-11-10','Sinh hoạt','dinh_ky',{cycle:'Hàng tháng'}),
  T('expense','Xăng xe',650000,'2026-11-09','Di chuyển','dot_xuat'),T('expense','Ăn uống cuối tuần',950000,'2026-11-07','Khác','dot_xuat'),
  T('expense','Học phí cho bé',2000000,'2026-11-03','Giáo dục','co_dinh',{note:'Đóng theo học kỳ'})];
  [['06',15,9],['07',17,10],['08',16,11],['09',18,9.5],['10',16.5,10.2]].forEach(([m,i,o])=>{
    a.push(T('income','Lương tháng '+m,i*1e6,`2026-${m}-05`,'Lương'),T('expense','Chi tiêu chung',o*0.6e6,`2026-${m}-12`,'Ăn uống','dot_xuat'),T('expense','Chi tiêu sinh hoạt',o*0.4e6,`2026-${m}-18`,'Sinh hoạt','co_dinh'));});
  return a;}
// Giao dịch sẽ được lấy từ MySQL thông qua API
let tx = [];
let nid = 1;
let plans=store.get('plans')||[
 {title:'Mua máy giặt mới',cost:8500000,deadline:'2026-12-20',priority:'Cao'},{title:'Thay bàn học cho bé',cost:3200000,deadline:'2027-01-15',priority:'Cao'},
 {title:'Bảo dưỡng xe máy',cost:1800000,deadline:'2026-12-05',priority:'Trung bình'},{title:'Mua máy lọc không khí',cost:5000000,deadline:'2027-02-10',priority:'Thấp'}];
plans=plans.map((p,i)=>({id:i+1,status:'wait',...p}));let pid=Math.max(0,...plans.map(p=>p.id))+1;
const TODAY='2026-11-13';
const save = () => {
    store.set('tx', tx);
    store.set('plans', plans);
};

const inMonth=(m,t)=>t.date.startsWith(m);
const sum=(list,type)=>list.filter(t=>t.type===type).reduce((s,t)=>s+t.amount,0);
const shift=(m,d)=>{let [y,mo]=m.split('-').map(Number);mo+=d;while(mo<1){mo+=12;y--}while(mo>12){mo-=12;y++}return y+'-'+String(mo).padStart(2,'0')};
const sorted=l=>[...l].sort((a,b)=>b.date.localeCompare(a.date)||b.id-a.id);
const spentBy=(m)=>{const o={};tx.filter(t=>t.type==='expense'&&inMonth(m,t)).forEach(t=>o[t.category]=(o[t.category]||0)+t.amount);return o};
// Lưu số dư lấy từ MySQL
let balanceValue = 0;

// Hàm trả về số dư hiện tại
const balance = () => balanceValue;

// Hàm tải và cập nhật số dư từ API
async function refreshBalance() {
    const response = await fetch('api/balance.php');

    if (!response.ok) {
        throw new Error('Không thể tải số dư từ máy chủ.');
    }

    const result = await response.json();

    if (!result.success) {
        throw new Error(result.message || 'Không thể lấy số dư.');
    }

    balanceValue = Number(result.so_du);
}

/* ---------- điều hướng ---------- */
const pages={dashboard:'Tổng quan',transactions:'Quản lý thu chi',categories:'Danh mục & hạn mức',plans:'Kế hoạch mua sắm',optimize:'Tối ưu hóa'};
function showPage(p){$$('.page').forEach(x=>x.classList.toggle('active',x.id==='page-'+p));$$('.nav-item').forEach(x=>x.classList.toggle('active',x.dataset.page===p));$('#pageCrumb').textContent=pages[p];$('#sidebar').classList.remove('open');scrollTo(0,0);renderAll()}
$$('[data-page]').forEach(b=>b.onclick=()=>showPage(b.dataset.page));
$('#menuToggle').onclick=()=>$('#sidebar').classList.toggle('open');
$$('[data-close]').forEach(b=>b.onclick=()=>b.closest('.modal-backdrop').classList.remove('show'));
$$('.modal-backdrop').forEach(m=>m.addEventListener('click',e=>{if(e.target===m)m.classList.remove('show')}));
document.addEventListener('keydown',e=>{if(e.key==='Escape')$$('.modal-backdrop.show').forEach(m=>m.classList.remove('show'))});
$$('[data-open]').forEach(b=>b.onclick=()=>$('#'+b.dataset.open).classList.add('show'));

/* ---------- tổng quan ---------- */
let charts={};
function delta(cur,prev,goodUp){if(!prev)return'';const p=(cur-prev)/prev*100,up=p>=0;return`<span class="${up===goodUp?'up-good':'up-bad'}">${up?'↑':'↓'} ${Math.abs(p).toFixed(1).replace('.',',')}%</span> <span class="muted">so với tháng trước</span>`}
function renderDashboard(){
  const cur=tx.filter(t=>inMonth(NOW,t)),prev=tx.filter(t=>inMonth(shift(NOW,-1),t));
  const inc=sum(cur,'income'),out=sum(cur,'expense');
  $('#balanceValue').textContent=money(balance());
  $('#incomeValue').textContent=money(inc);$('#expenseValue').textContent=money(out);
  $('#incomeDelta').innerHTML=delta(inc,sum(prev,'income'),true);$('#expenseDelta').innerHTML=delta(out,sum(prev,'expense'),false);
  const sp=spentBy(NOW),over=Object.keys(LIMITS).map(c=>({c,p:(sp[c]||0)/LIMITS[c]*100})).sort((a,b)=>b.p-a.p)[0];
  renderNotice();
  $('#recentRows').innerHTML=sorted(tx).slice(0,5).map(t=>`<tr><td><div class="tx-name"><span class="tx-icon ${t.type}">${t.type==='income'?'↙':'↗'}</span><div><b>${esc(t.title)}</b><small>${esc(t.category)}</small></div></div></td><td>${dmy(t.date)}</td><td class="right amt ${t.type}">${t.type==='income'?'+':'−'}${money(t.amount)}</td></tr>`).join('');
  $('#miniPlans').innerHTML=plans.filter(p=>p.status==='wait').sort((a,b)=>a.deadline.localeCompare(b.deadline)).slice(0,4).map(p=>`<div class="plan-mini"><div><b>${esc(p.title)}</b><small>Hạn ${dmy(p.deadline)}</small></div><strong>${money(p.cost)}</strong></div>`).join('')||'<div class="empty">Chưa có kế hoạch.</div>';
  drawCharts(sp,out);
}
function drawCharts(sp,out){
  if(typeof Chart==='undefined')return;
  const months=[...Array(6)].map((_,i)=>shift(NOW,i-5));
  const fd={labels:months.map(m=>'T'+m.slice(5)),datasets:[{label:'Thu',data:months.map(m=>sum(tx.filter(t=>inMonth(m,t)),'income')/1e6),backgroundColor:'#2563eb',borderRadius:6},{label:'Chi',data:months.map(m=>sum(tx.filter(t=>inMonth(m,t)),'expense')/1e6),backgroundColor:'#f0a070',borderRadius:6}]};
  if(charts.f){charts.f.data=fd;charts.f.update()}else charts.f=new Chart($('#financeChart'),{type:'bar',data:fd,options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{usePointStyle:true,font:{size:13,family:'Be Vietnam Pro'}}}},scales:{x:{grid:{display:false},ticks:{font:{size:13}}},y:{grid:{color:'#eef1f6'},ticks:{font:{size:13},callback:v=>v+'tr'}}}}});
  const names=Object.keys(sp),dd={labels:names,datasets:[{data:names.map(n=>sp[n]),backgroundColor:COLORS,borderWidth:0}]};
  if(charts.c){charts.c.data=dd;charts.c.update()}else charts.c=new Chart($('#categoryChart'),{type:'doughnut',data:dd,options:{cutout:'74%',plugins:{legend:{display:false}}}});
  $('#donutTotal').textContent=tr(out);
  $('#legend').innerHTML=names.map((n,i)=>`<span><i style="background:${COLORS[i%6]}"></i>${esc(n)}<b>${out?Math.round(sp[n]/out*100):0}%</b></span>`).join('');
}


/* ---------- quản lý thu chi ---------- */
let view=NOW,flt='all',editing=null;
function fillCategoryFilter(){const all=[...new Set([...CATS.income,...CATS.expense])];const v=$('#fCategory').value;$('#fCategory').innerHTML='<option value="">Mọi danh mục</option>'+all.map(c=>`<option>${c}</option>`).join('');$('#fCategory').value=v}
function renderTransactions(){
  const [y,m]=view.split('-');$('#monthLabel').textContent=`Tháng ${m}/${y}`;$('#nextMonth').disabled=view>=NOW;
  const month=tx.filter(t=>inMonth(view,t)),inc=sum(month,'income'),out=sum(month,'expense');
  $('#txIn').textContent=money(inc);$('#txOut').textContent=money(out);$('#txNet').textContent=(inc-out<0?'−':'')+money(Math.abs(inc-out));
  $('#txInCount').textContent=month.filter(t=>t.type==='income').length+' khoản thu';$('#txOutCount').textContent=month.filter(t=>t.type==='expense').length+' khoản chi';
  $('#txNetNote').textContent=inc?`Đã chi ${Math.round(out/inc*100)}% tổng thu`:'';
  const q=$('#txSearch').value.trim().toLowerCase(),cat=$('#fCategory').value,kind=$('#fKind').value;
  const data=sorted(month).filter(t=>(flt==='all'||t.type===flt)&&(!cat||t.category===cat)&&(!kind||t.kind===kind)&&(!q||(t.title+' '+t.note).toLowerCase().includes(q)));
  $('#txRows').innerHTML=data.map(t=>`<tr><td><div class="tx-name"><span class="tx-icon ${t.type}">${t.type==='income'?'↙':'↗'}</span><div><b>${esc(t.title)}</b><small>${t.type==='income'?'Khoản thu':'Khoản chi'}${t.cycle?' · '+esc(t.cycle):''}${t.note?' · '+esc(t.note):''}</small></div></div></td><td><span class="tag">${esc(t.category)}</span>${t.kind?` <span class="tag k-${t.kind}">${KIND[t.kind]}</span>`:''}</td><td>${dmy(t.date)}</td><td class="right amt ${t.type}">${t.type==='income'?'+':'−'}${money(t.amount)}</td><td><div class="act"><button data-edit="${t.id}">Sửa</button><button class="del" data-del="${t.id}">Xóa</button></div></td></tr>`).join('')||'<tr><td colspan="5" class="empty">Không có giao dịch phù hợp trong tháng này.</td></tr>';
  $('#txCount').textContent=`Hiển thị ${data.length}/${month.length} giao dịch`;
  $$('[data-edit]').forEach(b=>b.onclick=()=>openTx(tx.find(t=>t.id==b.dataset.edit)));
 
  $$('[data-del]').forEach(b => {
      b.onclick = async () => {
          const t = tx.find(x => x.id == b.dataset.del);

          if (!t) return;

          if (confirm(`Xóa giao dịch “${t.title}”?`)) {
              try {
                  const formData = new FormData();
                  formData.append('id', t.id);

                  const response = await fetch('api/delete_transaction.php', {
                      method: 'POST',
                      body: formData
                  });

                  const result = await response.json();

                  if (!response.ok || !result.success) {
                      throw new Error(result.message || 'Không thể xóa giao dịch.');
                  }

                  // Xóa khỏi danh sách sau khi MySQL đã xóa thành công
                  tx = tx.filter(x => x.id !== t.id);

                  await refreshBalance();

                  renderAll();

                  alert('Xóa giao dịch thành công!');

              } catch (error) {
                  console.error('Lỗi xóa giao dịch:', error);
                  alert(error.message || 'Có lỗi xảy ra khi xóa giao dịch.');
              }
          }
      };
  });

  const sp=spentBy(view);$('#catBars').innerHTML=Object.keys(sp).sort((a,b)=>sp[b]-sp[a]).map(c=>{const l=LIMITS[c]||0,p=l?sp[c]/l*100:0;return`<div class="bar-row"><div class="top"><b>${esc(c)}</b><span>${money(sp[c])}</span></div><div class="bar ${p>100?'over':''}"><span style="width:${Math.min(p,100)}%"></span></div><div class="mini-note">${l?`${Math.round(p)}% hạn mức ${money(l)}`:'Chưa đặt hạn mức'}</div></div>`}).join('')||'<div class="empty">Chưa có khoản chi.</div>';
}
$('#prevMonth').onclick=()=>{view=shift(view,-1);renderTransactions()};
$('#nextMonth').onclick=()=>{if(view<NOW){view=shift(view,1);renderTransactions()}};
$$('#txTabs button').forEach(b=>b.onclick=()=>{flt=b.dataset.f;$$('#txTabs button').forEach(x=>x.classList.toggle('selected',x===b));renderTransactions()});
['#txSearch','#fCategory','#fKind'].forEach(s=>$(s).addEventListener('input',renderTransactions));
$('#exportCsv').onclick=()=>{const rows=[['Ngày','Loại','Nội dung','Danh mục','Loại chi','Chu kỳ','Số tiền','Ghi chú']].concat(sorted(tx.filter(t=>inMonth(view,t))).map(t=>[t.date,t.type==='income'?'Thu':'Chi',t.title,t.category,KIND[t.kind]||'',t.cycle,t.amount,t.note]));
  const csv='\ufeff'+rows.map(r=>r.map(c=>`"${String(c).replace(/"/g,'""')}"`).join(',')).join('\n');const a=document.createElement('a');a.href=URL.createObjectURL(new Blob([csv],{type:'text/csv;charset=utf-8'}));a.download=`thu-chi-${view}.csv`;a.click()};

/* ---------- form giao dịch ---------- */
const form=$('#transactionForm');
function syncForm(){const ex=form.elements.type.value==='expense';$('#expenseOnly').classList.toggle('hide',!ex);$('#cycleRow').classList.toggle('hide',!(ex&&form.elements.kind.value==='dinh_ky'));const v=form.elements.category.value;form.elements.category.innerHTML=CATS[form.elements.type.value].map(c=>`<option>${c}</option>`).join('');if(CATS[form.elements.type.value].includes(v))form.elements.category.value=v}
$$('input[name=type]').forEach(r=>r.onchange=syncForm);form.elements.kind.onchange=syncForm;
function openTx(t){editing=t||null;form.reset();$('#txModalTitle').textContent=t?'Cập nhật giao dịch':'Thêm giao dịch';
  form.elements.type.value=t?t.type:'income';syncForm();
  form.elements.date.value=t?t.date:(view===NOW?'2026-11-13':view+'-01');
  if(t){form.elements.title.value=t.title;form.elements.amount.value=t.amount;form.elements.category.value=t.category;form.elements.kind.value=t.kind||'dot_xuat';form.elements.cycle.value=t.cycle||'Hàng tháng';form.elements.endDate.value=t.endDate;form.elements.note.value=t.note;syncForm()}
  $('#transactionModal').classList.add('show');form.elements.title.focus()}
$$('[data-add]').forEach(b=>b.onclick=()=>openTx(null));

form.onsubmit = async e => {
    e.preventDefault();

    const f = new FormData(form);
    const ex = f.get('type') === 'expense';
    const k = ex ? f.get('kind') : '';

    const r = {
        type: f.get('type'),
        title: f.get('title').trim(),
        amount: Number(f.get('amount')),
        date: f.get('date'),
        category: f.get('category'),
        kind: k,
        cycle: k === 'dinh_ky' ? f.get('cycle') : '',
        endDate: k === 'dinh_ky' ? f.get('endDate') : '',
        note: f.get('note').trim()
    };

    try {
        let url;

        if (editing) {
            f.set('id', editing.id);
            url = 'api/update_transaction.php';
        } else {
            url = 'api/add_transaction.php';
        }

        const response = await fetch(url, {
            method: 'POST',
            body: f
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Không thể lưu giao dịch.');
        }

        
        // Tải lại danh sách giao dịch mới nhất từ MySQL
        const txResponse = await fetch('api/transactions.php');

        if (!txResponse.ok) {
            throw new Error('Không thể tải lại danh sách giao dịch.');
        }

        const txData = await txResponse.json();

        if (!Array.isArray(txData)) {
            throw new Error('Dữ liệu giao dịch trả về không hợp lệ.');
        }

        // Cập nhật danh sách giao dịch
        tx = txData;

        // Cập nhật số dư từ MySQL
        await refreshBalance();


        editing = null;

        $('#transactionModal').classList.remove('show');

        if (r.date.slice(0, 7) <= NOW) {
            view = r.date.slice(0, 7);
        }

        renderAll();

        alert(result.message);

    } catch (error) {
        console.error('Lỗi lưu giao dịch:', error);
        alert(error.message || 'Có lỗi xảy ra.');
    }
};


/* ---------- danh mục ---------- */
let editCat=null;const cform=$('#catForm');
const syncCat=()=>$('#limitRow').classList.toggle('hide',cform.elements.ctype.value!=='expense');
$$('input[name=ctype]').forEach(r=>r.onchange=syncCat);
function openCat(c){editCat=c||null;cform.reset();$('#catModalTitle').textContent=c?'Sửa danh mục':'Thêm danh mục';$('#ctypeRow').classList.toggle('hide',!!c);cform.elements.ctype.value=c?c.type:'expense';if(c){cform.elements.cname.value=c.name;cform.elements.limit.value=c.limit||''}syncCat();$('#catModal').classList.add('show');cform.elements.cname.focus()}
$('#addCategory').onclick=()=>openCat(null);

cform.onsubmit = async e => {
    e.preventDefault();

    const name = cform.elements.cname.value.trim();
    const type = editCat ? editCat.type : cform.elements.ctype.value;
    const limit = type === 'expense'
        ? (+cform.elements.limit.value || 0)
        : 0;

    if (!name) {
        return alert('Vui lòng nhập tên danh mục.');
    }

    if (cats.some(c =>
        c !== editCat &&
        c.type === type &&
        c.name.toLowerCase() === name.toLowerCase()
    )) {
        return alert('Danh mục này đã tồn tại.');
    }

    try {
        const isEdit = !!editCat;

        const url = isEdit
            ? 'api/update_category.php'
            : 'api/add_category.php';

        const params = new URLSearchParams({
            name: name,
            type: type,
            limit: limit
        });

        if (isEdit) {
            params.append('id', editCat.id);
        }

        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            credentials: 'same-origin',
            body: params
        });

        const data = await response.json();

        if (!data.success) {
            return alert(data.message || 'Không thể lưu danh mục.');
        }

        if (isEdit) {
            const oldName = editCat.name;

            tx.forEach(t => {
                if (t.type === type && t.category === oldName) {
                    t.category = name;
                }
            });
        }

        await loadCategories();

        $('#catModal').classList.remove('show');

        renderAll();

        alert(isEdit
            ? 'Cập nhật danh mục thành công!'
            : 'Thêm danh mục thành công!');

    } catch (error) {
        console.error(error);
        alert('Lỗi kết nối máy chủ. Không thể lưu danh mục.');
    }
};


function renderCategories() {
    const sp = spentBy(NOW);
    const ix = cats.map((c, i) => ({ c, i }));

    $('#categoryCards').innerHTML = ix
        .filter(x => x.c.type === 'expense')
        .map(({ c, i }) => {
            const u = sp[c.name] || 0;
            const l = c.limit;
            const p = l ? Math.round(u / l * 100) : 0;
            const cl = p > 100 ? 'over' : p >= 80 ? 'warn' : '';

            return `<article class="card">
                <div class="cat-top">
                    <span class="cat-sym">${ICONS[c.name] || '▣'}</span>
                    <div class="act">
                        <button data-ce="${i}">Sửa</button>
                        <button class="del" data-cd="${i}">Xóa</button>
                    </div>
                </div>
                <h3>${esc(c.name)}</h3>
                <div class="muted">
                    Đã chi ${money(u)}${l ? ' / ' + money(l) : ''}
                </div>
                ${l ? `
                    <div class="progress ${cl}">
                        <span style="width:${Math.min(p, 100)}%"></span>
                    </div>
                    <div class="cat-meta">
                        <span>${p}% đã dùng</span>
                        <b class="${p > 100 ? 'out-c' : ''}">
                            ${l >= u ? 'Còn ' + money(l - u) : 'Vượt ' + money(u - l)}
                        </b>
                    </div>
                ` : '<div class="mini-note">Chưa đặt hạn mức</div>'}
            </article>`;
        }).join('');

    $('#incomeCats').innerHTML = ix
        .filter(x => x.c.type === 'income')
        .map(({ c, i }) => `
            <span class="chip">
                ${esc(c.name)}
                <button data-ce="${i}" aria-label="Sửa">✎</button>
                <button data-cd="${i}" aria-label="Xóa">×</button>
            </span>
        `).join('');

    // Nút sửa danh mục
    $$('[data-ce]').forEach(b => {
        b.onclick = () => openCat(cats[Number(b.dataset.ce)]);
    });

    // Nút xóa danh mục: kết nối MySQL
    $$('[data-cd]').forEach(b => {
        b.onclick = async () => {
            const c = cats[Number(b.dataset.cd)];

            if (!confirm(`Xóa danh mục "${c.name}"?`)) {
                return;
            }

            try {
                const response = await fetch('api/delete_category.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    credentials: 'same-origin',
                    body: new URLSearchParams({
                        id: c.id
                    })
                });

                const data = await response.json();

                if (!data.success) {
                    alert(data.message || 'Không thể xóa danh mục.');
                    return;
                }

                await loadCategories();
                renderAll();

                alert('Xóa danh mục thành công!');

            } catch (error) {
                console.error('Lỗi xóa danh mục:', error);
                alert('Không thể kết nối máy chủ.');
            }
        };
    });
}

/* ---------- kế hoạch ---------- */
const PR={Cao:0,'Trung bình':1,'Thấp':2},prCls=p=>p==='Thấp'?'low':p==='Trung bình'?'medium':'';
const ST={wait:'Đang chờ',done:'Đã thực hiện',cancel:'Đã hủy'};
let editPlan=null,pf='wait';const pform=$('#planForm');
const dleft=d=>Math.round((new Date(d)-new Date(TODAY))/864e5);
function dueTag(p){if(p.status!=='wait')return`<span class="tag">${ST[p.status]}</span>`;const d=dleft(p.deadline);return d<0?`<span class="tag due-bad">Quá hạn ${-d} ngày</span>`:d<=30?`<span class="tag due-soon">Còn ${d} ngày</span>`:`<span class="tag">Còn khoảng ${Math.round(d/30)} tháng</span>`}
function openPlan(p){editPlan=p||null;pform.reset();$('#planModalTitle').textContent=p?'Sửa kế hoạch':'Tạo kế hoạch mua sắm';if(p){pform.elements.title.value=p.title;pform.elements.cost.value=p.cost;pform.elements.deadline.value=p.deadline;pform.elements.priority.value=p.priority}$('#planModal').classList.add('show');pform.elements.title.focus()}
$('#addPlan').onclick=()=>openPlan(null);
pform.onsubmit=e=>{e.preventDefault();const f=new FormData(pform),r={title:f.get('title').trim(),cost:+f.get('cost'),deadline:f.get('deadline'),priority:f.get('priority')};
  if(editPlan)Object.assign(editPlan,r);else plans.push({id:pid++,status:'wait',...r});save();$('#planModal').classList.remove('show');renderAll()};
$$('#planTabs button').forEach(b=>b.onclick=()=>{pf=b.dataset.s;renderPlans()});
function renderPlans(){const wait=plans.filter(p=>p.status==='wait'),by=id=>plans.find(p=>p.id==id),set=(id,st)=>{by(id).status=st;save();renderAll()};
  $$('#planTabs button').forEach(b=>{b.textContent=`${ST[b.dataset.s]} (${plans.filter(p=>p.status===b.dataset.s).length})`;b.classList.toggle('selected',b.dataset.s===pf)});
  $('#planCards').innerHTML=plans.filter(p=>p.status===pf).sort((a,b)=>a.deadline.localeCompare(b.deadline)).map(p=>`<article class="card"><div class="plan-head"><h3 style="margin:0">${esc(p.title)}</h3><span class="priority ${prCls(p.priority)}">Ưu tiên ${p.priority.toLowerCase()}</span></div><div class="plan-cost">${money(p.cost)}</div><div class="plan-foot"><span>◷ Hạn ${dmy(p.deadline)}</span>${dueTag(p)}</div><div class="act plan-act">${p.status==='wait'?`<button data-pd="${p.id}">✓ Đã thực hiện</button><button data-pe="${p.id}">Sửa</button><button data-pc="${p.id}">Hủy kế hoạch</button>`:`<button data-pr="${p.id}">Mở lại</button>`}<button class="del" data-px="${p.id}">Xóa</button></div></article>`).join('')||'<div class="empty">Chưa có kế hoạch nào ở mục này.</div>';
  $('#totalPlanCost').textContent=money(wait.reduce((s,p)=>s+p.cost,0));$('#pendingPlans').textContent=wait.length+' kế hoạch';$('#highPlans').textContent=wait.filter(p=>p.priority==='Cao').length+' kế hoạch';
  $$('[data-pd]').forEach(b=>b.onclick=()=>set(b.dataset.pd,'done'));$$('[data-pc]').forEach(b=>b.onclick=()=>set(b.dataset.pc,'cancel'));$$('[data-pr]').forEach(b=>b.onclick=()=>set(b.dataset.pr,'wait'));
  $$('[data-pe]').forEach(b=>b.onclick=()=>openPlan(by(b.dataset.pe)));
  $$('[data-px]').forEach(b=>b.onclick=()=>{const p=by(b.dataset.px);if(confirm(`Xóa kế hoạch “${p.title}”?`)){plans=plans.filter(x=>x!==p);save();renderAll()}})}

/* ---------- tối ưu hóa (minh họa) ---------- */
function analyze(){const pend=plans.filter(p=>p.status==='wait').sort((a,b)=>PR[a.priority]-PR[b.priority]||a.deadline.localeCompare(b.deadline));
  const nets=[1,2,3].map(i=>{const l=tx.filter(t=>inMonth(shift(NOW,-i),t));return sum(l,'income')-sum(l,'expense')}),surplus=Math.max(0,nets.reduce((a,b)=>a+b,0)/3);let bal=balance();
  const rows=pend.map(p=>{const dm=p.deadline.slice(0,7);let tone,label,note;
    if(bal>=p.cost){bal-=p.cost;tone='success';label='Thực hiện được ngay';note=dm>NOW?'Có thể thực hiện sớm hơn hạn mong muốn':'Đủ số dư hiện tại'}
    else if(surplus>0){const n=Math.ceil((p.cost-bal)/surplus),m=shift(NOW,n),ok=m<=dm;bal=bal+surplus*n-p.cost;tone=ok?'warn':'bad';label=`${ok?'Kịp hạn':'Khó kịp hạn'} · dự kiến T${m.slice(5)}/${m.slice(0,4)}`;note=ok?`Cần tích lũy thêm khoảng ${n} tháng`:'Dự kiến muộn hơn hạn mong muốn'}
    else{tone='bad';label='Chưa đủ khả năng';note='Thặng dư hằng tháng bằng 0'}
    return{p,tone,label,note}});return{rows,surplus,start:balance()}}
$('#runOptimize').onclick=()=>{const {rows,surplus,start}=analyze(),ok=rows.filter(r=>r.tone!=='bad').length;
  $('#resultStatus').textContent='Đã phân tích';$('#resultStatus').className='pill success';
  $('#optSummary').innerHTML=`<div class="card sum"><small>Số dư hiện tại</small><b>${money(start)}</b></div><div class="card sum"><small>Thặng dư trung bình mỗi tháng</small><b class="in-c">${money(surplus)}</b><span>Tính từ 3 tháng gần nhất</span></div><div class="card sum"><small>Kế hoạch khả thi</small><b>${ok}/${rows.length}</b><span>Đủ số dư hoặc kịp hạn</span></div>`;
  $('#optimizationResult').innerHTML=rows.map((r,i)=>`<div class="result-row"><span class="rank">${i+1}</span><div><b>${esc(r.p.title)}</b><small>Ưu tiên ${r.p.priority.toLowerCase()} · Hạn ${dmy(r.p.deadline)} · ${r.note}</small></div><strong>${money(r.p.cost)}</strong><span class="pill ${r.tone}">${r.label}</span></div>`).join('')||'<div class="empty">Không có kế hoạch đang chờ để phân tích.</div>';
  $('#optMethod').hidden=false};

/* ---------- cảnh báo ---------- */
let role=store.get('role')||'thanh_vien',readKeys=store.get('read')||[];
const LV={bad:0,warn:1,info:2},LVI={bad:'⛔',warn:'⚠',info:'ℹ'};
const ROLES={thanh_vien:{n:'Hân Nguyễn',r:'Thành viên',a:'HN'},chu_ho:{n:'Nguyễn Văn An',r:'Chủ hộ',a:'NA'}};
function alerts(){const sp=spentBy(NOW),a=[];
  Object.keys(LIMITS).forEach(c=>{const l=LIMITS[c],u=sp[c]||0,p=Math.round(u/l*100);if(p<60)return;const lv=u>l?'bad':p>=80?'warn':'info';
    a.push({key:`hm|${c}|${NOW}|${lv}`,type:'vuot_han_muc',lv,date:TODAY,text:lv==='bad'?`Danh mục “${c}” đã vượt hạn mức ${money(u-l)}.`:lv==='warn'?`Danh mục “${c}” đã dùng ${p}% hạn mức, còn ${money(l-u)}.`:`Danh mục “${c}” đã dùng ${p}% hạn mức tháng này.`})});
  if(role==='chu_ho')analyze().rows.filter(r=>r.tone==='bad').forEach(r=>a.push({key:`tc|${r.p.id}|${r.p.deadline}`,type:'thieu_chi_tra',lv:'bad',date:TODAY,only:'Chỉ Chủ hộ thấy',text:`Kế hoạch “${r.p.title}” có nguy cơ không đủ tiền chi trả trước hạn ${dmy(r.p.deadline)}.`}));
  return a.sort((x,y)=>LV[x.lv]-LV[y.lv])}
function renderNotice(){const a=alerts(),t=a[0];
  $('#notice').innerHTML=t?`<div class="notice ${t.lv==='bad'?'bad':''}">${LVI[t.lv]} <span>${esc(t.text)}${a.length>1?` <button class="text-btn" id="noticeMore">Xem ${a.length} cảnh báo →</button>`:''}</span></div>`:'<div class="notice ok">✓ Chưa có cảnh báo nào, chi tiêu đang trong tầm kiểm soát.</div>';
  const m=$('#noticeMore');if(m)m.onclick=e=>{e.stopPropagation();$('#notifPanel').classList.add('show')}}
function renderAlerts(){const a=alerts(),un=a.filter(x=>!readKeys.includes(x.key)).length,b=$('#bellBadge');
  b.textContent=un>9?'9+':un;b.hidden=!un;
  $('#notifList').innerHTML=a.map(x=>`<li class="notif ${readKeys.includes(x.key)?'':'unread'}" data-k="${esc(x.key)}"><span class="ni ${x.lv}">${LVI[x.lv]}</span><div><b>${esc(x.text)}</b><small>${dmy(x.date)}${x.only?' · '+x.only:''}</small></div></li>`).join('')||'<li class="empty">Không có cảnh báo nào.</li>';
  $$('.notif').forEach(li=>li.onclick=()=>{const k=li.dataset.k;if(!readKeys.includes(k)){readKeys.push(k);store.set('read',readKeys);renderAlerts()}})}
$('#bellBtn').onclick=e=>{e.stopPropagation();$('#notifPanel').classList.toggle('show')};
$('#notifPanel').onclick=e=>e.stopPropagation();
document.addEventListener('click',()=>$('#notifPanel').classList.remove('show'));
document.addEventListener('keydown',e=>{if(e.key==='Escape')$('#notifPanel').classList.remove('show')});
$('#readAll').onclick=()=>{alerts().forEach(x=>{if(!readKeys.includes(x.key))readKeys.push(x.key)});store.set('read',readKeys);renderAlerts()};
function applyRole() {
    // Thông tin người dùng và vai trò đã được hiển thị từ PHP trong index.php
}


function renderAll(){renderDashboard();fillCategoryFilter();renderTransactions();renderCategories();renderPlans();renderAlerts()}
// Khởi tạo ứng dụng và lấy giao dịch từ MySQL

async function initApp() {
    await loadCategories();
    try {
        // Tải danh sách giao dịch
        const response = await fetch('api/transactions.php');

        if (!response.ok) {
            throw new Error('Không thể kết nối API giao dịch.');
        }

        const data = await response.json();

        if (!Array.isArray(data)) {
            throw new Error(data.error || 'Dữ liệu giao dịch không hợp lệ.');
        }

        tx = data;

        // Tải số dư từ MySQL
        await refreshBalance();

        // Hiển thị giao diện
        applyRole();
        renderAll();

    } catch (error) {
        console.error('Lỗi khởi tạo ứng dụng:', error);
        alert(error.message || 'Không thể tải dữ liệu ứng dụng.');
    }
}

initApp();


  // ---------- mã mời gia đình ----------

// HIỂN THỊ MÃ MỜI GIA ĐÌNH
async function showInviteCode() {
    const modal = document.getElementById('inviteModal');
    const codeElement = document.getElementById('inviteCode');

    if (!modal || !codeElement) {
        alert('Không tìm thấy hộp thoại mã mời!');
        return;
    }

    modal.style.display = 'flex';
    codeElement.textContent = 'Đang tải...';

    try {
        const response = await fetch('api/invite_code.php');
        const data = await response.json();

        if (data.success) {
            codeElement.textContent = data.ma_moi;
        } else {
            codeElement.textContent = data.message || 'Không lấy được mã mời!';
        }
    } catch (error) {
        console.error('Lỗi lấy mã mời:', error);
        codeElement.textContent = 'Không thể tải mã mời!';
    }
}

// SAO CHÉP MÃ MỜI
function copyInviteCode() {
    const code = document.getElementById('inviteCode').textContent;

    if (!code || code === 'Đang tải...') {
        alert('Chưa có mã mời!');
        return;
    }

    navigator.clipboard.writeText(code)
        .then(() => alert('Đã sao chép mã mời!'))
        .catch(() => alert('Không thể sao chép mã mời!'));
}

// ĐÓNG HỘP THOẠI
function closeInviteCode() {
    document.getElementById('inviteModal').style.display = 'none';
}

function toggleFamilyMembers() {
    const panel = document.getElementById('familyMembersPanel');

    if (!panel) {
        alert('Không tìm thấy bảng thành viên!');
        return;
    }

    const isHidden = window.getComputedStyle(panel).display === 'none';

    if (isHidden) {
        panel.style.display = 'block';
        loadFamilyMembers();
    } else {
        panel.style.display = 'none';
    }

    console.log('Trạng thái bảng:', panel.style.display);
}


async function loadFamilyMembers() {
    const list = document.getElementById('familyMembersList');

    if (!list) {
        console.error('Không tìm thấy familyMembersList');
        return;
    }

    list.textContent = 'Đang tải thành viên...';

    try {
        const response = await fetch('api/family_members.php');
        const data = await response.json();

        if (!data.success) {
            list.textContent = data.message || 'Không thể tải thành viên.';
            return;
        }

        if (!data.members || data.members.length === 0) {
            list.textContent = 'Gia đình chưa có thành viên.';
            return;
        }

        list.innerHTML = data.members.map(member => {
            const isOwner = member.vai_tro === 'chu_ho';

            const firstLetter = member.ho_ten
                ? member.ho_ten.trim().charAt(0).toUpperCase()
                : '?';

            return `
                <div class="family-member-item">

                    <div class="family-member-avatar">
                        ${escapeHtml(firstLetter)}
                    </div>

                    <div class="family-member-info">
                        <b>${escapeHtml(member.ho_ten)}</b>
                        <small>${escapeHtml(member.email)}</small>
                    </div>

                    <span class="family-member-role ${isOwner ? 'owner' : ''}">
                        ${isOwner ? 'Chủ hộ' : 'Thành viên'}
                    </span>

                </div>
            `;
        }).join('');

    } catch (error) {
        console.error('Lỗi tải thành viên:', error);
        list.textContent = 'Lỗi tải danh sách thành viên.';
    }
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
}