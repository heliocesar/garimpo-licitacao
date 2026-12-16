<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTenantProfilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tenant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('razao_social');
            $table->string('nome_fantasia')->nullable();
            $table->string('cnpj', 18);
            $table->string('inscricao_estadual')->nullable();
            $table->string('inscricao_municipal')->nullable();
            $table->string('endereco_completo');
            $table->string('cidade');
            $table->string('uf', 2);
            $table->string('cep', 9);
            $table->string('telefone', 20);
            $table->string('email_corporativo');
            $table->string('porte_empresa', 20);
            $table->string('representante_nome');
            $table->string('representante_cpf', 14);
            $table->string('representante_rg')->nullable();
            $table->string('representante_cargo');
            $table->text('dados_bancarios')->nullable();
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
        Schema::dropIfExists('tenant_profiles');
    }
}
