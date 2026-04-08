<?php
// modules/tutoriales/tutoriales.php
require '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

include '../../includes/header.php';
?>
<div class="page-header">
  <h1><i class="fa-solid fa-graduation-cap"></i> Tutoriales</h1>
  <a href="<?= BASE_URL ?>index.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver</a>
</div>

<style>
  .tuts-wrapper{display:grid;grid-template-columns:280px 1fr;gap:16px}
  .tuts-sidebar{border:1px solid var(--border,#e5e7eb);border-radius:10px;padding:10px;background:var(--surface)}
  .tuts-content{border:1px solid var(--border,#e5e7eb);border-radius:10px;padding:12px;background:var(--surface);min-height:420px}

  .folder-head{display:flex;gap:8px;justify-content:space-between;align-items:center;margin-bottom:8px}
  .folder-actions .btn{margin-left:6px}
  .folder-list{list-style:none;padding:0;margin:0;max-height:60vh;overflow:auto}
  .folder-list li{display:flex;align-items:center;gap:8px;padding:8px;border-radius:8px;cursor:pointer;justify-content:space-between}
  .folder-list li.active{background:#f0f7ff;border:1px solid #cfe3ff}
  .folder-left{display:flex;align-items:center;gap:8px}
  .folder-empty{color:#777;padding:8px;text-align:center}

  .upload-toolbar{display:flex;gap:10px;align-items:center;justify-content:space-between;margin:8px 0 16px}

  /* Dropzone clickeable con input overlay (mejor compatibilidad) */
  .dropzone{position:relative;border:2px dashed #b4b4b4;border-radius:10px;padding:14px 16px;text-align:center;color:#666;cursor:pointer;flex:1;user-select:none}
  .dropzone.drag{border-color:#2a7bf6;background:#f0f7ff;color:#2a7bf6}
  .dropzone input[type=file]{position:absolute;inset:0;opacity:0;width:100%;height:100%;cursor:pointer}

  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
  .card-vid{border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;background:#fafafa}
  .card-vid .thumb{background:#000;height:140px;display:flex;align-items:center;justify-content:center;color:#fff}
  .card-vid .thumb i{font-size:42px;opacity:.75}
  .card-vid .body{padding:10px}
  .card-vid .name{font-size:14px;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .card-vid .meta{font-size:12px;color:#666;margin-top:6px}
  .card-vid .actions{display:flex;justify-content:flex-end;gap:6px;padding:8px;border-top:1px solid #eee;background:var(--surface-2)}
  .btn-icon{background:#f5f5f5;border:1px solid #e5e7eb;border-radius:8px;padding:6px 8px;cursor:pointer}
  .empty{padding:18px;text-align:center;color:#777;border:1px dashed #ddd;border-radius:10px}

  .lightbox{position:fixed;inset:0;background:rgba(0,0,0,.85);display:none;align-items:center;justify-content:center;z-index:9999}
  .lightbox-inner{max-width:90vw;max-height:90vh;width:100%}
  .lightbox .topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;color:#fff}
  .lightbox video{width:100%;max-height:80vh;border-radius:10px;box-shadow:0 10px 40px rgba(0,0,0,.6)}
</style>

<div class="tuts-wrapper">
  <!-- Sidebar: carpetas -->
  <aside class="tuts-sidebar">
    <div class="folder-head">
      <strong>Carpetas</strong>
      <div class="folder-actions">
        <button type="button" id="btn-new-folder" class="btn btn-primary btn-sm">
          <i class="fa-solid fa-folder-plus"></i> Nueva
        </button>
      </div>
    </div>
    <ul id="folder-list" class="folder-list"></ul>
    <div id="folder-empty" class="folder-empty" style="display:none">Sin carpetas. Creá la primera.</div>
  </aside>

  <!-- Contenido: videos -->
  <section class="tuts-content">
    <div class="upload-toolbar">
      <div class="dropzone" id="dz-videos">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <span> Soltá videos aquí o hacé click para seleccionar </span>
        <!-- INPUT overlay (NO display:none) -->
        <input type="file" id="videos-input" multiple accept="video/*">
      </div>
      <div>
        <button type="button" id="btn-refresh" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Refrescar</button>
      </div>
    </div>

    <div id="videos-grid" class="grid"></div>
    <div id="videos-empty" class="empty" style="display:none">No hay videos en esta carpeta.</div>
  </section>
</div>

<!-- Lightbox / reproductor -->
<div id="lb" class="lightbox">
  <div class="lightbox-inner">
    <div class="topbar">
      <div id="lb-title"></div>
      <div>
        <a id="lb-download" class="btn btn-secondary btn-sm" href="#" download><i class="fa-solid fa-download"></i> Descargar</a>
        <button type="button" id="lb-close" class="btn btn-secondary btn-sm">Cerrar</button>
      </div>
    </div>
    <video id="lb-video" controls preload="metadata" playsinline></video>
  </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script>
(function(){
  'use strict';
  const API = 'tutoriales_api.php';
  let currentFolder = null;

  const ulFolders = document.getElementById('folder-list');
  const emptyFolders = document.getElementById('folder-empty');

  const grid = document.getElementById('videos-grid');
  const emptyVideos = document.getElementById('videos-empty');
  const dz = document.getElementById('dz-videos');
  const input = document.getElementById('videos-input');
  const btnNewFolder = document.getElementById('btn-new-folder');
  const btnRefresh = document.getElementById('btn-refresh');

  const lb = document.getElementById('lb');
  const lbVideo = document.getElementById('lb-video');
  const lbTitle = document.getElementById('lb-title');
  const lbClose = document.getElementById('lb-close');
  const lbDownload = document.getElementById('lb-download');

  // --- Harden drag&drop a nivel documento (evita que el navegador navegue al archivo) ---
  ['dragenter','dragover','dragleave','drop'].forEach(ev=>{
    document.addEventListener(ev, function(e){
      e.preventDefault(); e.stopPropagation();
      if (ev==='dragover') document.body.classList.add('drag-any');
      if (ev==='drop') document.body.classList.remove('drag-any');
    });
  });

  // Helpers
  function api(action, payload={}, files=null){
    const fd = new FormData();
    fd.append('action', action);
    Object.entries(payload).forEach(([k,v])=>fd.append(k, v));
    if (files){
      Array.from(files).forEach(f=>fd.append('videos[]', f));
    }
    return fetch(API, { method:'POST', body:fd, credentials:'same-origin', cache:'no-store' })
      .then(async r=>{
        let j=null; try{ j = await r.json(); }catch(e){}
        return j || {ok:false,error:'json_parse_error'};
      });
  }
  function fmtSize(n){ n = +n||0; if(n<1024) return n+' B'; if(n<1024*1024) return (n/1024).toFixed(1)+' KB'; if(n<1024*1024*1024) return (n/1024/1024).toFixed(1)+' MB'; return (n/1024/1024/1024).toFixed(1)+' GB'; }
  function fmtDate(ts){ const d = new Date(ts*1000); return d.toLocaleString(); }
  function getExt(name){ const i = name.lastIndexOf('.'); return i>=0 ? name.slice(i+1).toLowerCase() : ''; }
  function stripExt(name){ const i=name.lastIndexOf('.'); return i>=0 ? name.slice(0,i) : name; }

  // Carpetas UI
  function renderFolders(items){
    ulFolders.innerHTML = '';
    if (!items || !items.length){ emptyFolders.style.display = 'block'; return; }
    emptyFolders.style.display = 'none';

    items.forEach(it=>{
      const li = document.createElement('li');
      if (it.name === currentFolder) li.classList.add('active');

      const left = document.createElement('div');
      left.className = 'folder-left';
      left.innerHTML = '<i class="fa-solid fa-folder"></i><span class="fname">'+it.name+'</span>';
      left.addEventListener('click', ()=>{
        currentFolder = it.name;
        document.querySelectorAll('.folder-list li').forEach(x=>x.classList.remove('active'));
        li.classList.add('active');
        loadVideos();
      });

      const right = document.createElement('div');
      right.innerHTML =
        '<button type="button" class="btn-icon btn-rename" title="Renombrar"><i class="fa-solid fa-pen"></i></button>'+
        '<button type="button" class="btn-icon btn-delete" title="Eliminar"><i class="fa-solid fa-trash"></i></button>';

      right.querySelector('.btn-rename').addEventListener('click', (e)=>{
        e.stopPropagation();
        const nuevo = prompt('Nuevo nombre de carpeta:', it.name);
        if (!nuevo || !nuevo.trim()) return;
        api('rename_folder', { name: it.name, new_name: nuevo.trim() }).then(j=>{
          if (j && j.ok){
            if (currentFolder === it.name) currentFolder = j.name;
            loadFolders();
          } else {
            alert(j && j.error ? j.error : 'No se pudo renombrar la carpeta.');
          }
        });
      });

      right.querySelector('.btn-delete').addEventListener('click', (e)=>{
        e.stopPropagation();
        if (!confirm('¿Eliminar la carpeta "'+it.name+'" y todo su contenido?')) return;
        api('delete_folder', { name: it.name }).then(j=>{
          if (j && j.ok){
            if (currentFolder === it.name) currentFolder = null;
            loadFolders();
            grid.innerHTML = ''; emptyVideos.style.display='block';
          } else {
            alert(j && j.error ? j.error : 'No se pudo eliminar la carpeta.');
          }
        });
      });

      li.appendChild(left);
      li.appendChild(right);
      ulFolders.appendChild(li);
    });
  }

  function loadFolders(){
    api('list_folders').then(j=>{
      if (j && j.ok) {
        if (!currentFolder && j.folders && j.folders.length) currentFolder = j.folders[0].name;
        renderFolders(j.folders||[]);
        loadVideos();
      } else {
        ulFolders.innerHTML = '';
        emptyFolders.style.display = 'block';
      }
    });
  }

  // Videos UI
  function renderVideos(items){
    grid.innerHTML = '';
    if (!items || !items.length){ emptyVideos.style.display = 'block'; return; }
    emptyVideos.style.display = 'none';
    items.forEach(v=>{
      const card = document.createElement('div');
      card.className = 'card-vid';
      card.innerHTML = `
        <div class="thumb"><i class="fa-solid fa-circle-play"></i></div>
        <div class="body">
          <div class="name" title="${v.name}">${v.name}</div>
          <div class="meta">${fmtSize(v.size)} · ${fmtDate(v.time)}</div>
        </div>
        <div class="actions">
          <button type="button" class="btn-icon btn-play" title="Reproducir"><i class="fa-solid fa-play"></i></button>
          <button type="button" class="btn-icon btn-rename" title="Renombrar"><i class="fa-solid fa-pen"></i></button>
          <button type="button" class="btn-icon btn-delete" title="Eliminar"><i class="fa-solid fa-trash"></i></button>
        </div>
      `;
      card.querySelector('.btn-play').addEventListener('click', ()=> openPlayer(v.url, v.name));
      card.addEventListener('click', (e)=>{ if (!e.target.closest('.btn-icon')) openPlayer(v.url, v.name); });

      card.querySelector('.btn-rename').addEventListener('click', (e)=>{
        e.stopPropagation();
        const base = stripExt(v.name);
        const ext = getExt(v.name);
        const nuevoBase = prompt('Nuevo nombre del archivo (sin extensión):', base);
        if (!nuevoBase || !nuevoBase.trim()) return;
        const nuevo = nuevoBase.trim() + (ext ? ('.'+ext) : '');
        api('rename_video', { folder: currentFolder, name: v.name, new_name: nuevo }).then(j=>{
          if (j && j.ok) loadVideos();
          else alert(j && j.error ? j.error : 'No se pudo renombrar el video.');
        });
      });

      card.querySelector('.btn-delete').addEventListener('click', (e)=>{
        e.stopPropagation();
        if (!confirm('¿Eliminar el video "'+v.name+'"?')) return;
        api('delete_video', { folder: currentFolder, name: v.name }).then(j=>{
          if (j && j.ok) loadVideos();
          else alert(j && j.error ? j.error : 'No se pudo eliminar el video.');
        });
      });

      grid.appendChild(card);
    });
  }

  function loadVideos(){
    if (!currentFolder){ grid.innerHTML=''; emptyVideos.style.display='block'; return; }
    grid.innerHTML = '<div class="empty">Cargando...</div>';
    api('list_videos', { folder: currentFolder }).then(j=>{
      if (j && j.ok) renderVideos(j.files||[]);
      else { grid.innerHTML=''; emptyVideos.style.display='block'; }
    });
  }

  // Subir
  function upload(files){
    if (!currentFolder){ alert('Primero creá o seleccioná una carpeta.'); return; }
    if (!files || !files.length) return;
    dz.classList.add('drag');
    api('upload_videos', { folder: currentFolder }, files).then(j=>{
      dz.classList.remove('drag');
      if (j && j.ok) loadVideos();
      else alert(j && j.error ? j.error : 'No se pudieron subir algunos videos.');
    }).catch(()=>{ dz.classList.remove('drag'); alert('Error de carga'); });
  }

  // Dropzone
  // El input overlay ya captura el click nativo. Igual dejamos el evento por si el navegador ignora el overlay.
  dz.addEventListener('click', (e)=>{ /* input overlay maneja el click */ });

  input.addEventListener('change', ()=>{ 
    upload(input.files); 
    input.value='';
  });

  ['dragenter','dragover'].forEach(ev=>{
    dz.addEventListener(ev, e=>{ e.preventDefault(); e.stopPropagation(); dz.classList.add('drag'); });
  });
  ['dragleave','drop'].forEach(ev=>{
    dz.addEventListener(ev, e=>{ e.preventDefault(); e.stopPropagation(); dz.classList.remove('drag'); });
  });
  dz.addEventListener('drop', e=>{
    const dt = e.dataTransfer;
    if (dt && dt.files && dt.files.length) upload(dt.files);
  });

  // Nueva carpeta
  btnNewFolder.addEventListener('click', (e)=>{
    e.preventDefault();
    const name = prompt('Nombre de la nueva carpeta:');
    if (!name || !name.trim()) return;
    api('create_folder', { name: name.trim() }).then(j=>{
      if (j && j.ok){
        currentFolder = j.name; // ir directo a la recién creada
        loadFolders();
      } else {
        alert(j && j.error ? j.error : 'No se pudo crear la carpeta.');
      }
    });
  });

  // Refrescar
  btnRefresh.addEventListener('click', ()=> loadVideos());

  // Player
  function openPlayer(url, name){
    lbTitle.textContent = name || '';
    lbVideo.src = url;
    lbDownload.href = url;
    lb.style.display = 'flex';
    lbVideo.play().catch(()=>{ /* autoplay puede fallar */ });
  }
  function closePlayer(){
    lbVideo.pause(); lbVideo.currentTime = 0; lbVideo.src = '';
    lb.style.display = 'none';
  }
  lbClose.addEventListener('click', closePlayer);
  lb.addEventListener('click', (e)=>{ if (e.target === lb) closePlayer(); });
  document.addEventListener('keydown', (e)=>{ if (e.key === 'Escape') closePlayer(); });

  // Init
  loadFolders();
})();
</script>
