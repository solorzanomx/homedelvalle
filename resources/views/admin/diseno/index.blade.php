@extends('layouts.app-sidebar')
@section('title', 'Guía de diseño')

{{-- Guía viva del sistema de diseño (docs/funcionalidades/sistema-diseno.md). Cada pieza con un ejemplo y cómo se usa. --}}
@section('content')
@php
    // Los ejemplos vienen ya con &lt; (Blade compila cualquier «<x-…» aunque esté dentro de un texto)
    $codigo = fn ($t) => '<pre style="background:#0f172a;color:#e2e8f0;border-radius:10px;padding:.6rem .8rem;font-size:.72rem;overflow-x:auto;margin:.6rem 0 0;white-space:pre-wrap">' . $t . '</pre>';
@endphp

<x-ui.franja titulo="Guía de diseño" sub="Las piezas con las que se arma cada pantalla del CRM. Mismo aspecto en todas, un cambio aquí se ve en todas.">
    <div class="ui-franja-cifras">
        <x-ui.cifra etiqueta="Entró / bien" :valor="1" color="#34d399">verde</x-ui.cifra>
        <x-ui.cifra etiqueta="Pendiente / vigilar" :valor="2" color="#fcd34d">ámbar</x-ui.cifra>
        <x-ui.cifra etiqueta="En camino / acción" :valor="3" color="#93c5fd">índigo</x-ui.cifra>
        <x-ui.cifra etiqueta="Alerta" :valor="4" color="#fca5a5">rojo</x-ui.cifra>
    </div>
</x-ui.franja>

<x-ui.aviso color="indigo">Regla: <strong>solo cambia cómo se ve, nunca lo que hace.</strong> Estilos en <code>public/css/hdv-ui.css</code> (sin build); nunca <code>&lt;style&gt;</code> dentro de <code>@@section('styles')</code>.</x-ui.aviso>

<x-ui.seccion titulo="Anatomía de una pantalla" ayuda="1 franja con la pregunta · 2 avisos de lo urgente · 3 cuerpo · 4 cada número abre su lista" />

<x-ui.seccion titulo="Números" ayuda="x-ui.kpi, x-ui.numero, x-ui.meses, x-ui.barra" />
<x-ui.rejilla>
    <x-ui.kpi etiqueta="Cobrado" :valor="236000" prefijo="$" color="verde" sub="por mes"><x-ui.meses :valores="[0,0,0,0,0,0,120000,80000,0,0,0,36000]" formato="$" /></x-ui.kpi>
    <x-ui.kpi etiqueta="Por cobrar" :valor="31794" prefijo="$" color="ambar" sub="ganado, no pagado" href="#" liga="Ver y marcar →" />
    <x-ui.kpi etiqueta="En camino" :valor="481228" prefijo="$" color="indigo" sub="ponderado por etapa">
        <div style="margin-top:.6rem"><x-ui.barra :partes="[['nombre' => 'Contrato', 'valor' => 300000, 'color' => '#1e3a8a'], ['nombre' => 'Oferta aceptada', 'valor' => 140000, 'color' => '#1d4ed8'], ['nombre' => 'Publicación', 'valor' => 41000, 'color' => '#60a5fa']]" formato="$" /></div>
    </x-ui.kpi>
    <x-ui.kpi etiqueta="Por contactar hoy" :valor="5" color="rojo" href="#" liga="Abrir la bandeja →" />
</x-ui.rejilla>
{!! $codigo('&lt;x-ui.kpi etiqueta="Por cobrar" :valor="$monto" prefijo="$" color="ambar" sub="ganado, no pagado" :href="route(...)" liga="Ver →" />') !!}

<x-ui.seccion titulo="Estados y avisos" ayuda="x-ui.pildora, x-ui.aviso, x-ui.desplegable" />
<x-ui.tarjeta>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <x-ui.pildora color="verde">Cobrada</x-ui.pildora><x-ui.pildora color="ambar">Por cobrar</x-ui.pildora>
        <x-ui.pildora color="indigo">En camino</x-ui.pildora><x-ui.pildora color="rojo">Vencida</x-ui.pildora><x-ui.pildora>Neutral</x-ui.pildora>
    </div>
    <div style="margin-top:.8rem"><x-ui.aviso color="rojo">⚠ 2 ventas cerradas sin comisión capturada. <a href="#">Capturar →</a></x-ui.aviso></div>
    <x-ui.desplegable titulo="Ver de qué está hecho"><div class="ui-fila"><span>🏠 Depa Narvarte Poniente</span><span>$241,000</span></div><div class="ui-fila"><span>🔑 Indiana 53, Nápoles</span><span>$27,000</span></div></x-ui.desplegable>
    {!! $codigo('&lt;x-ui.pildora color="verde">Cobrada&lt;/x-ui.pildora>   &lt;x-ui.aviso color="rojo">…&lt;/x-ui.aviso>   &lt;x-ui.desplegable titulo="Ver tratos">&lt;div class="ui-fila">…&lt;/div>&lt;/x-ui.desplegable>') !!}
</x-ui.tarjeta>

<x-ui.rejilla min="340px">
<div>
    <x-ui.seccion titulo="Embudo" ayuda="x-ui.embudo" />
    <x-ui.tarjeta>
        <x-ui.embudo :pasos="[['Leads', 309], ['Contestaron', 22], ['Visita u opinión', 18], ['Trato', 5], ['Cerrados', 3]]" />
        {!! $codigo('&lt;x-ui.embudo :pasos="[[\'Leads\', 309], [\'Contestaron\', 22], …]" />') !!}
    </x-ui.tarjeta>
</div>
<div>
    <x-ui.seccion titulo="Medidor" ayuda="x-ui.medidor" />
    <x-ui.medidor :valor="2.5" texto="2.5 h" sub="mediana de primera respuesta" />
    {!! $codigo('&lt;x-ui.medidor :valor="$horas" texto="2.5 h" sub="…" />') !!}
</div>
</x-ui.rejilla>

<x-ui.seccion titulo="Mapa de calor" ayuda="x-ui.calor dentro de div class=ui-calor" />
<div class="ui-calor">
    <x-ui.calor titulo="Depa Narvarte Poniente remodelado" etiqueta="Venta" color="rojo" :pct="100" izq="84 días" der="▲ caro" />
    <x-ui.calor titulo="Casa en Del Valle Centro con jardín" etiqueta="Venta" color="ambar" :pct="80" izq="48 días" der="sin visitas" />
    <x-ui.calor titulo="Departamento en renta Indiana 53" etiqueta="Renta" color="verde" :pct="17" izq="10 días" der="✓" />
</div>
{!! $codigo('&lt;x-ui.calor :href="…" :foto="$p->cover_photo_url" color="ambar" :titulo="$p->title" etiqueta="Venta" :pct="80" izq="48 días" der="sin visitas" />') !!}

<x-ui.seccion titulo="Franja, anillo y gráfica" ayuda="x-ui.franja, x-ui.cifra, x-ui.anillo, x-ui.grafica" />
{!! $codigo('&lt;x-ui.franja titulo="Leads" sub="¿A quién atiendo hoy?">  &lt;x-slot:derecha>…&lt;/x-slot:derecha>  &lt;x-ui.anillo :pct="46" :marca="96" texto="de la meta" />  &lt;x-ui.cifra etiqueta="Por cobrar" :valor="$x" prefijo="$" />  &lt;x-ui.grafica id="curva" :alto="190" />  &lt;/x-ui.franja>') !!}
<p class="ui-sub">La gráfica carga Chart.js una sola vez; su configuración va en <code>@@section('scripts')</code> de la pantalla (ver Negocio).</p>
@endsection
