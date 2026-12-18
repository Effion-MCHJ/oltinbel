async function send(path,method,data) {
  // PUT va DELETE ba'zi hostinglarda to'siladi: POST bilan yuboriladi, asl metod manzilda.
  const url=method==='POST'?path:path+'?method='+method;
  const result=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});
  const body=await result.json();
  if(!result.ok)throw new Error(body.error||'Изменение не сохранено.');
  return body;
}

function fields(form) {
  const data=Object.fromEntries(new FormData(form));
  for (const element of form.querySelectorAll('input[type=checkbox]')) data[element.name]=element.checked;
  for (const element of form.querySelectorAll('input[type=number]')) data[element.name]=Number(element.value);
  if(form.dataset.kind==='category')data.description='';
  if(form.dataset.kind==='room')data.tags=(data.tags||'').split(',').map(x=>x.trim()).filter(Boolean);
  if(form.dataset.kind==='room'||form.dataset.kind==='facility')data.photos=new FormData(form).getAll('photos').map(x=>x.trim()).filter(Boolean);
  return data;
}
function refresh(form) {
  const id=form.closest('section')?.id;
  if(id)history.replaceState(null,'','#'+id);
  location.reload();
}
function report(form,text) { form.querySelector('.feedback').textContent=text; }
function photoRow(editor,url='') {
  const fragment=document.getElementById('photo-row').content.cloneNode(true);
  fragment.querySelector('input').value=url;
  if(url){
    const image=fragment.querySelector('img');
    image.src=url;
    image.hidden=false;
  }
  editor.querySelector('[data-rows]').append(fragment);
}
document.addEventListener('submit',async event=>{
  const form=event.target.closest('[data-admin-form]');
  if(!form)return;
  event.preventDefault();
  const button=form.querySelector('button[type=submit]');
  button.disabled=true;
  report(form,'Сохраняем…');
  try{
    const data=fields(form);
    const {id,kind,path,method}=form.dataset;
    await send(path,method,kind?{id,kind,fields:data}:data);
    refresh(form);
  }catch(error){report(form,error.message);button.disabled=false;}
});
document.addEventListener('click',async event=>{
  const button=event.target.closest('button');
  if(!button)return;
  const row=button.closest('[data-gallery-row]');
  const form=button.closest('form');
  if(button.hasAttribute('data-add-photo'))photoRow(button.closest('[data-editor]'));
  if(button.hasAttribute('data-remove-photo'))row.remove();
  if(button.dataset.move==='-1'&&row.previousElementSibling)row.previousElementSibling.before(row);
  if(button.dataset.move==='1'&&row.nextElementSibling)row.nextElementSibling.after(row);
  if(button.hasAttribute('data-delete') && confirm('Удалить эту запись?')){
    button.disabled=true;
    try{await send('/api/admin/content','DELETE',{id:form.dataset.id,kind:form.dataset.kind});refresh(form);}
    catch(error){report(form,error.message);button.disabled=false;}
  }
  if(button.hasAttribute('data-logout')){
    button.disabled=true;
    try{await send('/api/admin/logout','POST',{});location.assign('/admin');}
    catch(error){alert(error.message);button.disabled=false;}
  }
});
document.addEventListener('change',async event=>{
  const input=event.target;
  if(input.matches('[data-upload]')){
    const form=input.closest('form');
    const button=form.querySelector('button[type=submit]');
    const files=[...(input.files??[])];
    if(!files.length)return;
    const editor=input.closest('[data-editor]');
    if(editor&&editor.querySelectorAll('[data-gallery-row]').length+files.length>16){report(form,'В галерее может быть до 16 фото.');input.value='';return;}
    input.disabled=true;
    button.disabled=true;
    report(form,'Загружаем…');
    try{
      for(const file of files){
        const payload=new FormData();
        payload.append('file',file);
        const response=await fetch('/api/admin/upload',{method:'POST',body:payload});
        const result=await response.json();
        if(!response.ok)throw new Error(result.error);
        if(editor) photoRow(editor,result.url);
        else input.closest('[data-media]').querySelector('input[name]').value=result.url;
      }
      report(form,'Файл загружен. Сохраните изменения.');
    }catch(error){report(form,error.message);}
    finally{input.value='';input.disabled=false;button.disabled=false;}
  }
  if(input.matches('[data-booking-status]')){
    const feedback=input.closest('td').querySelector('.feedback');
    input.disabled=true;
    try{
      await send('/api/admin/status','PUT',{id:input.dataset.bookingStatus,status:input.value});
      input.dataset.current=input.value;
      feedback.textContent='Сохранено';
    }catch(error){input.value=input.dataset.current;feedback.textContent=error.message;}
    finally{input.disabled=false;}
  }
});
