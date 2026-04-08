/*!
 * Main JS — CRSP (buildUrl helper, sin 'u()' ni '${BASE}')
 * - Todas las llamadas usan buildUrl('…') → URLs correctas
 * - Consignaciones: click -> POST al módulo + actualiza resumen y lista
 * - Tareas: listar / agregar / finalizar (POST)
 * - Gastos: autoconversión ARS↔USD y completa el faltante antes de enviar
 * - Venta: cuotas inteligentes + % de ganancia (select o radios) + totales USD/ARS
 * - JSON robusto
 */
(function () {
  "use strict";
  document.addEventListener("DOMContentLoaded", function () {
    // -------- BASE + helpers --------
    var BASE =
      typeof window !== "undefined" && window.BASE_URL
        ? window.BASE_URL
        : "/crsp/";
    if (!/\/$/.test(BASE)) BASE += "/";

    function buildUrl(path) {
      if (!path) return BASE;
      if (/^https?:\/\//i.test(path)) return path;
      if (path[0] === "/") return path; // ya absoluto del host
      return BASE + path.replace(/^\/+/, "");
    }
    // expone helper por si algo externo lo necesita
    window.buildUrl = buildUrl;

    function parseJsonOrThrow(resp) {
      return resp.text().then(function (txt) {
        try {
          return JSON.parse(txt);
        } catch (e) {
          throw new Error(
            "Respuesta no JSON (" + resp.status + "): " + txt.slice(0, 500)
          );
        }
      });
    }

    function moneyAr(n) {
      try {
        return new Intl.NumberFormat("es-AR", {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        }).format(Number(n || 0));
      } catch (e) {
        return String(n);
      }
    }
    function moneyUsd(n) {
      return (
        "U$S " +
        Number(n || 0).toLocaleString("en-US", {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        })
      );
    }

    // Normalizador viejo (lo dejamos por compatibilidad en algunos flujos)
    function normalizeNumber(v) {
      if (v == null) return "";
      var s = String(v).trim().replace(/\./g, "").replace(",", ".");
      var n = parseFloat(s);
      return isFinite(n) ? n : "";
    }

    // === NUEVO: parseo robusto para cualquier formato (29.500,00 | 29,500.00 | 29500.00) ===
    function toNumberFromAny(x) {
      if (typeof x === "number") return isFinite(x) ? x : 0;
      var s = String(x || "").trim();
      if (!s) return 0;
      s = s.replace(/\s/g, "");

      var lastComma = s.lastIndexOf(",");
      var lastDot = s.lastIndexOf(".");
      if (lastComma > -1 && lastDot > -1) {
        // Decimal = el separador que aparece último
        var dec = lastComma > lastDot ? "," : ".";
        var thou = dec === "," ? "." : ",";
        s = s.replace(new RegExp("\\" + thou, "g"), ""); // borra miles
        s = s.replace(dec, "."); // decimal -> punto
      } else if (lastComma > -1) {
        // Solo coma -> coma es decimal
        s = s.replace(/\./g, ""); // por si hay puntos de miles
        s = s.replace(",", ".");
      } else {
        // Solo punto -> punto es decimal, borra comas de miles
        s = s.replace(/,/g, "");
      }
      var n = parseFloat(s);
      return isFinite(n) ? n : 0;
    }

    // Lee SIEMPRE valor crudo de <input type="number"> sin re-formateos
    function readNum(inp) {
      if (!inp) return 0;
      if (typeof inp.valueAsNumber === "number" && !isNaN(inp.valueAsNumber)) {
        return inp.valueAsNumber; // lo más confiable
      }
      return toNumberFromAny(inp.value);
    }

    function getDolar() {
      if (
        typeof window.COTIZACION_DOLAR === "number" &&
        isFinite(window.COTIZACION_DOLAR) &&
        window.COTIZACION_DOLAR > 0
      ) {
        return window.COTIZACION_DOLAR;
      }
      var el = document.querySelector(
        'input[name="cotizacion_dolar_venta"], input[name="cotizacion_dolar"], input[name*="dolar" i], input[name*="cotiz" i],' +
        "#cotizacion_dolar, #cotizacion, [data-dolar], [data-cotizacion]"
      );
      var raw = el
        ? (
          el.value ||
          el.getAttribute("data-dolar") ||
          el.getAttribute("data-cotizacion") ||
          el.textContent ||
          ""
        ).trim()
        : "";
      raw = raw.replace(/\./g, "").replace(",", "."); // 1.234,56 -> 1234.56
      var v = parseFloat(raw);
      return isFinite(v) && v > 0 ? v : null;
    }

    // -------- Tabs --------
    (function () {
      var links = document.querySelectorAll(".tab-link");
      if (!links.length) return;
      var panes = document.querySelectorAll(".tab-pane");
      links.forEach(function (a) {
        a.addEventListener("click", function () {
          var id = a.getAttribute("data-tab");
          links.forEach(function (x) {
            x.classList.remove("active");
          });
          panes.forEach(function (x) {
            x.classList.remove("active");
          });
          a.classList.add("active");
          var t = document.getElementById(id);
          if (t) t.classList.add("active");
          if (window.location.hash) history.replaceState(null, null, " ");
        });
      });
      if (window.location.hash) {
        var h = window.location.hash.substring(1);
        var l = document.querySelector('.tab-link[data-tab="' + h + '"]');
        if (l) l.click();
      }
    })();

    // -------- Ficha de Vehículo --------
    var formUpdateStatus = document.getElementById("form-update-status");
    var formAgregarTarea = document.getElementById("form-agregar-tarea");
    var listaTareas = document.getElementById("lista-tareas");
    var idVehiculoHidden =
      document.getElementById("id_vehiculo_tarea") ||
      document.getElementById("id_vehiculo");

    // Cambiar estado del vehículo
    if (formUpdateStatus) {
      formUpdateStatus.addEventListener("submit", function (e) {
        e.preventDefault();
        if (!confirm("¿Cambiar el estado del vehículo?")) return;
        var fd = new FormData(formUpdateStatus);
        fetch(buildUrl("modules/vehiculos/vehiculo_actualizar_estado.php"), {
          method: "POST",
          body: fd,
        })
          .then(parseJsonOrThrow)
          .then(function (d) {
            if (d && d.status === "success") {
              alert("Estado actualizado.");
              location.reload();
            } else {
              alert(
                "Error al actualizar: " +
                (d && d.message ? d.message : "Respuesta no válida")
              );
            }
          })
          .catch(function (err) {
            console.error(err);
            alert("No se pudo actualizar: " + err.message);
          });
      });
    }

    // Tareas: listar
    function cargarTareas() {
      if (!listaTareas || !idVehiculoHidden) return;
      var idVeh =
        idVehiculoHidden.value || idVehiculoHidden.getAttribute("value");
      if (!idVeh) return;
      fetch(
        buildUrl(
          "modules/tareas/tarea_listar.php?id_vehiculo=" +
          encodeURIComponent(idVeh)
        )
      )
        .then(parseJsonOrThrow)
        .then(function (arr) {
          listaTareas.innerHTML = "";
          if (!arr || !arr.length) {
            listaTareas.innerHTML = "<p>No hay tareas cargadas.</p>";
            return;
          }
          arr.forEach(function (t) {
            var el = document.createElement("div");
            el.className =
              "task-item" +
              (t.estado_tarea === "Finalizada" ? " completed" : "");
            el.dataset.id = t.id_tarea;

            var gastos = '<div class="gastos-list">';
            var total = 0;
            (t.gastos || []).forEach(function (g) {
              gastos +=
                '<div class="gasto-item d-flex justify-content-between"><span>' +
                (g.descripcion || "") +
                "</span><span><small>ARS " +
                moneyAr(g.monto_ars) +
                (g.monto_usd ? " | USD " + moneyAr(g.monto_usd) : "") +
                "</small></span></div>";
              total += parseFloat(g.monto_ars || 0);
            });
            if (total > 0)
              gastos +=
                '<div class="gasto-total"><strong>Total ARS: ' +
                moneyAr(total) +
                "</strong></div>";
            gastos += "</div>";

            var fg = "";
            if (t.estado_tarea === "Finalizada") {
              fg =
                '<form class="form-agregar-gasto" onsubmit="return false;">' +
                '  <input type="hidden" name="id_tarea" value="' +
                t.id_tarea +
                '">' +
                '  <div class="row g-2">' +
                '    <div class="col"><input class="form-control input-ars" type="number" step="0.01" name="monto_ars" placeholder="ARS"></div>' +
                '    <div class="col"><input class="form-control input-usd" type="number" step="0.01" name="monto_usd" placeholder="USD"></div>' +
                '    <div class="col"><input class="form-control" type="text" name="descripcion" placeholder="Descripción" required></div>' +
                '    <div class="col-auto"><button type="button" class="btn btn-sm btn-primary btn-add-gasto">Agregar</button></div>' +
                "  </div>" +
                "</form>";
            }

            el.innerHTML =
              '<div class="task-header">' +
              '  <button type="button" class="btn btn-sm btn-outline-secondary btn-toggle-status"><i class="fa-solid ' +
              (t.estado_tarea == "Finalizada"
                ? "fa-check-square"
                : "fa-square") +
              '"></i> ' +
              t.estado_tarea +
              "</button>" +
              '  <strong class="ms-2">' +
              (t.titulo || t.descripcion || "") +
              "</strong>" +
              "</div>" +
              '<div class="task-body">' +
              gastos +
              fg +
              "</div>";

            listaTareas.appendChild(el);
          });
        })
        .catch(function (err) {
          console.error("Error al listar tareas:", err);
          listaTareas.innerHTML = "<p>Error al listar tareas.</p>";
        });
    }

    // Tareas: agregar
    if (formAgregarTarea && idVehiculoHidden) {
      formAgregarTarea.addEventListener("submit", function (e) {
        e.preventDefault();
        var fd = new FormData(formAgregarTarea);
        if (fd.get("descripcion_tarea") && !fd.get("descripcion"))
          fd.append("descripcion", fd.get("descripcion_tarea"));
        if (fd.get("descripcion_tarea") && !fd.get("titulo"))
          fd.append("titulo", fd.get("descripcion_tarea"));
        if (!fd.get("id_vehiculo") && idVehiculoHidden.value)
          fd.append("id_vehiculo", idVehiculoHidden.value);
        fetch(buildUrl("modules/tareas/tarea_agregar.php"), {
          method: "POST",
          body: fd,
        })
          .then(parseJsonOrThrow)
          .then(function (d) {
            if (d && d.status === "success") {
              formAgregarTarea.reset();
              cargarTareas();
            } else {
              alert(
                "No se pudo agregar la tarea: " +
                (d && d.message ? d.message : "Respuesta no válida")
              );
            }
          })
          .catch(function (err) {
            console.error(err);
            alert("Error al agregar la tarea: " + err.message);
          });
      });
      cargarTareas();
    }

    // Tareas: finalizar / reabrir (delegado)
    document.addEventListener(
      "click",
      function (e) {
        var btn = e.target.closest(".btn-toggle-status");
        if (!btn || !btn.closest("#lista-tareas")) return;
        e.preventDefault();
        var tareaEl = btn.closest(".task-item");
        var idTarea = tareaEl && tareaEl.dataset.id;
        if (!idTarea) return;
        var current = (btn.textContent || "").trim();
        var nuevo = /Finalizada/i.test(current) ? "Pendiente" : "Finalizada";
        var fd = new FormData();
        fd.append("id_tarea", idTarea);
        fd.append("estado", nuevo);
        fetch(buildUrl("modules/tareas/tarea_actualizar_estado.php"), {
          method: "POST",
          body: fd,
        })
          .then(parseJsonOrThrow)
          .then(function (d) {
            if (d && d.status === "success") cargarTareas();
            else alert("No se pudo actualizar la tarea.");
          })
          .catch(function (err) {
            console.error(err);
            alert("Error al actualizar la tarea: " + err.message);
          });
      },
      true
    );

    // -------- Gastos: autoconversión + envío --------
    document.addEventListener(
      "input",
      function (e) {
        var form = e.target.closest(".form-agregar-gasto");
        if (!form) return;
        var D = getDolar();
        if (!D) return;
        var inArs = form.querySelector(".input-ars");
        var inUsd = form.querySelector(".input-usd");
        if (!inArs || !inUsd) return;

        if (e.target === inArs) {
          var v = normalizeNumber(inArs.value);
          if (v !== "") inUsd.value = (Number(v) / D).toFixed(2);
          else inUsd.value = "";
        } else if (e.target === inUsd) {
          var v2 = normalizeNumber(inUsd.value);
          if (v2 !== "") inArs.value = (Number(v2) * D).toFixed(2);
          else inArs.value = "";
        }
      },
      true
    );

    document.addEventListener(
      "click",
      function (e) {
        var addBtn = e.target.closest(".btn-add-gasto");
        if (!addBtn) return;
        e.preventDefault();
        e.stopPropagation();

        addBtn.setAttribute("type", "button");
        var formG = addBtn.closest(".form-agregar-gasto");
        if (!formG) return;

        var fdg = new FormData(formG);

        var idVehiculoHidden2 =
          document.getElementById("id_vehiculo_tarea") ||
          document.getElementById("id_vehiculo");
        var idVeh =
          (idVehiculoHidden2 &&
            (idVehiculoHidden2.value ||
              idVehiculoHidden2.getAttribute("value"))) ||
          "";
        if (idVeh && !fdg.get("id_vehiculo")) fdg.append("id_vehiculo", idVeh);

        function norm(v) {
          if (v == null) return "";
          var s = String(v).trim().replace(/\./g, "").replace(",", ".");
          var n = parseFloat(s);
          return isFinite(n) ? n : "";
        }
        function getDolarLocal() {
          var el = document.querySelector(
            'input[name="cotizacion_dolar_venta"],#cotizacion_dolar_venta,[data-cotizacion]'
          );
          if (el) {
            var raw = (
              el.value ||
              el.getAttribute("data-cotizacion") ||
              el.textContent ||
              ""
            )
              .trim()
              .replace(/\./g, "")
              .replace(",", ".");
            var v = parseFloat(raw);
            if (isFinite(v) && v > 0) return v;
          }
          if (
            typeof window.COTIZACION_DOLAR === "number" &&
            window.COTIZACION_DOLAR > 0
          )
            return window.COTIZACION_DOLAR;
          return null;
        }
        var D = getDolarLocal();

        var a = norm(fdg.get("monto_ars") || "");
        var u = norm(fdg.get("monto_usd") || "");

        if (D && a === "" && u !== "") a = (Number(u) * D).toFixed(2);
        if (D && u === "" && a !== "") u = (Number(a) / D).toFixed(2);

        if (a === "" && u === "") {
          alert("Completá ARS o USD.");
          return;
        }

        fdg.set("monto_ars", a === "" ? 0 : a);
        fdg.set("monto_usd", u === "" ? 0 : u);

        var desc = fdg.get("descripcion") || fdg.get("descripcion_tarea") || "";
        if (!fdg.get("descripcion_gasto") && desc) {
          fdg.set("descripcion_gasto", desc);
        }

        if (!fdg.get("monto_gasto_ars"))
          fdg.append("monto_gasto_ars", fdg.get("monto_ars"));
        if (!fdg.get("monto_gasto_usd"))
          fdg.append("monto_gasto_usd", fdg.get("monto_usd"));

        fetch(buildUrl("gasto_agregar.php"), { method: "POST", body: fdg })
          .then(function (r) {
            return r.text();
          })
          .then(function (txt) {
            try {
              return JSON.parse(txt);
            } catch (e) {
              throw new Error("Respuesta no JSON: " + txt.slice(0, 400));
            }
          })
          .then(function (d) {
            if (d && d.status === "success") {
              var aInp = formG.querySelector('input[name="monto_ars"]');
              var uInp = formG.querySelector('input[name="monto_usd"]');
              var des = formG.querySelector(
                'input[name="descripcion"], textarea[name="descripcion"]'
              );
              if (aInp) aInp.value = "";
              if (uInp) uInp.value = "";
              if (des) des.value = "";
              if (typeof cargarTareas === "function") cargarTareas();
            } else {
              alert(
                d && d.message ? d.message : "No se pudo agregar el gasto."
              );
            }
          })
          .catch(function (err) {
            console.error(err);
            alert("Error al agregar el gasto: " + err.message);
          });
      },
      true
    );

    // -------- CONSIGNACIONES: agregar pago + listar (delegado + resumen en vivo) --------
    function _listarPagosConsignacion(id, listEl) {
      if (!id || !listEl) return;
      fetch(
        buildUrl(
          "modules/consignaciones/consignacion_pagos_listar.php?id_consignacion=" +
          encodeURIComponent(id)
        )
      )
        .then(function (r) {
          return r.text();
        })
        .then(function (txt) {
          try {
            return JSON.parse(txt);
          } catch (e) {
            throw new Error("Respuesta no JSON: " + txt.slice(0, 300));
          }
        })
        .then(function (d) {
          listEl.innerHTML = "";
          if (
            d &&
            d.status === "success" &&
            Array.isArray(d.pagos) &&
            d.pagos.length
          ) {
            d.pagos.forEach(function (p) {
              var div = document.createElement("div");
              div.className = "gasto-item d-flex justify-content-between";
              var f = p.fecha_pago
                ? new Date(p.fecha_pago).toLocaleDateString("es-AR")
                : "";
              var monto = Number(p.monto_pago_usd || 0);
              div.innerHTML =
                "<span>" +
                f +
                (p.comentario ? " - " + p.comentario : "") +
                "</span><span>" +
                moneyUsd(monto) +
                "</span>";
              listEl.appendChild(div);
            });
          } else {
            listEl.innerHTML = "<p>Sin pagos registrados.</p>";
          }
        })
        .catch(function (err) {
          console.error("Error listando pagos consignación:", err);
          listEl.innerHTML = "<p>Error al cargar pagos.</p>";
        });
    }

    function _actualizarResumenConsignacion(id, deltaPagoUSD) {
      var precioEl = document.getElementById("precio-consignacion-" + id);
      var totalEl = document.getElementById("total-pagado-" + id);
      var saldoEl = document.getElementById("saldo-consignacion-" + id);
      if (!precioEl || !totalEl || !saldoEl) return;

      var precio = parseFloat(precioEl.dataset.precio || "");
      if (!isFinite(precio)) {
        precio = parseFloat(
          (precioEl.textContent || "")
            .replace(/[^\d.,-]/g, "")
            .replace(/,/g, "")
        );
      }
      var total = parseFloat(totalEl.dataset.total || "");
      if (!isFinite(total)) {
        total = parseFloat(
          (totalEl.textContent || "").replace(/[^\d.,-]/g, "").replace(/,/g, "")
        );
      }
      if (!isFinite(total)) total = 0;

      total = total + Number(deltaPagoUSD || 0);
      var saldo = precio - total;

      totalEl.dataset.total = total.toFixed(2);
      saldoEl.dataset.saldo = saldo.toFixed(2);

      totalEl.textContent = moneyUsd(total);
      saldoEl.textContent = moneyUsd(saldo);
      saldoEl.style.color = saldo > 0 ? "#c0392b" : "#27ae60";
    }

    function _initListasConsignacion() {
      document
        .querySelectorAll('[id^="pagos-consignacion-"]')
        .forEach(function (list) {
          var m = list.id.match(/^pagos-consignacion-(\d+)$/);
          var id = m ? m[1] : null;
          if (id) _listarPagosConsignacion(id, list);
        });
    }
    _initListasConsignacion();
    window.addEventListener("load", _initListasConsignacion);

    document.addEventListener(
      "click",
      function (e) {
        var btn = e.target.closest(".btn-agregar-pago");
        if (!btn) return;

        e.preventDefault();
        e.stopPropagation();
        btn.setAttribute("type", "button");

        var card =
          btn.closest("[data-consignacion]") ||
          btn.closest(".payment-section") ||
          document;
        var id =
          (card && card.getAttribute("data-consignacion")) ||
          (btn.closest("form") &&
            btn
              .closest("form")
              .querySelector('input[name="id_consignacion"]') &&
            btn.closest("form").querySelector('input[name="id_consignacion"]')
              .value) ||
          null;
        if (!id) {
          var listNear =
            card.querySelector('[id^="pagos-consignacion-"]') ||
            document.querySelector('[id^="pagos-consignacion-"]');
          if (listNear) {
            var m = listNear.id.match(/^pagos-consignacion-(\d+)$/);
            if (m) id = m[1];
          }
        }
        if (!id) {
          alert("No se encontró el ID de consignación.");
          return;
        }

        var form = btn.closest("form") || card;
        var montoInput =
          (form &&
            (form.querySelector(".input-monto-pago") ||
              form.querySelector('input[name="monto_pago_usd"]') ||
              form.querySelector("#monto_pago_usd"))) ||
          null;
        var comentInput =
          (form &&
            (form.querySelector(".input-comentario-pago") ||
              form.querySelector('input[name="comentario"]') ||
              form.querySelector("#comentario_pago"))) ||
          null;

        var monto = readNum(montoInput);
        if (!isFinite(monto) || monto <= 0) {
          alert("Monto inválido.");
          if (montoInput) montoInput.focus();
          return;
        }
        var comentario = comentInput ? comentInput.value || "" : "";

        var fd = new FormData();
        fd.append("id_consignacion", id);
        fd.append("monto_pago_usd", monto.toFixed(2));
        fd.append("comentario", comentario);

        fetch(
          buildUrl("modules/consignaciones/consignacion_agregar_pago.php"),
          {
            method: "POST",
            body: fd,
          }
        )
          .then(function (r) {
            return r.text();
          })
          .then(function (txt) {
            try {
              return JSON.parse(txt);
            } catch (e) {
              throw new Error("Respuesta no JSON: " + txt.slice(0, 300));
            }
          })
          .then(function (d) {
            if (d && d.status === "success") {
              if (montoInput) montoInput.value = "";
              if (comentInput) comentInput.value = "";
              var list = document.getElementById("pagos-consignacion-" + id);
              if (list) _listarPagosConsignacion(id, list);
              _actualizarResumenConsignacion(id, monto);
            } else {
              alert(
                d && d.message ? d.message : "No se pudo registrar el pago."
              );
            }
          })
          .catch(function (err) {
            console.error("Error al registrar pago:", err);
            alert("Error al registrar pago: " + err.message);
          });
      },
      true
    );

    // -------- Documentos de Cliente --------
    (function () {
      var form = document.getElementById("form-upload-documento");
      if (!form) return;
      var lista = document.getElementById("lista-documentos");
      var idCliente = form.querySelector('input[name="id_cliente"]');

      function cargarDocs() {
        if (!idCliente) return;
        fetch(
          buildUrl(
            "modules/clientes/cliente_documento_listar.php?id_cliente=" +
            encodeURIComponent(idCliente.value)
          )
        )
          .then(parseJsonOrThrow)
          .then(function (items) {
            lista.innerHTML = "";
            if (Array.isArray(items) && items.length) {
              items.forEach(function (doc) {
                var a = document.createElement("a");
                var path = (doc.path_archivo || "").replace(/^\/+/, "");
                a.href = buildUrl(
                  path.startsWith("uploads/") ? path : "uploads/" + path
                );
                a.target = "_blank";
                a.className = "doc-item";
                a.innerHTML =
                  '<i class="fa-regular fa-file-lines"></i> ' +
                  (doc.nombre_original || "Documento");
                lista.appendChild(a);
              });
            } else {
              lista.innerHTML = "<p>Sin documentos.</p>";
            }
          })
          .catch(function (err) {
            console.error("Error al listar documentos:", err);
            lista.innerHTML = "<p>Error al listar documentos.</p>";
          });
      }
      cargarDocs();

      var btn = document.getElementById("btn-subir-documento");
      if (btn) {
        btn.addEventListener("click", function (e) {
          e.preventDefault();
          var fd = new FormData(form);
          fetch(buildUrl("modules/clientes/cliente_documento_subir.php"), {
            method: "POST",
            body: fd,
          })
            .then(parseJsonOrThrow)
            .then(function (d) {
              if (d && d.status === "success") {
                form.reset();
                cargarDocs();
              } else {
                alert("No se pudo subir el documento.");
              }
            })
            .catch(function (err) {
              console.error(err);
              alert("Error al subir documento: " + err.message);
            });
        });
      }
    })();

    // ======================= VENTA (Cuotas inteligentes + % Ganancia) =======================
    (function () {
      var formVenta = document.getElementById("form-venta");
      if (!formVenta) return;

      function q1(arr) {
        for (var i = 0; i < arr.length; i++) {
          var el = document.querySelector(arr[i]);
          if (el) return el;
        }
        return null;
      }
      function moneyARS(n) {
        return (
          "$ " +
          new Intl.NumberFormat("es-AR", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
          }).format(Number(n || 0))
        );
      }
      function getDolarVenta() {
        var el = q1([
          'input[name="cotizacion_dolar_venta"]',
          "#cotizacion_dolar_venta",
          "[data-cotizacion]",
        ]);
        if (el) {
          var raw = (
            el.value ||
            el.getAttribute("data-cotizacion") ||
            el.textContent ||
            ""
          )
            .trim()
            .replace(/\./g, "")
            .replace(",", ".");
          var v = parseFloat(raw);
          if (isFinite(v) && v > 0) return v;
        }
        if (
          typeof window.COTIZACION_DOLAR === "number" &&
          window.COTIZACION_DOLAR > 0
        )
          return window.COTIZACION_DOLAR;
        return 0;
      }

      // -------- elementos base --------
      var buscarVehiculoInput = q1([
        "#buscar_vehiculo",
        '[name="buscar_vehiculo"]',
      ]);
      var vehiculoResults = q1(["#vehiculo-results"]);
      var idVehiculoInput = q1(["#id_vehiculo", '[name="id_vehiculo"]']);
      var buscarClienteInput = q1([
        "#buscar_cliente",
        '[name="buscar_cliente"]',
      ]);
      var clienteResults = q1(["#cliente-results"]);
      var idClienteInput = q1(["#id_cliente", '[name="id_cliente"]']);

      // ACTUALIZADO: Usar precio_lista_ars (nuevo) en vez de USD (legacy)
      var precioListaInput = q1([
        "#precio_lista_ars",
        '[name="precio_lista_ars"]',
        "#precio_lista_usd",  // fallback legacy
        '[name="precio_lista_usd"]',
      ]);
      var descuentoInput = q1(["#descuento_ars", "#descuento_usd", '[name="descuento_usd"]']);
      var anticipoInput = q1(["#anticipo_ars", "#anticipo_usd", '[name="anticipo_usd"]']);
      var saldoFinanciarInput = q1([
        "#saldo_financiar_usd",
        '[name="saldo_financiar_usd"]',
      ]);
      var valorCuotaInput = q1([
        "#valor_cuota_usd",
        '[name="valor_cuota_usd"]',
      ]);

      var summaryVehiculo = q1(["#summary-vehiculo"]);
      var summaryCliente = q1(["#summary-cliente"]);
      var summaryPrecioFinalUSD = q1(["#summary_precio_final_usd"]);
      var summaryPrecioFinalARS = q1(["#summary_precio_final_ars"]);
      var hiddenPrecioFinalUSD = q1([
        "#precio_final_usd",
        '[name="precio_final_usd"]',
      ]);

      // Variable global para tracking de costo del vehículo
      var vehiculoCostoTotal = 0;

      // cuotas (detecta NUEVO y VIEJO markup)
      var formaPagoRadios = formVenta.querySelectorAll(
        'input[name="forma_pago"]'
      );
      var formaPagoSelect = q1(["#forma_pago", 'select[name="forma_pago"]']);
      var cuotasBox = q1([
        "#cuotas-box",
        "#campos-cuotas",
        ".cuotas-box",
        "[data-cuotas-box]",
      ]);
      var cantidadCuotasInput = q1([
        "#cantidad_cuotas",
        '[name="cantidad_cuotas"]',
      ]);
      var tnaMensualInput = q1(["#tna_mensual", '[name="tna_mensual"]']);
      var tnaAnualInput = q1(["#tna_anual", '[name="tna_anual"]']);
      var interesMensualInput = q1([
        "#interes_mensual",
        '[name="interes_mensual"]',
      ]);
      // % Ganancia
      var gananciaPctInput = q1([
        "#ganancia_porcentaje",
        '[name="ganancia_porcentaje"]',
        "#ganancia_extra",
      ]);

      // salidas cuotas USD/ARS
      var outCuotaUSD = q1(["#summary_cuota_mensual_usd"]);
      var outTotalUSD = q1(["#summary_total_a_pagar_usd"]);
      var outInteresUSD = q1(["#summary_total_intereses_usd"]);
      var outCuotaARS = q1(["#summary_cuota_mensual_ars"]);
      var outTotalARS = q1(["#summary_total_a_pagar_ars"]);
      var outInteresARS = q1(["#summary_total_intereses_ars"]);
      // salidas ganancia
      var outGananciaUSD = q1(["#summary_ganancia_usd"]);
      var outGananciaARS = q1(["#summary_ganancia_ars"]);

      // -------- búsquedas --------
      function setupSearch(input, resultsContainer, endpoint, render) {
        if (!input || !resultsContainer) return;
        var timer = null;
        var currentRequest = null;

        input.addEventListener("input", function () {
          var q = (input.value || "").trim();
          clearTimeout(timer);

          if (q.length < 2) {
            resultsContainer.style.display = "none";
            resultsContainer.innerHTML = "";
            return;
          }

          // Mostrar estado de carga
          resultsContainer.innerHTML = '<div class="search-loading">🔍 Buscando...</div>';
          resultsContainer.style.display = "block";

          timer = setTimeout(function () {
            // Cancelar request anterior si existe
            if (currentRequest) {
              currentRequest.abort();
            }

            currentRequest = new XMLHttpRequest();
            currentRequest.open('GET', buildUrl(endpoint + "?q=" + encodeURIComponent(q)), true);

            currentRequest.onload = function () {
              if (this.status >= 200 && this.status < 400) {
                try {
                  var data = JSON.parse(this.responseText);
                  var items = data.results || data;

                  resultsContainer.innerHTML = "";

                  if (Array.isArray(items) && items.length) {
                    resultsContainer.style.display = "block";
                    items.forEach(function (item) {
                      var div = document.createElement("div");
                      div.className = "result-item";
                      render(div, item);
                      resultsContainer.appendChild(div);
                    });
                  } else {
                    resultsContainer.innerHTML =
                      '<div class="search-empty">' +
                      '  <i class="fa-solid fa-search"></i>' +
                      '  <p>No se encontraron resultados para "' + q + '"</p>' +
                      '</div>';
                  }
                } catch (e) {
                  console.error('Error parsing search results:', e);
                  resultsContainer.innerHTML = '<div class="search-error">Error al procesar resultados</div>';
                }
              } else {
                resultsContainer.innerHTML = '<div class="search-error">Error en la búsqueda. Intenta de nuevo.</div>';
              }
            };

            currentRequest.onerror = function () {
              resultsContainer.innerHTML = '<div class="search-error">Error de conexión. Verifica tu internet.</div>';
            };

            currentRequest.send();
          }, 300);
        });

        document.addEventListener("click", function (e) {
          if (e.target !== input && !resultsContainer.contains(e.target)) {
            resultsContainer.style.display = "none";
          }
        });
      }

      // Inicializar búsqueda de VEHÍCULOS con cards profesionales
      setupSearch(
        buscarVehiculoInput,
        vehiculoResults,
        "modules/vehiculos/vehiculo_buscar.php",
        function (div, item) {
          // Card profesional con desglose completo
          div.className = "vehicle-search-result";

          var precioCompraArs = item.precio_compra_ars || 0;
          var gastosArs = item.total_gastos_ars || 0;
          var costoTotalArs = item.costo_total_ars || (precioCompraArs + gastosArs);
          var costoTotalUsd = item.costo_total_usd || 0;

          // Badge de estado
          var estadoBadge = '';
          var estadoClass = 'disponible';
          if (item.estado) {
            if (item.estado === 'Vendido') estadoClass = 'vendido';
            else if (item.estado === 'Consignado') estadoClass = 'consignado';
            estadoBadge = '<span class="estado-badge ' + estadoClass + '">' + item.estado + '</span>';
          }

          div.innerHTML =
            '<div class="vehicle-card-header">' +
            '  <div class="vehicle-title">' +
            '    <i class="fa-solid fa-car"></i>' +
            '    <h4>' + (item.marca || "") + " " + (item.modelo || "") + '</h4>' +
            '  </div>' +
            '  <div class="vehicle-meta">' +
            '    <span class="vehicle-year">' + (item.anio || "") + '</span>' +
            '    <span class="vehicle-plate">' + (item.patente || "S/P") + '</span>' +
            estadoBadge +
            '  </div>' +
            '</div>' +
            '<div class="vehicle-card-body">' +
            '  <div class="cost-breakdown-detailed">' +
            '    <div class="cost-row">' +
            '      <span class="cost-label">Precio Compra:</span>' +
            '      <span class="cost-value">' + moneyARS(precioCompraArs) + '</span>' +
            '    </div>' +
            '    <div class="cost-row secondary">' +
            '      <span class="cost-label">+ Gastos:</span>' +
            '      <span class="cost-value">' + moneyARS(gastosArs) + '</span>' +
            '    </div>' +
            '    <div class="cost-row total">' +
            '      <span class="cost-label"><strong>Costo Total:</strong></span>' +
            '      <span class="cost-value"><strong>' + moneyARS(costoTotalArs) + '</strong></span>' +
            '    </div>' +
            '    <div class="cost-row usd-ref">' +
            '      <span class="cost-label"></span>' +
            '      <span class="cost-value">≈ ' + moneyUsd(costoTotalUsd) + '</span>' +
            '    </div>' +
            '  </div>' +
            '</div>';

          div.addEventListener("click", function () {
            if (buscarVehiculoInput)
              buscarVehiculoInput.value = (item.marca || "") + " " + (item.modelo || "") + " (" + (item.anio || "") + ")";
            if (idVehiculoInput) idVehiculoInput.value = item.id_vehiculo;

            // Actualizar resumen con más detalle
            if (summaryVehiculo) {
              summaryVehiculo.className = "summary-section selected-vehicle";
              summaryVehiculo.innerHTML =
                '<div class="summary-header">' +
                '  <h4><i class="fa-solid fa-car"></i> Vehículo Seleccionado</h4>' +
                '  <span class="selected-badge"><i class="fa-solid fa-check"></i> Confirmado</span>' +
                '</div>' +
                '<div class="summary-content">' +
                '  <p class="vehicle-name"><strong>' + (item.marca || "") + " " + (item.modelo || "") + " " + (item.anio || "") + '</strong></p>' +
                '  <p class="vehicle-details">Patente: ' + (item.patente || "S/P") + '</p>' +
                '  <div class="cost-summary">' +
                '    <div class="cost-item">' +
                '      <span>Compra:</span><strong>' + moneyARS(precioCompraArs) + '</strong>' +
                '    </div>' +
                '    <div class="cost-item secondary">' +
                '      <span>Gastos:</span><strong>' + moneyARS(gastosArs) + '</strong>' +
                '    </div>' +
                '    <div class="cost-item total">' +
                '      <span>Total:</span><strong>' + moneyARS(costoTotalArs) + '</strong>' +
                '    </div>' +
                '    <div class="cost-item usd">' +
                '      <span></span><span>≈ ' + moneyUsd(costoTotalUsd) + '</span>' +
                '    </div>' +
                '  </div>' +
                '</div>';
            }

            // Usar costo_total_ars como precio base
            if (precioListaInput) {
              var costo = costoTotalArs;
              vehiculoCostoTotal = costo; // Guardar para calcular margen
              window.vehiculoCostoTotal = costo; // Exponer globalmente
              precioListaInput.value = toNumberFromAny(costo).toFixed(2);
            }

            // Seña activa: informar al formulario de venta
            if (typeof window.setSeniaActiva === 'function') {
              if (item.tiene_senia) {
                window.setSeniaActiva(
                  parseFloat(item.senia_ars) || 0,
                  parseFloat(item.senia_usd) || 0
                );
              } else {
                window.setSeniaActiva(0, 0);
              }
            }

            vehiculoResults.style.display = "none";
            updateCalculations();
          });
        }
      );

      // Inicializar búsqueda de CLIENTES
      setupSearch(
        buscarClienteInput,
        clienteResults,
        "modules/clientes/cliente_buscar.php",
        function (div, item) {
          div.className = "client-search-result";

          div.innerHTML =
            '<div class="client-card-header">' +
            '  <div class="client-icon">' +
            '    <i class="fa-solid fa-user"></i>' +
            '  </div>' +
            '  <div class="client-info-main">' +
            '    <h4>' + (item.nombre_completo || "") + '</h4>' +
            '    <div class="client-meta">' +
            '      <span><i class="fa-solid fa-id-card"></i> DNI: ' + (item.dni || "N/A") + '</span>' +
            (item.telefono ? '      <span><i class="fa-solid fa-phone"></i> ' + item.telefono + '</span>' : '') +
            (item.email ? '      <span><i class="fa-solid fa-envelope"></i> ' + item.email + '</span>' : '') +
            '    </div>' +
            '  </div>' +
            '</div>';

          div.addEventListener("click", function () {
            if (buscarClienteInput) buscarClienteInput.value = item.nombre_completo || "";
            if (idClienteInput) idClienteInput.value = item.id_cliente;

            if (summaryCliente) {
              summaryCliente.className = "summary-section selected-client";
              summaryCliente.innerHTML =
                '<div class="summary-header">' +
                '  <h4><i class="fa-solid fa-user"></i> Cliente Seleccionado</h4>' +
                '  <span class="selected-badge"><i class="fa-solid fa-check"></i> Confirmado</span>' +
                '</div>' +
                '<div class="summary-content">' +
                '  <p class="client-name"><strong>' + (item.nombre_completo || "") + '</strong></p>' +
                '  <p class="client-details">' +
                '    <i class="fa-solid fa-id-card"></i> DNI: ' + (item.dni || "N/A") +
                (item.telefono ? '<br><i class="fa-solid fa-phone"></i> ' + item.telefono : '') +
                '  </p>' +
                '</div>';
            }
            clienteResults.style.display = "none";
          });
        }
      );

      // -------- cálculos base --------
      function updateCalculations() {
        var lista = readNum(precioListaInput);
        var desc = readNum(descuentoInput);
        var anticipo = readNum(anticipoInput);

        var saldo = Math.max(0, lista - desc - anticipo);
        if (saldoFinanciarInput) saldoFinanciarInput.value = saldo.toFixed(2);
        var saldoHidden = document.getElementById("saldo_financiar_usd_hidden");
        if (saldoHidden) saldoHidden.value = saldo.toFixed(2);

        // Calcular precio final
        var finalARS = Math.max(0, lista - desc);
        var cotiz = getDolarVenta();
        var finalUSD = cotiz > 0 ? finalARS / cotiz : 0;

        // Actualizar resumen
        if (summaryPrecioFinalARS)
          summaryPrecioFinalARS.textContent = moneyARS(finalARS);
        if (summaryPrecioFinalUSD)
          summaryPrecioFinalUSD.textContent = moneyUsd(finalUSD);
        if (hiddenPrecioFinalUSD)
          hiddenPrecioFinalUSD.value = finalUSD.toFixed(2);

        // Actualizar referencia USD debajo del campo precio lista
        var precioListaUsdRef = document.getElementById("precio_lista_usd_ref");
        if (precioListaUsdRef && cotiz > 0) {
          var listaUSD = lista / cotiz;
          precioListaUsdRef.textContent = moneyUsd(listaUSD);
        }

        // Actualizar referencia USD debajo de descuento
        var descuentoUsdRef = document.getElementById("descuento_usd_ref");
        if (descuentoUsdRef && cotiz > 0) {
          var descUSD = desc / cotiz;
          descuentoUsdRef.textContent = moneyUsd(descUSD);
        }

        // Actualizar referencia USD debajo de anticipo
        var anticipoUsdRef = document.getElementById("anticipo_usd_ref");
        if (anticipoUsdRef && cotiz > 0) {
          var antUSD = anticipo / cotiz;
          anticipoUsdRef.textContent = moneyUsd(antUSD);
        }

        // -------- INDICADOR DE MARGEN EN TIEMPO REAL --------
        updateMarginIndicator(lista, vehiculoCostoTotal);

        updateCuotas(); // recalcular si corresponde
      }

      // Función para actualizar indicador de margen
      function updateMarginIndicator(precioVenta, costoBase) {
        var marginContainer = document.getElementById("margin-indicator");

        // Si no existe el contenedor, crearlo en el resumen
        if (!marginContainer && summaryPrecioFinalARS && summaryPrecioFinalARS.parentElement) {
          marginContainer = document.createElement("div");
          marginContainer.id = "margin-indicator";
          marginContainer.className = "margin-indicator-box";
          summaryPrecioFinalARS.parentElement.appendChild(marginContainer);
        }

        if (!marginContainer || costoBase <= 0) {
          if (marginContainer) marginContainer.style.display = "none";
          return;
        }

        marginContainer.style.display = "block";

        var ganancia = precioVenta - costoBase;
        var margenPct = costoBase > 0 ? (ganancia / costoBase) * 100 : 0;

        // Determinar clase CSS según margen
        var className = "margin-indicator-box ";
        var emoji = "";
        var mensaje = "";

        if (margenPct < 0) {
          className += "loss";
          emoji = "📉";
          mensaje = "PÉRDIDA";
        } else if (margenPct < 5) {
          className += "warning";
          emoji = "⚠️";
          mensaje = "Margen Bajo";
        } else if (margenPct < 15) {
          className += "ok";
          emoji = "✅";
          mensaje = "Margen Aceptable";
        } else {
          className += "good";
          emoji = "🎯";
          mensaje = "Excelente Margen";
        }

        marginContainer.className = className;
        marginContainer.innerHTML =
          '<div class="margin-header">' +
          '  <span class="margin-emoji">' + emoji + '</span>' +
          '  <span class="margin-label">' + mensaje + '</span>' +
          '</div>' +
          '<div class="margin-body">' +
          '  <div class="margin-row">' +
          '    <span>Costo Base:</span>' +
          '    <strong>' + moneyARS(costoBase) + '</strong>' +
          '  </div>' +
          '  <div class="margin-row">' +
          '    <span>Precio Venta:</span>' +
          '    <strong>' + moneyARS(precioVenta) + '</strong>' +
          '  </div>' +
          '  <div class="margin-row total">' +
          '    <span>Ganancia:</span>' +
          '    <strong class="margin-value">' + moneyARS(ganancia) + '</strong>' +
          '  </div>' +
          '  <div class="margin-percent">' +
          '    <span class="percent-value">' + margenPct.toFixed(1) + '%</span>' +
          '  </div>' +
          '</div>';
      }

      function isCuotas() {
        // select
        if (formaPagoSelect && /cuotas/i.test(formaPagoSelect.value || ""))
          return true;
        // radios
        if (formaPagoRadios && formaPagoRadios.length) {
          for (var i = 0; i < formaPagoRadios.length; i++) {
            if (
              formaPagoRadios[i].checked &&
              /cuotas/i.test(formaPagoRadios[i].value)
            )
              return true;
          }
        }
        // fallback: caja visible
        return !!(
          cuotasBox &&
          (cuotasBox.offsetParent !== null ||
            cuotasBox.style.display !== "none")
        );
      }

      function toggleCuotasUI() {
        var activo = isCuotas();
        if (cuotasBox) cuotasBox.style.display = activo ? "" : "none";
        if (cantidadCuotasInput) {
          if (activo) cantidadCuotasInput.setAttribute("required", "required");
          else cantidadCuotasInput.removeAttribute("required");
        }
        updateCuotas();
      }

      // -------- cuotas inteligentes + ganancia --------
      function updateCuotas() {
        if (!isCuotas()) {
          return;
        }

        // saldo base (sin ganancia)
        var Pbase = readNum(saldoFinanciarInput);
        if (Pbase <= 0) {
          var lista = readNum(precioListaInput);
          var desc = readNum(descuentoInput);
          var anticipo = readNum(anticipoInput);
          Pbase = Math.max(0, lista - desc - anticipo);
          if (saldoFinanciarInput) saldoFinanciarInput.value = Pbase.toFixed(2);
        }

        var n = Math.max(1, Math.round(readNum(cantidadCuotasInput)) || 1);

        // tasas
        var r = 0;
        var tnaMensual = readNum(tnaMensualInput); // %
        var tnaAnual = readNum(tnaAnualInput); // %
        var iMensual = readNum(interesMensualInput); // %
        if (tnaMensual > 0) r = tnaMensual / 100;
        else if (tnaAnual > 0) r = tnaAnual / 12 / 100;
        else if (iMensual > 0) r = iMensual / 100;

        // ganancia
        var gPct = readNum(gananciaPctInput); // %
        var gananciaUSD = 0;
        if (gPct > 0) gananciaUSD = Pbase * (gPct / 100);

        // principal financiado final
        var Pfin = Pbase + gananciaUSD;

        // PMT
        var cuota = 0;
        if (r > 0) {
          var denom = 1 - Math.pow(1 + r, -n);
          cuota = denom > 0 ? (Pfin * r) / denom : Pfin / n;
        } else {
          cuota = Pfin / n;
        }
        var total = cuota * n;
        var intereses = Math.max(0, total - Pfin); // intereses puros (ganancia separada)

        // escribir salidas USD
        if (outCuotaUSD) outCuotaUSD.textContent = moneyUsd(cuota);
        if (outTotalUSD) outTotalUSD.textContent = moneyUsd(total);
        if (outInteresUSD) outInteresUSD.textContent = moneyUsd(intereses);
        if (outGananciaUSD) outGananciaUSD.textContent = moneyUsd(gananciaUSD);

        // valores de formulario para backend
        if (valorCuotaInput) valorCuotaInput.value = cuota.toFixed(2);
        if (saldoFinanciarInput && !saldoFinanciarInput.readOnly)
          saldoFinanciarInput.value = Pbase.toFixed(2); // mantener saldo base

        // ARS
        var D = getDolarVenta();
        if (D > 0) {
          if (outCuotaARS) outCuotaARS.textContent = moneyARS(cuota * D);
          if (outTotalARS) outTotalARS.textContent = moneyARS(total * D);
          if (outInteresARS)
            outInteresARS.textContent = moneyARS(intereses * D);
          if (outGananciaARS)
            outGananciaARS.textContent = moneyARS(gananciaUSD * D);
        }
      }

      // listeners
      [
        precioListaInput,
        descuentoInput,
        anticipoInput,
        saldoFinanciarInput,
        cantidadCuotasInput,
        tnaMensualInput,
        tnaAnualInput,
        interesMensualInput,
        gananciaPctInput,
      ].forEach(function (inp) {
        if (inp)
          inp.addEventListener("input", function () {
            updateCalculations();
          });
      });

      if (formaPagoRadios && formaPagoRadios.length) {
        formaPagoRadios.forEach(function (r) {
          r.addEventListener("change", toggleCuotasUI);
        });
      }
      if (formaPagoSelect) {
        formaPagoSelect.addEventListener("change", toggleCuotasUI);
      }

      // init
      toggleCuotasUI();
      updateCalculations();
    })();
  }); // DOMContentLoaded
  /* preferir COTIZACION_DOLAR global si existe, sin romper getDolar() existente */
  ; (function () {
    try {
      var original = (typeof window.getDolar === 'function') ? window.getDolar : null;
      window.getDolar = function () {
        var v = (typeof window.COTIZACION_DOLAR !== 'undefined') ? Number(window.COTIZACION_DOLAR) : NaN;
        if (isFinite(v) && v > 0) return v;
        if (original) return original.apply(this, arguments);
        return 0;
      };
    } catch (e) { }
  })();

})(); // IIFE


