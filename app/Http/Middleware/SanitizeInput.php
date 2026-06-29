<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SanitizeInput middleware
 *
 * Melindungi dari SQL injection dan blind SQL injection yang dideteksi
 * oleh ZAP scanner, termasuk payload seperti:
 * - randomblob(1000000) WHEN NOT NULL THEN 1 ELSE 1 END
 * - UNION SELECT, OR 1=1, dll.
 *
 * Catatan: Laravel Eloquent menggunakan PDO prepared statements secara
 * default (safe), tapi ilike dengan interpolasi string bisa rawan jika
 * input tidak dibersihkan. Middleware ini menambahkan layer tambahan.
 */
class SanitizeInput
{
    /**
     * Pola-pola SQL injection yang diblokir.
     */
    private array $sqlInjectionPatterns = [
        '/\b(UNION\s+SELECT|INSERT\s+INTO|DROP\s+TABLE|DELETE\s+FROM|UPDATE\s+\w+\s+SET|EXEC(\s|\()|EXECUTE(\s|\()|CAST\s*\(|CONVERT\s*\(|randomblob\s*\(|BENCHMARK\s*\(|SLEEP\s*\(|WAITFOR\s+DELAY)\b/i',
        '/(\bOR\b\s+[\'\d]+=[\'\d]+|--\s|\/\*.*\*\/|;\s*(DROP|DELETE|INSERT|UPDATE|CREATE|ALTER|EXEC))/i',
        '/\bWHEN\s+NOT\s+NULL\s+THEN\b/i',
        '/\b(xp_cmdshell|sp_executesql|openrowset|opendatasource)\b/i',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        // Cek semua query parameters
        foreach ($request->query() as $key => $value) {
            if (is_string($value) && $this->containsSqlInjection($value)) {
                return response()->json([
                    'message' => 'Request tidak valid.'
                ], 400);
            }
        }

        // Cek input body (kecuali password)
        $sensitiveKeys = ['password', 'password_confirmation', 'current_password'];
        foreach ($request->except($sensitiveKeys) as $key => $value) {
            if (is_string($value) && $this->containsSqlInjection($value)) {
                return response()->json([
                    'message' => 'Request tidak valid.'
                ], 400);
            }
        }

        // Batasi panjang search parameter untuk mencegah DoS
        if ($request->has('search')) {
            $search = $request->input('search');
            if (is_string($search) && strlen($search) > 255) {
                $request->merge(['search' => substr($search, 0, 255)]);
            }
        }

        return $next($request);
    }

    private function containsSqlInjection(string $value): bool
    {
        foreach ($this->sqlInjectionPatterns as $pattern) {
            if (preg_match($pattern, $value)) {
                return true;
            }
        }
        return false;
    }
}
