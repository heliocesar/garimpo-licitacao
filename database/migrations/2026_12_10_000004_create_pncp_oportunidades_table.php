<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePncpOportunidadesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pncp_oportunidades', function (Blueprint $table) {
            $table->id();
            $table->string('numero_controle_pncp')->unique();
            $table->integer('codigo_modalidade')->index();
            $table->string('modalidade_nome')->nullable();
            $table->string('cnpj_orgao', 20);
            $table->string('orgao_nome');
            $table->string('uf', 2)->nullable()->index();
            $table->string('municipio')->nullable();
            $table->text('objeto_compra');
            $table->decimal('valor_estimado', 12, 2)->nullable()->index();
            $table->dateTime('data_publicacao')->nullable();
            $table->dateTime('data_encerramento')->nullable()->index();
            $table->string('link_pncp');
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
        Schema::dropIfExists('pncp_oportunidades');
    }
}
