<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionWhatsappService
{
    /**
     * Envia texto via Evolution API. Retorna true apenas em HTTP 2xx.
     *
     * @param  string  $numero  DDI + DDD + número, só dígitos
     * @param  string  $texto
     * @return bool
     */
    public function enviarTexto($numero, $texto)
    {
        $numero = preg_replace('/\D+/', '', (string) $numero);
        $url = rtrim((string) config('services.evolution.url'), '/');
        $key = (string) config('services.evolution.key');
        $instance = (string) config('services.evolution.instance');

        if ($numero === '' || $url === '' || $key === '' || $instance === '') {
            return false;
        }

        try {
            $response = Http::timeout(25)
                ->withHeaders(['apikey' => $key])
                ->post("{$url}/message/sendText/{$instance}", [
                    'number' => $numero,
                    'text' => $texto,
                ]);

            if (! $response->successful()) {
                Log::warning('Evolution WhatsApp HTTP '.$response->status(), [
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Evolution WhatsApp falhou: '.$e->getMessage());

            return false;
        }
    }

    /**
     * @return bool
     */
    public function configurado()
    {
        return rtrim((string) config('services.evolution.url'), '/') !== ''
            && (string) config('services.evolution.key') !== ''
            && (string) config('services.evolution.instance') !== '';
    }
}
