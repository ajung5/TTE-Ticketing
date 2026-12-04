<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleSheetDirectoryReader {
    /** Read-only Google Sheets v4 API using a service account; no new Composer dependency. */
    public function rows(): array {
        $path = (string) config('email_directory.service_account_json');
        $id = (string) config('email_directory.spreadsheet_id');
        $range = (string) config('email_directory.range');
        // Extend legacy A:P / A:Q ranges to physical R; keep the sheet and row bounds.
        $range = (string) preg_replace(
            '/((?:^|!)\$?A\$?\d*:\$?)[PQ](\$?\d*)$/i',
            '${1}R${2}',
            $range,
        );
        if (!preg_match('/^[\w\-]{20,}$/', $id) || $path === '' || !is_readable($path)) {
            throw new \RuntimeException(
                'TTE_EMAIL_SHEET_ID atau path JSON service account belum dikonfigurasi.',
            );
        }
        $account = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (
            !is_array($account) ||
            ($account['type'] ?? '') !== 'service_account' ||
            empty($account['client_email']) ||
            empty($account['private_key'])
        ) {
            throw new \RuntimeException('Service account JSON tidak lengkap.');
        }
        $now = time();
        $encode = static fn(array $data) => rtrim(
            strtr(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)), '+/', '-_'),
            '=',
        );
        $head = $encode(['alg' => 'RS256', 'typ' => 'JWT']);
        $payload = $encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets.readonly',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]);
        if (
            !openssl_sign(
                $head . '.' . $payload,
                $signature,
                $account['private_key'],
                OPENSSL_ALGO_SHA256,
            )
        ) {
            throw new \RuntimeException('Gagal menandatangani JWT Google API.');
        }
        $jwt =
            $head . '.' . $payload . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $response = Http::timeout(20)
            ->asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ])
            ->throw()
            ->json();
        $token = $response['access_token'] ?? null;
        if (!is_string($token) || $token === '') {
            throw new \RuntimeException('Token Google API tidak tersedia.');
        }
        // Fetch bounded blocks, not a single nested JSON object for the whole sheet.
        $url = 'https://sheets.googleapis.com/v4/spreadsheets/' . $id;
        return self::readChunks($range, static function (array $query) use ($url, $token): array {
            return Http::timeout(60)->withToken($token)->get($url, $query)->throw()->json();
        });
    }

    /** Read physical A:R in bounded requests; retain row positions across empty blocks. */
    public static function readChunks(string $range, callable $get, int $chunkSize = 1000): array {
        if ($chunkSize < 1 || $chunkSize > 1000) {
            throw new \InvalidArgumentException('Ukuran batch harus 1–1000 baris.');
        }
        $separator = strrpos($range, '!');
        $sheet = $separator === false ? null : substr($range, 0, $separator);
        $coordinates = $separator === false ? $range : substr($range, $separator + 1);
        if ($sheet !== null && str_starts_with($sheet, "'") && str_ends_with($sheet, "'")) {
            $sheet = str_replace("''", "'", substr($sheet, 1, -1));
        }
        if (!preg_match('/\A\$?A\$?(\d*):\$?([A-Z]+)\$?(\d*)\z/i', $coordinates, $match)) {
            throw new \RuntimeException(
                'Gunakan range A1:R atau A1:R5000 dengan nama tab yang sesuai.',
            );
        }
        $endColumn = strtoupper($match[2]);
        if (strlen($endColumn) === 1 && strcmp($endColumn, 'R') < 0) {
            throw new \RuntimeException('Range direktori harus mencakup kolom R.');
        }
        $first = $match[1] === '' ? 1 : (int) $match[1];
        $requestedLast = $match[3] === '' ? null : (int) $match[3];
        if ($first < 1 || ($requestedLast !== null && $requestedLast < $first)) {
            throw new \RuntimeException('Batas baris range direktori tidak valid.');
        }
        $meta = $get([
            'fields' => 'sheets(properties(title,index,gridProperties(rowCount,columnCount)))',
        ]);
        $properties = null;
        foreach ($meta['sheets'] ?? [] as $candidate) {
            $p = $candidate['properties'] ?? [];
            if (
                ($sheet !== null && ($p['title'] ?? null) === $sheet) ||
                ($sheet === null && (int) ($p['index'] ?? 0) === 0)
            ) {
                $properties = $p;
                break;
            }
        }
        unset($meta);
        $gridRows = (int) ($properties['gridProperties']['rowCount'] ?? 0);
        $gridColumns = (int) ($properties['gridProperties']['columnCount'] ?? 0);
        if ($gridRows < $first || $gridColumns < 18 || !isset($properties['title'])) {
            throw new \RuntimeException('Tab atau grid A:R tidak tersedia pada spreadsheet.');
        }
        $last = min($requestedLast ?? $gridRows, $gridRows);
        if ($last - $first + 1 > 100001) {
            throw new \RuntimeException(
                'Range melebihi batas 100.001 baris; batasi range setelah memeriksa seluruh data.',
            );
        }
        $quoted = "'" . str_replace("'", "''", $properties['title']) . "'!";
        $rows = [];
        for ($start = $first; $start <= $last; $start += $chunkSize) {
            $end = min($last, $start + $chunkSize - 1);
            $block = $get([
                'ranges' => $quoted . 'A' . $start . ':R' . $end,
                'fields' =>
                    'sheets(data(startRow,startColumn,rowData(values(formattedValue,effectiveValue))))',
            ]);
            $part = self::gridBlockRows($block, $start - 1, $start === $first);
            unset($block);
            $size = $end - $start + 1;
            if (count($part) > $size) {
                throw new \RuntimeException('Respons batch melebihi range yang diminta.');
            }
            foreach ($part as $row) {
                $rows[] = $row;
            }
            // Google can omit trailing empty rows. Keep positions before the next block.
            for ($i = count($part); $i < $size; $i++) {
                $rows[] = [];
            }
            unset($part);
            if ($start === $first) {
                self::validateExpiryHeader($rows[0] ?? []);
            }
        }
        while (
            count($rows) > 1 &&
            count(array_filter(end($rows), static fn($v) => trim((string) $v) !== '')) === 0
        ) {
            array_pop($rows);
        }
        if (count($rows) < 2) {
            throw new \RuntimeException('Spreadsheet tidak memiliki baris data.');
        }
        return $rows;
    }

    /** Compatibility with the previous grid response regression tests. */
    public static function gridRows(array $response): array {
        $start = (int) ($response['sheets'][0]['data'][0]['startRow'] ?? 0);
        $rows = self::gridBlockRows($response, $start, true);
        if (count($rows) < 2) {
            throw new \RuntimeException('Spreadsheet tidak memiliki baris data.');
        }
        self::validateExpiryHeader($rows[0]);
        return $rows;
    }

    private static function validateExpiryHeader(array $row): void {
        $header = array_map(
            static fn($name) => CertificateServiceRecommendation::normalizeHeader((string) $name),
            $row,
        );
        if (CertificateServiceRecommendation::expiryColumn($header) !== 17) {
            throw new \RuntimeException(
                'Header tanggal berakhir pada kolom R tidak ditemukan. Periksa tab/range A:R.',
            );
        }
    }

    private static function gridBlockRows(
        array $response,
        int $expectedStart,
        bool $hasHeader,
    ): array {
        $sheets = $response['sheets'] ?? [];
        if (count($sheets) !== 1 || count($sheets[0]['data'] ?? []) !== 1) {
            throw new \RuntimeException(
                'Range direktori harus menunjuk satu tab dan satu blok data.',
            );
        }
        $grid = $sheets[0]['data'][0];
        if (
            (int) ($grid['startColumn'] ?? 0) !== 0 ||
            (int) ($grid['startRow'] ?? 0) !== $expectedStart
        ) {
            throw new \RuntimeException('Posisi batch Google Sheets tidak sesuai range.');
        }
        $rows = [];
        foreach ($grid['rowData'] ?? [] as $rowIndex => $row) {
            $values = [];
            foreach ($row['values'] ?? [] as $column => $cell) {
                $value = $cell['effectiveValue'] ?? [];
                $display = (string) ($cell['formattedValue'] ?? ($value['stringValue'] ?? ''));
                if ((!$hasHeader || $rowIndex > 0) && $column === 17) {
                    if (isset($value['numberValue']) && is_numeric($value['numberValue'])) {
                        $display = sprintf('%.0F', floor((float) $value['numberValue']));
                    } elseif (array_key_exists('stringValue', $value)) {
                        $display = (string) $value['stringValue'];
                    } elseif (isset($value['errorValue'])) {
                        $display = '#SHEET_ERROR';
                    }
                }
                $values[$column] = $display;
            }
            $rows[] = $values;
        }
        return $rows;
    }

    /** Read-only aggregate diagnostics; never print identity or cell contents. */
    public function diagnoseExpiry(array $rows): array {
        $header = array_map(
            static fn($name) => CertificateServiceRecommendation::normalizeHeader((string) $name),
            $rows[0] ?? [],
        );
        $column = CertificateServiceRecommendation::expiryColumn($header);
        if ($column !== 17) {
            throw new \RuntimeException('Kolom R tidak ditemukan pada snapshot Google Sheets.');
        }
        $index = array_flip($header);
        $counts = [
            'source_rows' => 0,
            'r_nonempty' => 0,
            'r_valid' => 0,
            'r_invalid' => 0,
            'r_empty' => 0,
            'issued_without_date' => 0,
            'db_rows' => 0,
            'db_dates' => 0,
            'db_matched_valid_dates' => 0,
            'db_different_valid_dates' => 0,
            'db_missing_valid_dates' => 0,
        ];
        $directory = app(\App\Services\EmailDirectoryService::class);
        foreach (array_slice($rows, 1) as $row) {
            $nik = trim((string) ($row[$index['nik'] ?? -1] ?? ''));
            $nip = trim((string) ($row[$index['nip'] ?? -1] ?? ''));
            if ($nik === '' && $nip === '') {
                continue;
            }
            $counts['source_rows']++;
            $raw = trim((string) ($row[$column] ?? ''));
            $date = CertificateServiceRecommendation::normalizeDate($raw);
            $state = app(CertificateServiceRecommendation::class)->evaluate(
                (string) ($row[$index['status sertifikat'] ?? -1] ?? ''),
                $raw,
            )['state'];
            if (in_array(strtolower($raw), ['', '-', '—', 'n/a'], true)) {
                $counts['r_empty']++;
            } else {
                $counts['r_nonempty']++;
                $counts[$date === null ? 'r_invalid' : 'r_valid']++;
            }
            if ($date === null && in_array($state, ['active', 'expired', 'revoked'], true)) {
                $counts['issued_without_date']++;
            }
            if ($date !== null) {
                $identifier = preg_match('/\A[0-9]{16}\z/', $nik) ? $nik : $nip;
                $person = $directory->findByIdentifier($identifier);
                $stored = $person?->certificate_expires_at;
                $counts[
                    $stored === null
                        ? 'db_missing_valid_dates'
                        : ($stored === $date
                            ? 'db_matched_valid_dates'
                            : 'db_different_valid_dates')
                ]++;
            }
        }
        $counts['db_rows'] = \App\Models\EmailDirectory::count();
        $counts['db_dates'] = \App\Models\EmailDirectory::whereNotNull(
            'certificate_expires_at',
        )->count();
        return $counts;
    }
}
