<?php

namespace App\Services;

use App\Models\TenantDocument;
use App\Support\Catalogos;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantDocumentService
{
    const DISK = 'private';

    /**
     * @param  int  $tenantId
     * @param  \Illuminate\Http\UploadedFile  $arquivo
     * @return array{path: string, nome: string}
     */
    public function armazenar($tenantId, UploadedFile $arquivo)
    {
        $extensao = strtolower($arquivo->getClientOriginalExtension() ?: $arquivo->guessExtension() ?: 'bin');
        $nome = Str::uuid()->toString().'.'.$extensao;
        $diretorio = 'tenants/'.$tenantId.'/documentos';
        $path = $arquivo->storeAs($diretorio, $nome, self::DISK);

        return [
            'path' => $path,
            'nome' => $arquivo->getClientOriginalName(),
        ];
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @param  \Illuminate\Http\UploadedFile  $arquivo
     * @return array{path: string, nome: string}
     */
    public function substituirArquivo(TenantDocument $documento, UploadedFile $arquivo)
    {
        $this->apagarArquivo($documento);

        return $this->armazenar($documento->tenant_id, $arquivo);
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @return void
     */
    public function apagarArquivo(TenantDocument $documento)
    {
        if ($documento->arquivo_path && Storage::disk(self::DISK)->exists($documento->arquivo_path)) {
            Storage::disk(self::DISK)->delete($documento->arquivo_path);
        }
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @param  bool  $inline
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function respostaDownload(TenantDocument $documento, $inline = false)
    {
        $disk = Storage::disk(self::DISK);

        abort_unless($disk->exists($documento->arquivo_path), 404, 'Arquivo não encontrado no cofre.');

        $mime = $disk->mimeType($documento->arquivo_path) ?: 'application/octet-stream';
        $nome = $documento->arquivo_nome_original ?: basename($documento->arquivo_path);
        $disposition = $inline ? 'inline' : 'attachment';

        return new StreamedResponse(function () use ($disk, $documento) {
            $stream = $disk->readStream($documento->arquivo_path);
            if (is_resource($stream)) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $disposition.'; filename="'.str_replace('"', '', $nome).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Itens da Lei 14.133 ainda sem arquivo no cofre deste tenant.
     *
     * @param  int  $tenantId
     * @return array<int, array<string, mixed>>
     */
    public function checklistPendente($tenantId)
    {
        $enviados = TenantDocument::query()
            ->where('tenant_id', $tenantId)
            ->pluck('tipo_documento')
            ->all();

        return array_values(array_filter(Catalogos::checklistLei14133(), function ($item) use ($enviados) {
            return ! in_array($item['tipo'], $enviados, true);
        }));
    }
}
