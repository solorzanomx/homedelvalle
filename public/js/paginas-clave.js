/*
 * ✂️ Solo las páginas clave (2026-12-30, docs/funcionalidades/documentos-y-revision.md).
 * Al elegir un PDF largo o pesado en cualquier campo de archivo del CRM, el NAVEGADOR muestra sus páginas, la persona
 * marca las que importan y se arma un PDF nuevo y ligero solo con ellas (130 dpi, JPEG). El archivo completo NUNCA se
 * sube al sistema. El servidor acepta hasta 10 MB por archivo: arriba de eso, recortar es obligatorio.
 * Para que un campo no lo use: data-sin-paginas-clave.
 */
(function () {
    'use strict';
    var MAX_MB = 10;            // límite del servidor (SubirVarios: max 10240 KB)
    var SUGERIR_MB = 6;
    var SUGERIR_PAGINAS = 10;
    // Copias locales (pdf.js 3.11.174 y jsPDF 2.5.1, licencias en su carpeta): el worker de pdf.js no arranca desde otro dominio
    var PDFJS = '/vendor/pdfjs/pdf.min.js';
    var WORKER = '/vendor/pdfjs/pdf.worker.min.js';
    var JSPDF = '/vendor/jspdf/jspdf.umd.min.js';

    var cargado = {};
    function cargar(src) {
        if (!cargado[src]) {
            cargado[src] = new Promise(function (ok, mal) {
                var s = document.createElement('script');
                s.src = src; s.onload = ok; s.onerror = function () { mal(new Error('No se pudo cargar ' + src)); };
                document.head.appendChild(s);
            });
        }
        return cargado[src];
    }
    function libs() {
        return Promise.all([cargar(PDFJS), cargar(JSPDF)]).then(function () {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = WORKER;
        });
    }
    function mb(b) { return (b / 1048576).toFixed(1) + ' MB'; }
    function esPdf(f) { return f && (f.type === 'application/pdf' || /\.pdf$/i.test(f.name)); }

    function el(tag, css, html) { var e = document.createElement(tag); if (css) e.style.cssText = css; if (html != null) e.innerHTML = html; return e; }

    /** Abre el selector para un PDF. Resuelve con el File nuevo, el original (subir completo) o null (cancelar). */
    function elegir(file, pdf) {
        return new Promise(function (resolve) {
            var grande = file.size > MAX_MB * 1048576;
            var fondo = el('div', 'position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:99999;display:flex;align-items:center;justify-content:center;padding:1rem;');
            var caja = el('div', 'background:#fff;border-radius:14px;max-width:980px;width:100%;max-height:92vh;display:flex;flex-direction:column;box-shadow:0 20px 50px rgba(0,0,0,.25);font-family:inherit;');
            var cab = el('div', 'padding:1rem 1.25rem;border-bottom:1px solid #e5e7eb;',
                '<div style="font-weight:700;font-size:1rem;">✂️ Solo las páginas clave</div>' +
                '<div style="font-size:.82rem;color:#4b5563;margin-top:.25rem;line-height:1.5;">«' + file.name.replace(/</g, '&lt;') + '» tiene <b>' + pdf.numPages + ' páginas</b> y pesa <b>' + mb(file.size) + '</b>.' +
                (grande ? ' <span style="color:#b91c1c;font-weight:600;">El sistema acepta hasta ' + MAX_MB + ' MB: elige las páginas que importan.</span>' : ' Puedes subir solo las que importan; el archivo completo no se guarda.') +
                '<br><span style="color:#6b7280;">Escritura: carátula, primera hoja (número, notario, partes), descripción del inmueble, firmas y el sello o boleta del Registro Público (folio real).</span></div>');
            var rejilla = el('div', 'padding:1rem 1.25rem;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:.6rem;flex:1;');
            var pie = el('div', 'padding:.8rem 1.25rem;border-top:1px solid #e5e7eb;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;');
            var cuenta = el('span', 'font-size:.82rem;color:#4b5563;margin-right:auto;', 'Marca las páginas que quieres conservar.');
            var bn = el('label', 'font-size:.8rem;color:#4b5563;display:flex;gap:.3rem;align-items:center;', '<input type="checkbox" checked> Blanco y negro (más ligero)');
            var bUsar = el('button', 'background:#2563eb;color:#fff;border:0;border-radius:8px;padding:.5rem .9rem;font-weight:600;cursor:pointer;opacity:.5;', 'Usar estas páginas');
            bUsar.type = 'button'; bUsar.disabled = true;
            var bTodo = el('button', 'background:#fff;border:1px solid #d1d5db;border-radius:8px;padding:.5rem .9rem;cursor:pointer;', 'Subir completo');
            bTodo.type = 'button';
            if (grande) { bTodo.disabled = true; bTodo.title = 'Pesa más de ' + MAX_MB + ' MB'; bTodo.style.opacity = '.45'; }
            var bNo = el('button', 'background:none;border:0;color:#6b7280;cursor:pointer;padding:.5rem;', 'Cancelar');
            bNo.type = 'button';
            pie.append(cuenta, bn, bNo, bTodo, bUsar);
            caja.append(cab, rejilla, pie); fondo.append(caja); document.body.append(fondo);

            var marcadas = {};
            function actualizar() {
                var n = Object.keys(marcadas).length;
                cuenta.textContent = n ? n + ' de ' + pdf.numPages + ' páginas marcadas' : 'Marca las páginas que quieres conservar.';
                bUsar.disabled = !n; bUsar.style.opacity = n ? '1' : '.5';
                bUsar.textContent = n ? 'Usar ' + n + ' página' + (n > 1 ? 's' : '') : 'Usar estas páginas';
            }
            function cerrar(v) { fondo.remove(); resolve(v); }
            bNo.onclick = function () { cerrar(null); };
            bTodo.onclick = function () { cerrar(file); };

            // Miniaturas (una a la vez, para no saturar el navegador con 60 páginas)
            var tarjetas = [];
            for (var i = 1; i <= pdf.numPages; i++) {
                (function (n) {
                    var t = el('div', 'border:2px solid #e5e7eb;border-radius:8px;padding:4px;cursor:pointer;text-align:center;font-size:.72rem;color:#6b7280;background:#f8fafc;');
                    var cv = document.createElement('canvas'); cv.style.cssText = 'width:100%;height:auto;display:block;background:#fff;min-height:120px;';
                    t.append(cv, el('div', 'margin-top:3px;', 'Página ' + n));
                    t.onclick = function () {
                        if (marcadas[n]) { delete marcadas[n]; t.style.borderColor = '#e5e7eb'; t.style.background = '#f8fafc'; }
                        else { marcadas[n] = true; t.style.borderColor = '#2563eb'; t.style.background = '#eff6ff'; }
                        actualizar();
                    };
                    rejilla.append(t); tarjetas.push([n, cv]);
                })(i);
            }
            (function siguiente(k) {
                if (k >= tarjetas.length || !document.body.contains(fondo)) return;
                pdf.getPage(tarjetas[k][0]).then(function (p) {
                    var v = p.getViewport({ scale: 1 }); var vp = p.getViewport({ scale: 220 / v.width });
                    var cv = tarjetas[k][1]; cv.width = vp.width; cv.height = vp.height;
                    return p.render({ canvasContext: cv.getContext('2d'), viewport: vp }).promise;
                }).then(function () { siguiente(k + 1); }, function () { siguiente(k + 1); });
            })(0);

            bUsar.onclick = function () {
                var nums = Object.keys(marcadas).map(Number).sort(function (a, b) { return a - b; });
                var gris = bn.querySelector('input').checked;
                bUsar.disabled = true; bUsar.textContent = 'Armando el PDF…';
                armar(pdf, nums, gris).then(function (blob) {
                    var nombre = file.name.replace(/\.pdf$/i, '') + ' (paginas clave).pdf';
                    cerrar(new File([blob], nombre, { type: 'application/pdf', lastModified: Date.now() }));
                }, function (e) {
                    bUsar.disabled = false; actualizar();
                    alert('No se pudo armar el PDF: ' + e.message);
                });
            };
        });
    }

    /** PDF nuevo con las páginas elegidas, a 130 dpi en JPEG (en gris si se pidió). */
    function armar(pdf, nums, gris) {
        var jsPDF = window.jspdf.jsPDF, doc = null, i = 0;
        function una() {
            if (i >= nums.length) return Promise.resolve(doc.output('blob'));
            return pdf.getPage(nums[i]).then(function (p) {
                var base = p.getViewport({ scale: 1 });                 // en puntos (1/72")
                var vp = p.getViewport({ scale: 130 / 72 });
                var cv = document.createElement('canvas'); cv.width = Math.round(vp.width); cv.height = Math.round(vp.height);
                var ctx = cv.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cv.width, cv.height);
                return p.render({ canvasContext: ctx, viewport: vp }).promise.then(function () {
                    if (gris) {
                        var img = ctx.getImageData(0, 0, cv.width, cv.height), d = img.data;
                        for (var k = 0; k < d.length; k += 4) { var y = 0.299 * d[k] + 0.587 * d[k + 1] + 0.114 * d[k + 2]; d[k] = d[k + 1] = d[k + 2] = y; }
                        ctx.putImageData(img, 0, 0);
                    }
                    var fmt = [base.width, base.height], orient = base.width > base.height ? 'l' : 'p';
                    if (!doc) doc = new jsPDF({ unit: 'pt', format: fmt, orientation: orient, compress: true });
                    else doc.addPage(fmt, orient);
                    doc.addImage(cv.toDataURL('image/jpeg', 0.6), 'JPEG', 0, 0, base.width, base.height, undefined, 'FAST');
                    i++;
                    return una();
                });
            });
        }
        return una();
    }

    /** Revisa los PDF del campo; si alguno es largo o pesado, pregunta. Resuelve con la lista final de archivos o null. */
    function revisar(input) {
        var files = Array.prototype.slice.call(input.files || []);
        var pdfs = files.filter(esPdf);
        if (!pdfs.length) return Promise.resolve(false);
        return libs().then(function () {
            var salida = [], k = 0, cambio = false;
            function sig() {
                if (k >= files.length) return Promise.resolve(cambio ? salida : false);
                var f = files[k++];
                if (!esPdf(f)) { salida.push(f); return sig(); }
                return f.arrayBuffer().then(function (buf) { return window.pdfjsLib.getDocument({ data: buf }).promise; }).then(function (pdf) {
                    if (pdf.numPages <= SUGERIR_PAGINAS && f.size <= SUGERIR_MB * 1048576) { salida.push(f); return sig(); }
                    return elegir(f, pdf).then(function (r) {
                        if (r === null) { cambio = true; return sig(); }           // cancelado: se quita ese archivo
                        if (r !== f) cambio = true;
                        salida.push(r); return sig();
                    });
                }, function () { salida.push(f); return sig(); });                 // PDF que no se puede leer: se deja igual
            }
            return sig();
        }, function () { return false; });   // sin librerías: se sube como estaba
    }

    document.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || input.tagName !== 'INPUT' || input.type !== 'file' || input.hasAttribute('data-sin-paginas-clave')) return;
        if (input._hdvPaginasListo) { input._hdvPaginasListo = false; return; }   // el change que mandamos nosotros
        var tienePdf = Array.prototype.some.call(input.files || [], esPdf);
        if (!tienePdf) return;
        // Detener a los demás (subidas inmediatas, asistentes) hasta decidir; luego se vuelve a avisar del cambio
        e.stopImmediatePropagation();
        input._hdvRevisando = true;
        setTimeout(function () { if (input._hdvRevisando) avisar('Revisando el PDF… espera un momento antes de subir.', 'info'); }, 900);
        revisar(input).then(function (lista) {
            input._hdvRevisando = false;
            if (lista) {
                var dt = new DataTransfer();
                lista.forEach(function (f) { dt.items.add(f); });
                input.files = dt.files;
            }
            input._hdvPaginasListo = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }, function () {
            input._hdvRevisando = false;
            input._hdvPaginasListo = true;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }, true);

    function avisar(msg, tipo) {
        msg = String(msg).replace(/&/g, '&amp;').replace(/</g, '&lt;');   // window.toast usa innerHTML
        if (typeof window.toast === 'function') window.toast(msg, tipo || 'error', 9000);
        else alert(msg);
    }

    // Candado al enviar (2026-12-30: la escritura del aval «no se subía»): si alguien pulsa Subir mientras el PDF se
    // revisa, se mandaba el archivo completo y el servidor lo rechazaba sin aviso. Tampoco sale nada de más de 10 MB.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        var inputs = form.querySelectorAll('input[type=file]');
        for (var i = 0; i < inputs.length; i++) {
            var inp = inputs[i];
            if (inp.hasAttribute('data-sin-paginas-clave')) continue;   // p. ej. contrato firmado: van todas las hojas (hasta 20 MB)
            if (inp._hdvRevisando) {
                e.preventDefault(); e.stopImmediatePropagation();
                avisar('Espera: todavía estamos revisando el PDF. En unos segundos te muestra sus páginas.', 'info');
                return;
            }
            var grandes = Array.prototype.filter.call(inp.files || [], function (f) { return f.size > MAX_MB * 1048576; });
            if (grandes.length) {
                e.preventDefault(); e.stopImmediatePropagation();
                avisar('«' + grandes[0].name + '» pesa ' + mb(grandes[0].size) + ' y el sistema acepta hasta ' + MAX_MB + ' MB. ' +
                    (esPdf(grandes[0]) ? 'Elígelo otra vez y marca solo las páginas clave.' : 'Redúcelo antes de subirlo.'));
                return;
            }
        }
    }, true);
})();
