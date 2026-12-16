<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantOportunidadesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tenant_oportunidades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pncp_oportunidade_id')->constrained('pncp_oportunidades')->cascadeOnDelete();
            $table->foreignId('tenant_filtro_id')->nullable()->constrained('tenant_filtros')->nullOnDelete();
            $table->enum('status_triagem', ['novo', 'interessante', 'proposta_enviada', 'descartado'])->default('novo');
            $table->text('observacoes')->nullable();
            $table->boolean('notificado_whatsapp')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'pncp_oportunidade_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tenant_oportunidades');
    }
}
