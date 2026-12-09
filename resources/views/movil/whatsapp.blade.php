@extends('movil._layout')
@section('titulo', 'Llegó por WhatsApp')
@section('atras', route('movil.hoy'))
@section('contenido')
    {{-- 📥 Llegó por WhatsApp (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md) --}}
    <div class="caja" style="font-size:15px;color:#475569;">
        Alguien te escribió por WhatsApp (por ejemplo, desde el blog). En WhatsApp, <strong>mantén presionado su mensaje → Copiar</strong> y pégalo aquí. Si trae una referencia "(ref: …)", te digo de qué artículo viene o si ya estaba en el CRM. Si menciona la referencia de una <strong>carta</strong> (ej. MSC-59740A), te digo de qué casa es y la marco como Interesado.
    </div>
    <form method="POST" action="{{ route('movil.whatsapp.guardar') }}">@csrf
        <div class="titulo">1. Su mensaje</div>
        <textarea name="mensaje" rows="5" placeholder="Pega aquí su mensaje" required>{{ old('mensaje') }}</textarea>
        <div class="titulo">2. Su WhatsApp</div>
        <input type="tel" name="phone" inputmode="tel" placeholder="10 dígitos (cópialo de su contacto)" value="{{ old('phone') }}">
        <div class="titulo">3. Su nombre (si lo sabes)</div>
        <input type="text" name="nombre" placeholder="Opcional" value="{{ old('nombre') }}">
        <button class="btn azul" type="submit" style="margin-top:16px;">📥 Guardar</button>
    </form>
@endsection
