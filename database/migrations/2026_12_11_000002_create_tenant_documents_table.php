<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tenant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('categoria', 40);
            $table->string('tipo_documento', 80);
            $table->string('nome_exibicao');
            $table->string('arquivo_path');
            $table->string('arquivo_nome_original');
            $table->date('data_emissao')->nullable();
            $table->date('data_validade')->nullable();
            $table->boolean('sem_validade')->default(false);
            $table->text('observacoes')->nullable();
            $table->timestamp('alerta_vencimento_enviado_em')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'categoria']);
            $table->index(['tenant_id', 'tipo_documento']);
            $table->index(['tenant_id', 'data_validade']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tenant_documents');
    }
}
