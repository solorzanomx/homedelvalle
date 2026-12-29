{{-- Subir un documento faltante con un clic (2026-11-30, docs/funcionalidades/documentos-por-inmueble.md).
     Uso: <button onclick="hdvSubir({action:'...', category:'escritura', label:'Escritura', clientId:5, propertyId:9, quien:'Propietario: Ana'})">
     Va al endpoint de siempre (rentals/operations/clients documents.store): mismas validaciones, IA de INE/CURP y SecureFiles. --}}
<div id="hdvSubirModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.55);z-index:9998;align-items:center;justify-content:center;padding:1rem;" onclick="if(event.target===this)hdvSubirCerrar()">
    <form id="hdvSubirForm" method="POST" onsubmit="var b=this.querySelector('[type=submit]');b.disabled=true;b.textContent='Subiendo…';" enctype="multipart/form-data" style="background:var(--card,#fff);border-radius:12px;padding:1.25rem;width:100%;max-width:420px;display:flex;flex-direction:column;gap:.75rem;box-shadow:0 20px 50px rgba(0,0,0,.25);">
        @csrf
        <div style="display:flex;justify-content:space-between;align-items:start;gap:.5rem;">
            <div>
                <div style="font-weight:700;font-size:1rem;" id="hdvSubirTitulo">Subir documento</div>
                <div style="font-size:.78rem;color:var(--text-muted,#64748b);" id="hdvSubirQuien"></div>
            </div>
            <button type="button" onclick="hdvSubirCerrar()" style="background:none;border:0;font-size:1.2rem;cursor:pointer;color:#94a3b8;">✕</button>
        </div>
        <input type="hidden" name="category" id="hdvSubirCategoria">
        <input type="hidden" name="client_id" id="hdvSubirCliente" disabled>
        <input type="hidden" name="property_id" id="hdvSubirInmueble" disabled>
        <div>
            <label style="display:block;font-size:.72rem;font-weight:700;color:var(--text-muted,#64748b);margin-bottom:.25rem;">Nombre</label>
            <input type="text" name="label" id="hdvSubirEtiqueta" class="form-input" required maxlength="255" style="width:100%;">
        </div>
        <div>
            <label style="display:block;font-size:.72rem;font-weight:700;color:var(--text-muted,#64748b);margin-bottom:.25rem;">Archivo (PDF o foto)</label>
            <input type="file" name="files[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="width:100%;font-size:.85rem;"
                onchange="var b=document.querySelector('#hdvSubirForm [type=submit]'); b.textContent = this.files.length > 1 ? 'Subir ' + this.files.length + ' archivos' : 'Subir';">
            <div style="font-size:.72rem;color:var(--text-muted,#64748b);margin-top:.25rem;">Puedes elegir varios a la vez (hasta {{ \App\Support\SubirVarios::MAX }}), p. ej. todos los recibos de nómina.</div>
        </div>
        <button type="submit" class="btn btn-primary">Subir</button>
    </form>
</div>
<script>
function hdvSubir(o) {
    var f = document.getElementById('hdvSubirForm');
    f.action = o.action;
    document.getElementById('hdvSubirTitulo').textContent = 'Subir: ' + o.label;
    document.getElementById('hdvSubirQuien').textContent = o.quien || '';
    document.getElementById('hdvSubirCategoria').value = o.category;
    document.getElementById('hdvSubirEtiqueta').value = o.label;
    [['hdvSubirCliente', o.clientId], ['hdvSubirInmueble', o.propertyId]].forEach(function (p) {
        var i = document.getElementById(p[0]); i.value = p[1] || ''; i.disabled = !p[1];
    });
    f.querySelector('[type=file]').value = '';
    var b = f.querySelector('[type=submit]'); b.disabled = false; b.textContent = 'Subir';
    document.getElementById('hdvSubirModal').style.display = 'flex';
}
function hdvSubirCerrar() { document.getElementById('hdvSubirModal').style.display = 'none'; }
</script>
