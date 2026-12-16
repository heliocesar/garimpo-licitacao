<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEditalArquivoAndTipoDocumentoToDossie extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('licitacao_participacoes', function (Blueprint $table) {
            $table->string('edital_arquivo_path')->nullable()->after('edital_url');
        });

        Schema::table('licitacao_participacao_itens', function (Blueprint $table) {
            $table->string('tipo_documento', 80)->nullable()->after('categoria');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('licitacao_participacoes', function (Blueprint $table) {
            $table->dropColumn('edital_arquivo_path');
        });

        Schema::table('licitacao_participacao_itens', function (Blueprint $table) {
            $table->dropColumn('tipo_documento');
        });
    }
}
