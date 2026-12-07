<?php

namespace App\Mcp;

use GuzzleHttp\Psr7\Uri;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Psr\Http\Message\UriInterface;
use Throwable;

/**
 * Turns a file argument (https link, data: URI or base64) into an upload the
 * admin controllers accept, so it goes through the same checks as a form upload.
 */
class Files
{
    public const MAX_BYTES = 15 * 1024 * 1024;

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'image/svg+xml' => 'svg', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico',
        'application/pdf' => 'pdf', 'text/csv' => 'csv', 'text/plain' => 'txt',
    ];

    /** @var list<string> temporary files removed when the request ends */
    private static array $temp = [];

    public static function upload(string $value, string $name = 'file'): UploadedFile
    {
        $value = trim($value);

        if (preg_match('#^https?://#i', $value)) {
            [$bytes, $mime] = self::download($value);
            $name = basename((string) parse_url($value, PHP_URL_PATH)) ?: $name;
        } elseif (preg_match('#^data:([\w.+/-]+)?(;[\w=-]+)*;base64,(.*)$#s', $value, $m)) {
            $bytes = base64_decode(preg_replace('/\s+/', '', $m[3]), true);
            $mime = $m[1] ?: null;
        } else {
            $bytes = base64_decode(preg_replace('/\s+/', '', $value), true);
            $mime = null;
        }

        if ($bytes === false || $bytes === '' || $bytes === null) {
            throw new ToolError("“{$name}” is not a valid https link, data: URI or base64 file.");
        }
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new ToolError("“{$name}” is larger than 15 MB.");
        }

        $dir = storage_path('app/mcp-uploads');
        File::ensureDirectoryExists($dir);
        $path = $dir.'/'.Str::random(24);
        file_put_contents($path, $bytes);
        self::$temp[] = $path;

        // Trust the bytes, not the claimed type.
        $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: $mime;
        if ($detected === 'text/plain' && $mime && str_contains($mime, 'svg')) {
            $detected = 'image/svg+xml';
        }
        $extension = self::EXTENSIONS[$detected] ?? (pathinfo($name, PATHINFO_EXTENSION) ?: 'bin');
        $name = Str::limit(pathinfo($name, PATHINFO_FILENAME) ?: 'file', 80, '').'.'.$extension;

        return new UploadedFile($path, $name, $detected, null, true);
    }

    /** Deletes temporary copies that the controllers did not move into uploads/. */
    public static function cleanUp(): void
    {
        foreach (self::$temp as $path) {
            @unlink($path);
        }
        self::$temp = [];
    }

    /** @return array{0: string, 1: ?string} */
    private static function download(string $url): array
    {
        self::assertPublic(new Uri($url));

        try {
            $response = Http::timeout(20)->connectTimeout(8)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; SiteAdminConnector/1.0)'])
                ->withOptions([
                    'allow_redirects' => ['max' => 3, 'protocols' => ['http', 'https'], 'on_redirect' => fn ($request, $response, UriInterface $uri) => self::assertPublic($uri)],
                    'stream' => true,
                ])
                ->get($url);
        } catch (ToolError $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ToolError('Could not download '.$url.': '.Str::limit($e->getMessage(), 200));
        }

        if (! $response->successful()) {
            throw new ToolError("Could not download {$url} (HTTP {$response->status()}).");
        }

        $body = $response->toPsrResponse()->getBody();
        $bytes = '';
        while (! $body->eof()) {
            $bytes .= $body->read(1024 * 256);
            if (strlen($bytes) > self::MAX_BYTES) {
                throw new ToolError("{$url} is larger than 15 MB.");
            }
        }

        return [$bytes, strtok((string) $response->header('Content-Type'), ';') ?: null];
    }

    /** No downloads from the server itself or the private network. */
    private static function assertPublic(UriInterface $uri): void
    {
        $host = trim($uri->getHost(), '[]');
        if (! in_array(strtolower($uri->getScheme()), ['http', 'https'], true) || $host === '') {
            throw new ToolError('Only http(s) links can be downloaded.');
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : array_merge(
            array_column(@dns_get_record($host, DNS_A) ?: [], 'ip'),
            array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'),
        );
        if (! $ips) {
            $ips = array_filter([gethostbyname($host)], fn ($ip) => $ip !== $host);
        }
        if (! $ips) {
            throw new ToolError("Could not find the address {$host}.");
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new ToolError("Links to private or local addresses ({$host}) are not allowed.");
            }
        }
    }
}
