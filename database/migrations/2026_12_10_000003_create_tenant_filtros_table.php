<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantFiltrosTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tenant_filtros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nome_perfil');
            $table->json('palavras_inclusao');
            $table->json('palavras_exclusao')->nullable();
            $table->json('ufs')->nullable();
            $table->decimal('valor_minimo', 12, 2)->default(0);
            $table->decimal('valor_maximo', 12, 2)->nullable();
            $table->json('modalidades');
            $table->boolean('ativo')->default(true);
            $table->boolean('notificar_whatsapp')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tenant_filtros');
    }
}
