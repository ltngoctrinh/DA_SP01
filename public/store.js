const el=id=>document.getElementById(id);
const money=n=>Number(n).toLocaleString('vi-VN')+' đ';
const statusName={new:'Mới tạo',confirmed:'Đã xác nhận',complete:'Hoàn tất',cancelled:'Đã hủy'};
let token;
async function api(route,data,params={}) {
  const settings=data===undefined?{}:{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':token},body:JSON.stringify(data)};
  const res=await fetch('api.php?'+new URLSearchParams({r:route,...params}),settings);
  if(res.status===204)return {};
  const result=await res.json();
  if(!res.ok)throw Error(result.error);
  return result;
}
async function act(operation) {
  try {await operation()} catch(error){el('notice').textContent=error.message}
}
function node(parent,tag,text) {
  const item=document.createElement(tag);item.textContent=text;parent.append(item);return item;
}
function button(parent,label,handler) {
  const b=node(parent,'button',label);b.onclick=()=>act(handler);
}
async function save(route,data,message) {
  await api(route,data);await refresh();el('notice').textContent=message;
}
function options(select,choices) {
  const old=select.value;
  select.replaceChildren(...choices.map(([label,value])=>new Option(label,value)));
  if(choices.some(([,value])=>String(value)===old))select.value=old;
}
async function refresh(){
  const session=await api('session');token=session.csrf;
  const role=session.role, manager=['staff','admin'].includes(role);
  el('version').textContent='v'+session.version;
  el('auth').hidden=!!role;el('logout').hidden=!role;el('shopping').hidden=!role;
  el('management').hidden=!manager;el('administration').hidden=role!=='admin';
  const cats=await api('categories');
  options(el('filter'),[['Tất cả danh mục',''],...cats.map(c=>[c.name,c.name])]);
  options(el('goods').elements.category_id,cats.map(c=>[c.name,c.id]));
  const items=await api('products',undefined,{q:el('filters').elements.q.value,category:el('filter').value});
  el('catalog').replaceChildren();
  if(!items.length)node(el('catalog'),'p','Không tìm thấy sản phẩm.');
  for(const p of items){
    const card=node(el('catalog'),'article','');node(card,'small',p.category+' · #'+p.id);
    node(card,'h2',p.name);node(card,'p',money(p.price)+' · Tồn '+p.stock);
    if(role){const qty=node(card,'input','');qty.type='number';qty.value=1;qty.min=0;qty.setAttribute('aria-label','Số lượng '+p.name);
      button(card,'Cập nhật giỏ',()=>save('cart.set',{id:Number(p.id),quantity:qty.valueAsNumber},'Đã cập nhật giỏ.'));}
    if(role==='admin')button(card,'Xóa sản phẩm',()=>save('product.delete',{id:Number(p.id)},'Đã xóa sản phẩm.'));
  }
  el('categories').replaceChildren();
  if(role==='admin') for(const c of cats){const line=node(el('categories'),'p','#'+c.id+' '+c.name+' ');button(line,'Xóa danh mục',()=>save('category.delete',{id:Number(c.id)},'Đã xóa danh mục.'))}
  if(!role)return;
  const cart=await api('cart');el('cart').replaceChildren();
  for(const p of cart)node(el('cart'),'p',p.name+' × '+p.quantity+' · '+money(p.price*p.quantity));
  node(el('cart'),'strong','Tổng: '+money(cart.reduce((sum,p)=>sum+p.price*p.quantity,0)));
  el('checkout').disabled=!cart.length;
  el('orders').replaceChildren();
  for(const o of await api('orders')){
    const line=node(el('orders'),'p','#'+o.id+' · '+statusName[o.status]+' · '+money(o.total)+' ');
    if(manager)for(const state of ({new:['confirmed','cancelled'],confirmed:['complete']}[o.status]||[]))
      button(line,statusName[state],()=>save('order.status',{id:Number(o.id),status:state},'Đã cập nhật đơn.'));
  }
}
el('auth').onsubmit=e=>{e.preventDefault();const route=e.submitter?.value||'login';act(()=>save(route,Object.fromEntries(new FormData(el('auth'))),route==='login'?'Đã đăng nhập.':'Đã đăng ký.'))};
el('logout').onclick=()=>act(()=>save('logout',{},'Đã đăng xuất.'));
el('checkout').onclick=()=>act(()=>save('checkout',{},'Đã tạo đơn.'));
el('filters').onsubmit=e=>{e.preventDefault();act(refresh)};
for(const [id,route] of [['goods','product.save'],['category','category.save']]){
  el(id).onsubmit=e=>{e.preventDefault();const values=Object.fromEntries(new FormData(el(id)));
    for(const key of ['id','category_id','price','stock']){if(values[key]==='')delete values[key];else if(key in values)values[key]=Number(values[key])}
    act(()=>save(route,values,'Đã lưu.'));
  };
}
act(refresh);
