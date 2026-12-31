<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Operation;
use App\Models\PredioProspecto;
use App\Models\RentalProcess;
use App\Models\Task;
use App\Support\DocumentReviewInbox;
use App\Support\LeadResumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard "qué hago hoy" (2026-11-29). docs/funcionalidades/dashboard-hoy.md
 *
 * Antes contaba CLIENTES como si fueran leads (desde 2026-07-17 un lead se queda como FormSubmission
 * hasta calificarlo), así que los leads reales y su seguimiento no aparecían. Ahora:
 *  - Agenda de hoy: visitas (hoy/mañana), seguimientos de leads, tareas (mías por default), docs por revisar
 *  - Leads por contactar (bandeja de LeadResumen)
 *  - Predios → constructoras, tratos estancados, rentas por vencer
 *  - Números del mes que llevan a la lista filtrada
 */
class DashboardController extends Controller
{
    /** Días sin cambio de etapa para considerar un trato estancado. */
    public const DIAS_ESTANCADO = 14;

    public function index(Request $request)
    {
        $user = Auth::user();
        $esAdmin = in_array($user->role, ['super_admin', 'admin'], true);
        // Tareas: las mías por default; un admin puede ver las del equipo (?equipo=1)
        $equipo = $esAdmin && $request->boolean('equipo');
        $mias = fn ($q) => $equipo ? $q : $q->where(fn ($q2) => $q2->where('user_id', $user->id)->orWhereNull('user_id'));

        // ── AGENDA DE HOY ──
        $finHoy = now()->endOfDay();
        $tareas = Task::with(['client:id,name', 'operation:id,type,property_id', 'operation.property:id,title,address', 'property:id,title,address',
                'formSubmission:id,full_name', 'broker:id,name', 'contactoHistorico:id,nombre,email,telefono', 'rentalProcess:id,property_id', 'rentalProcess.property:id,title,address'])
            ->whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('due_date')   // sin canceladas, igual que Tareas y la app (2026-12-20)
            ->whereDate('due_date', '<=', today())
            ->where($mias)->orderBy('due_date')->take(20)->get();

        $visitas = Interaction::with(['client:id,name,phone,whatsapp', 'formSubmission:id,full_name,phone', 'property:id,address,colony'])
            ->where('type', 'visit')->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [now()->startOfDay(), now()->addDay()->endOfDay()])
            // Canceladas fuera; las ya cerradas (terminó / no llegó) van al final y no cuentan como pendientes (2026-12-04)
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->orderBy('scheduled_at')->take(15)->get()
            ->sortBy(fn ($v) => [$v->completed_at ? 1 : 0, $v->scheduled_at->timestamp])->values();

        // Conteo real aparte de la lista (antes la cifra era la lista cortada en 15, 2026-12-20)
        $segQ = LeadResumen::seguimientos($equipo ? null : $user);
        $seguimientosTotal = (clone $segQ)->count();
        $seguimientosVencidos = (clone $segQ)->where('next_follow_up_at', '<', today())->count();
        $seguimientos = $segQ->with('assignedUser:id,name')->take(15)->get();

        // Llamadas y videollamadas de hoy (docs/funcionalidades/agenda-llamadas-y-calendario.md)
        $llamadasHoy = rescue(fn () => Interaction::with(['client:id,name,phone,whatsapp', 'formSubmission:id,full_name,phone,payload,email'])
            ->where('type', \App\Support\Llamadas::TIPO)->whereNull('completed_at')->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
            ->when(! $equipo, fn ($q) => $q->where('user_id', $user->id))->orderBy('scheduled_at')->get(), collect(), false);

        $docsPorRevisar = rescue(fn () => DocumentReviewInbox::count(), 0, false);
        // Observatorio: casillas del mes retenidas para revisión (solo admins aprueban el cierre)
        $observatorioPorRevisar = $esAdmin ? rescue(fn () => \App\Models\MarketZoneSnapshot::porRevisarDelMes(), 0, false) : 0;

        // ── LEADS POR CONTACTAR (nadie les ha escrito) ──
        $porContactarQ = LeadResumen::aplicarBandeja(FormSubmission::query(), 'por_contactar');
        $porContactarTotal = (clone $porContactarQ)->count();
        $porContactar = $porContactarQ->with('landingPost:id,title,slug')->latest()->take(8)->get();

        // ── PREDIOS → CONSTRUCTORAS (ingreso #1) ──
        $predios = [
            'analiza_sin_atender' => FormSubmission::where('lead_tag', 'LEAD_ANALIZA_PREDIO')
                ->whereNotIn('status', ['lost', 'won'])->whereNull('client_id')->whereNull('last_attempt_at')->count(),
            'interesados' => collect(),
            'interesados_total' => 0,
            'cartas_mes' => 0,
            'respuestas_mes' => FormSubmission::where('payload->origen', 'like', 'Carta%')->where('created_at', '>=', now()->startOfMonth())->count(),
            'disponible' => Schema::hasTable('predio_prospectos'),
        ];
        if ($predios['disponible']) {
            $predios['interesados_total'] = PredioProspecto::where('estado', 'interesado')->count();
            $predios['interesados'] = PredioProspecto::where('estado', 'interesado')->latest('estado_at')->take(5)
                ->get(['id', 'calle', 'numero', 'colonia', 'viviendas', 'nivel', 'estado_at']);
            $predios['cartas_mes'] = PredioProspecto::where('estado', 'en_campana')->where('estado_at', '>=', now()->startOfMonth())->count();
        }

        // ── TRATOS ESTANCADOS: activos sin cambio de etapa en N días ──
        $ultimoCambio = DB::table('operation_stage_logs')->select('operation_id', DB::raw('MAX(created_at) as ultimo'))->groupBy('operation_id');
        $corte = now()->subDays(self::DIAS_ESTANCADO);
        $estancados = Operation::active()
            ->with(['client:id,name', 'property:id,title,address,colony'])
            ->leftJoinSub($ultimoCambio, 'osl', 'osl.operation_id', '=', 'operations.id')
            ->select('operations.*', DB::raw('COALESCE(osl.ultimo, operations.created_at) as ultimo_cambio'))
            ->whereRaw('COALESCE(osl.ultimo, operations.created_at) < ?', [$corte])
            ->orderBy('ultimo_cambio')->take(8)->get();
        $estancadosTotal = Operation::active()
            ->leftJoinSub($ultimoCambio, 'osl', 'osl.operation_id', '=', 'operations.id')
            ->whereRaw('COALESCE(osl.ultimo, operations.created_at) < ?', [$corte])->count();

        // ── RENTAS QUE VENCEN EN 60 DÍAS ──
        $rentasPorVencer = RentalProcess::expiringSoon(60)->with(['property:id,title,address', 'tenantClient:id,name'])
            ->orderBy('lease_end_date')->take(6)->get();

        // ── NÚMEROS DEL MES (cada uno lleva a la lista filtrada) ──
        $mes = now()->startOfMonth();
        $leadsMes = FormSubmission::where('created_at', '>=', $mes);
        $porOrigen = [];
        $bjPorOrigen = [];   // cuántos de cada origen son de Benito Juárez (LeadZona)
        foreach (array_keys(LeadResumen::ORIGENES) as $o) {
            $porOrigen[$o] = LeadResumen::aplicarOrigen(clone $leadsMes, $o)->count();
            $bjPorOrigen[$o] = LeadResumen::aplicarOrigen(clone $leadsMes, $o)->where('zona', 'bj')->count();
        }
        $totalMes = (clone $leadsMes)->count();
        $contactados24 = (clone $leadsMes)->whereNotNull('contacted_at')->get(['created_at', 'contacted_at'])
            ->filter(fn ($l) => $l->contacted_at->diffInHours($l->created_at, true) <= 24)->count();
        $numeros = [
            'leads' => $totalMes,
            'por_origen' => $porOrigen,
            'bj_por_origen' => $bjPorOrigen,
            'en_bj' => (clone $leadsMes)->where('zona', 'bj')->count(),
            'fuera_bj' => (clone $leadsMes)->where('zona', 'fuera')->count(),
            'contactados_24h' => $contactados24,
            'pct_24h' => $totalMes ? (int) round($contactados24 / $totalMes * 100) : null,
            'convertidos' => (clone $leadsMes)->whereNotNull('client_id')->count(),
            'cerradas' => Operation::where('status', 'completed')->where('completed_at', '>=', $mes)->count(),
        ];

        // ── ACTIVIDAD RECIENTE (clientes y leads) ──
        $actividad = Interaction::with(['client:id,name', 'formSubmission:id,full_name', 'user:id,name'])
            ->where(fn ($q) => $q->whereNotNull('client_id')->orWhereNotNull('form_submission_id'))   // sin contacto no dice nada
            ->latest()->take(8)->get();

        return view('admin.dashboard', compact(
            'user', 'esAdmin', 'equipo', 'tareas', 'visitas', 'seguimientos', 'seguimientosTotal', 'seguimientosVencidos', 'llamadasHoy', 'docsPorRevisar', 'observatorioPorRevisar',
            'porContactar', 'porContactarTotal', 'predios', 'estancados', 'estancadosTotal',
            'rentasPorVencer', 'numeros', 'actividad',
        ));
    }
}
