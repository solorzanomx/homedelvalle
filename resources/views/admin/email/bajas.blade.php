@extends('layouts.app-sidebar')
@section('title', 'Bajas y correos inválidos')

{{-- Bajas y correos inválidos (2026-12-23, docs/funcionalidades/felicitacion-temporada.md): quien aparece aquí ya no recibe
     correos de felicitación, nutrición ni Enviar a interesados. Estado vigente = registro más reciente de contact_consents. --}}
@section('content')
<x-ui.franja class="ui-franja-sutil" titulo="Bajas y correos inválidos" sub="A estos correos ya no se les manda nada automático ni masivo." />

<x-ui.rejilla min="200px">
    <x-ui.kpi etiqueta="Total" :valor="$total" :href="route('admin.email.bajas')" liga="Ver todos →" />
    <x-ui.kpi etiqueta="Se dieron de baja" :valor="$bajas" color="ambar" sub="con la liga, desde Gmail/Outlook o marcando spam" :href="route('admin.email.bajas', ['estado' => 'optout'])" liga="Ver solo bajas →" />
    <x-ui.kpi etiqueta="Correos inválidos" :valor="$invalidos" color="rojo" sub="rebotaron o Resend los bloqueó (suppressed)" :href="route('admin.email.bajas', ['estado' => 'bounced'])" liga="Ver solo inválidos →" />
</x-ui.rejilla>

<x-ui.tarjeta style="margin-top:1rem;overflow-x:auto">
    @if($filas->isEmpty())
        <div class="ui-sub">Nadie por ahora.</div>
    @else
    <table style="width:100%;font-size:.85rem;border-collapse:collapse">
        <thead><tr style="text-align:left;color:var(--ui-tenue);font-size:.75rem">
            <th style="padding:.5rem">Correo</th><th>Quién es</th><th>Estado</th><th>Por qué</th><th>Desde</th>
        </tr></thead>
        <tbody>
        @foreach($filas as $email => $c)
            @php $lead = $nombres[$email] ?? null; $cli = $clientes[$email] ?? null; @endphp
            <tr style="border-top:1px solid var(--ui-linea)">
                <td style="padding:.5rem">{{ $email }}</td>
                <td>
                    @if($cli)<a href="{{ route('clients.show', $cli->id) }}" class="ui-liga" style="display:inline">{{ $cli->name }}</a> <span class="ui-sub">cliente</span>
                    @elseif($lead)<a href="{{ route('admin.form-submissions.show', $lead->id) }}" class="ui-liga" style="display:inline">{{ $lead->full_name }}</a> <span class="ui-sub">lead</span>
                    @else<span class="ui-sub">—</span>@endif
                </td>
                <td><x-ui.pildora :color="$c->status === 'optout' ? 'ambar' : 'rojo'">{{ $c->status === 'optout' ? 'Baja' : 'Inválido' }}</x-ui.pildora></td>
                <td>{{ $motivos[$c->source] ?? $c->source }}</td>
                <td style="white-space:nowrap">{{ $c->created_at?->locale('es')->isoFormat('D MMM YYYY') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</x-ui.tarjeta>
<p class="ui-sub" style="margin-top:.8rem">Si alguien te pide volver a recibir correos, dale el permiso desde su ficha (Cartera con permiso) o pídele que se suscriba de nuevo: un registro más reciente manda sobre la baja.</p>
@endsection
