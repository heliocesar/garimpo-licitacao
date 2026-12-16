<?php

use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FiltroController;
use App\Http\Controllers\OportunidadeController;
use App\Http\Controllers\ParticipacaoController;
use App\Http\Controllers\TenantDocumentController;
use App\Http\Controllers\TenantProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('oportunidades.index');
    }

    return view('landing');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/cadastro', [AuthController::class, 'showCadastro'])->name('cadastro');
    Route::post('/cadastro', [AuthController::class, 'cadastro'])->name('cadastro.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'tenant.ativo'])->group(function () {
    Route::get('/oportunidades', [OportunidadeController::class, 'index'])->name('oportunidades.index');
    Route::post('/oportunidades/sincronizar', [OportunidadeController::class, 'sincronizar'])->name('oportunidades.sincronizar');
    Route::patch('/oportunidades/{id}', [OportunidadeController::class, 'update'])->name('oportunidades.update');
    Route::post('/oportunidades/{id}/participar', [ParticipacaoController::class, 'iniciar'])->name('participacoes.iniciar');

    Route::get('/dossies', [ParticipacaoController::class, 'index'])->name('participacoes.index');
    Route::get('/dossies/{participacao}', [ParticipacaoController::class, 'show'])->name('participacoes.show');
    Route::put('/dossies/{participacao}', [ParticipacaoController::class, 'atualizar'])->name('participacoes.update');
    Route::post('/dossies/{participacao}/analisar-edital', [ParticipacaoController::class, 'analisar'])->name('participacoes.analisar');
    Route::post('/dossies/{participacao}/declaracoes', [ParticipacaoController::class, 'gerarDeclaracoes'])->name('participacoes.declaracoes');
    Route::get('/dossies/{participacao}/declaracoes/{tipo}', [ParticipacaoController::class, 'previewDeclaracao'])->name('participacoes.declaracoes.preview');
    Route::get('/dossies/{participacao}/zip', [ParticipacaoController::class, 'baixarZip'])->name('participacoes.zip');

    Route::get('/filtros', [FiltroController::class, 'index'])->name('filtros.index');
    Route::get('/filtros/create', [FiltroController::class, 'create'])->name('filtros.create');
    Route::post('/filtros', [FiltroController::class, 'store'])->name('filtros.store');
    Route::put('/filtros/whatsapp', [FiltroController::class, 'atualizarWhatsapp'])->name('filtros.whatsapp');
    Route::get('/filtros/{filtro}/edit', [FiltroController::class, 'edit'])->name('filtros.edit');
    Route::put('/filtros/{filtro}', [FiltroController::class, 'update'])->name('filtros.update');
    Route::delete('/filtros/{filtro}', [FiltroController::class, 'destroy'])->name('filtros.destroy');
    Route::patch('/filtros/{filtro}/toggle', [FiltroController::class, 'toggle'])->name('filtros.toggle');

    Route::get('/empresa', [TenantProfileController::class, 'edit'])->name('empresa.perfil.edit');
    Route::put('/empresa', [TenantProfileController::class, 'update'])->name('empresa.perfil.update');

    Route::get('/documentos', [TenantDocumentController::class, 'index'])->name('documentos.index');
    Route::get('/documentos/create', [TenantDocumentController::class, 'create'])->name('documentos.create');
    Route::post('/documentos', [TenantDocumentController::class, 'store'])->name('documentos.store');
    Route::get('/documentos/{documento}/edit', [TenantDocumentController::class, 'edit'])->name('documentos.edit');
    Route::put('/documentos/{documento}', [TenantDocumentController::class, 'update'])->name('documentos.update');
    Route::delete('/documentos/{documento}', [TenantDocumentController::class, 'destroy'])->name('documentos.destroy');
    Route::get('/documentos/{documento}/download', [TenantDocumentController::class, 'download'])->name('documentos.download');
    Route::get('/documentos/{documento}/visualizar', [TenantDocumentController::class, 'visualizar'])->name('documentos.visualizar');
    Route::post('/documentos/{documento}/substituir', [TenantDocumentController::class, 'substituir'])->name('documentos.substituir');
});

Route::middleware(['auth', 'tenant.ativo', 'super.admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/tenants', [AdminTenantController::class, 'index'])->name('tenants.index');
    Route::patch('/tenants/{tenant}', [AdminTenantController::class, 'update'])->name('tenants.update');
});
