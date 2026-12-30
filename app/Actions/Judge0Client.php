<?php

namespace App\Actions;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Judge0Client
{
    /**
     * [FITUR: JUDGE0] Kirim kode dan stdin untuk satu test case. Laravel membandingkan stdout dengan jawaban yang diharapkan.
     *
     * @return array{status: int, stdout: string, error: string}
     */
    public function run(string $sourceCode, string $language, string $stdin): array
    {
        $languageId = config('judge0.languages.'.$language);

        if (! is_int($languageId)) {
            throw new RuntimeException('Bahasa pemrograman tidak didukung.');
        }

        $request = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(12);
        $localCaBundle = storage_path('framework/cache/php-local/cacert.pem');

        if (is_file($localCaBundle)) {
            $request = $request->withOptions(['verify' => $localCaBundle]);
        }

        $token = config('judge0.token');

        if (is_string($token) && $token !== '') {
            $request = $request->withHeaders(['X-Auth-Token' => $token]);
        }

        $response = $request->post(rtrim((string) config('judge0.url'), '/').'/submissions?base64_encoded=false&wait=true', [
            'source_code' => $sourceCode,
            'language_id' => $languageId,
            'stdin' => $stdin,
            'cpu_time_limit' => 2,
            'wall_time_limit' => 5,
            'memory_limit' => 128000,
            'enable_network' => false,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Judge0 HTTP '.$response->status());
        }

        $status = $response->json('status.id');

        if (! is_int($status) || $status < 3 || $status === 13) {
            throw new RuntimeException('Judge0 belum mengembalikan hasil akhir.');
        }

        return [
            'status' => $status,
            'stdout' => (string) ($response->json('stdout') ?? ''),
            'error' => (string) ($response->json('compile_output') ?? $response->json('stderr') ?? $response->json('message') ?? ''),
        ];
    }
}
