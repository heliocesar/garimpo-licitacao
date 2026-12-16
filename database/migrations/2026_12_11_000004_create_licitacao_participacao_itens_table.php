<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLicitacaoParticipacaoItensTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('licitacao_participacao_itens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('participacao_id');
            $table->foreignId('tenant_document_id')->nullable()->constrained('tenant_documents')->nullOnDelete();
            $table->string('nome_requisito');
            $table->string('categoria', 40);
            $table->boolean('obrigatorio')->default(true);
            $table->string('origem', 40)->default('padrao_lei_14133');
            $table->string('status', 40)->default('pendente');
            $table->string('observacao_ia')->nullable();
            $table->timestamps();

            $table->foreign('participacao_id')
                ->references('id')
                ->on('licitacao_participacoes')
                ->cascadeOnDelete();

            $table->index(['participacao_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('licitacao_participacao_itens');
    }
}
