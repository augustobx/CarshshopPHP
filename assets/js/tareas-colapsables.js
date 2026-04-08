<script defer>
(function(){
  // Inicializa contenedores con data-tareas-collapse
  function initTareas(container){
    var max = parseInt(container.getAttribute('data-tareas-collapse'), 10);
    if (isNaN(max) || max < 1) max = 5;

    // Acepta .tarea-item o <li> genéricos
    var items = container.querySelectorAll('.tarea-item, li');
    if (items.length <= max) return;

    container.classList.add('is-collapsible');

    // Marcar excedentes como "is-collapsed"
    items.forEach(function(el, i){
      if (i >= max) el.classList.add('is-collapsed');
    });

    // Botón toggle
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'tareas-toggle';
    var restantes = items.length - max;

    function setLabel(expanded){
      btn.innerHTML = expanded
        ? '<i class="fa-solid fa-chevron-up chev"></i> Mostrar menos'
        : '<i class="fa-solid fa-chevron-down chev"></i> Mostrar ' + restantes + ' más';
    }

    setLabel(false);
    btn.addEventListener('click', function(){
      var expanded = container.classList.toggle('is-expanded');
      // mostrar/ocultar colapsados
      container.querySelectorAll('.is-collapsed').forEach(function(el){
        el.style.display = expanded ? '' : 'none';
      });
      setLabel(expanded);
    });

    // Ocultar inicialmente
    container.querySelectorAll('.is-collapsed').forEach(function(el){ el.style.display = 'none'; });
    container.appendChild(btn);
  }

  document.addEventListener('DOMContentLoaded', function(){
    document.querySelectorAll('[data-tareas-collapse]').forEach(initTareas);
  });
})();
</script>
