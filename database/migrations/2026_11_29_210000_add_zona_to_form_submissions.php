<?php

use App\Models\FormSubmission;
use App\Support\LeadZona;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** form_submissions.zona (bj|fuera|null) + relleno de los leads existentes. docs/funcionalidades/leads-fuera-de-zona.md */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('form_submissions', 'zona')) {
            Schema::table('form_submissions', function (Blueprint $t) {
                $t->string('zona', 10)->nullable()->index();
            });
        }
        FormSubmission::query()->select(['id', 'payload'])->orderBy('id')->chunk(500, function ($leads) {
            foreach ($leads as $l) {
                $z = LeadZona::de($l);
                if ($z) {
                    DB::table('form_submissions')->where('id', $l->id)->update(['zona' => $z]);
                }
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('form_submissions', 'zona')) {
            Schema::table('form_submissions', function (Blueprint $t) {
                $t->dropIndex(['zona']);
                $t->dropColumn('zona');
            });
        }
    }
};
