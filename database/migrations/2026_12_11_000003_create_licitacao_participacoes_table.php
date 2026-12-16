<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLicitacaoParticipacoesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('licitacao_participacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('licitacao_id');
            $table->string('status', 40)->default('analisando');
            $table->string('edital_url')->nullable();
            $table->longText('edital_texto_extraido')->nullable();
            $table->json('requisitos_ia_json')->nullable();
            $table->decimal('valor_proposta', 15, 2)->nullable();
            $table->string('prazo_entrega')->nullable();
            $table->text('observacoes')->nullable();
            $table->string('zip_path')->nullable();
            $table->timestamps();

            $table->foreign('licitacao_id')
                ->references('id')
                ->on('pncp_oportunidades')
                ->cascadeOnDelete();

            $table->unique(['tenant_id', 'licitacao_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('licitacao_participacoes');
    }
}
