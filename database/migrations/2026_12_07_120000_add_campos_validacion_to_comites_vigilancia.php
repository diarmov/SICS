<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddCamposValidacionToComitesVigilancia extends Migration
{
    public function up()
    {
        Schema::table('comites_vigilancia', function (Blueprint $table) {
            $table->string('carta_validacion')->nullable()->after('fecha_validacion');
            $table->text('material_contraloria')->nullable()->after('carta_validacion');
            $table->string('estado_validacion', 20)->default('pendiente')->after('material_contraloria');
            $table->text('observaciones_no_validacion')->nullable()->after('estado_validacion');
            $table->unsignedBigInteger('no_validado_por')->nullable()->after('observaciones_no_validacion');
            $table->timestamp('fecha_no_validacion')->nullable()->after('no_validado_por');

            $table->foreign('no_validado_por')->references('id')->on('users')->onDelete('set null');
        });

        // Sincronizar comités ya validados
        DB::table('comites_vigilancia')
            ->where('validado', 1)
            ->whereNotNull('validado_por')
            ->whereNotNull('fecha_validacion')
            ->update(['estado_validacion' => 'validado']);
    }

    public function down()
    {
        Schema::table('comites_vigilancia', function (Blueprint $table) {
            $table->dropForeign(['no_validado_por']);
            $table->dropColumn([
                'carta_validacion',
                'material_contraloria',
                'estado_validacion',
                'observaciones_no_validacion',
                'no_validado_por',
                'fecha_no_validacion',
            ]);
        });
    }
}
