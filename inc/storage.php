<?php
/**
 * Where uploaded photos are kept.
 *  - Vercel: Vercel Blob (public store), when BLOB_READ_WRITE_TOKEN is set
 *  - classic hosting: the uploads/ folder
 */
declare(strict_types=1);

define('BLOB_API', rtrim(getenv('VERCEL_BLOB_API_URL') ?: 'https://blob.vercel-storage.com', '/'));
const BLOB_API_VERSION = '12';

function blob_token(): string
{
    $t = getenv('BLOB_READ_WRITE_TOKEN');
    return is_string($t) ? $t : '';
}

function uses_blob(): bool
{
    return blob_token() !== '';
}

/** True when uploaded photos can be stored somewhere permanent. */
function storage_ready(): bool
{
    return uses_blob() || !ON_VERCEL;
}

function blob_request(string $method, string $url, string $body, array $headers): array
{
    if (!function_exists('curl_init')) throw new RuntimeException('cURL is not available on this server.');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => array_merge([
            'authorization: Bearer ' . blob_token(),
            'x-api-version: ' . BLOB_API_VERSION,
        ], $headers),
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res === false) throw new RuntimeException('Photo storage could not be reached: ' . $err);
    $json = json_decode((string)$res, true);
    if ($code >= 300) {
        $msg = is_array($json) ? ($json['error']['message'] ?? $json['message'] ?? '') : '';
        throw new RuntimeException('Photo storage refused the upload (' . $code . ($msg ? ': ' . $msg : '') . ').');
    }
    return is_array($json) ? $json : [];
}

/** Upload bytes to Vercel Blob; returns the public URL. */
function blob_put(string $pathname, string $bytes, string $type): string
{
    $res = blob_request('PUT', BLOB_API . '/' . ltrim($pathname, '/'), $bytes, [
        'x-vercel-blob-access: public',
        'x-content-type: ' . $type,
        'x-add-random-suffix: 1',
        'x-cache-control-max-age: 31536000',
        'content-type: application/octet-stream',
    ]);
    if (empty($res['url'])) throw new RuntimeException('Photo storage gave no address back.');
    return (string)$res['url'];
}

function blob_delete(array $urls): void
{
    $urls = array_values(array_filter($urls, 'is_blob_url'));
    if (!$urls || !uses_blob()) return;
    try {
        blob_request('POST', BLOB_API . '/delete', json_encode(['urls' => $urls]), ['content-type: application/json']);
    } catch (Throwable) {
        // Not critical: the photo is already gone from the website
    }
}

function is_blob_url(string $u): bool
{
    return (bool)preg_match('~^https://[a-z0-9.-]+\.blob\.vercel-storage\.com/~i', $u)
        || (getenv('VERCEL_BLOB_API_URL') && str_starts_with($u, BLOB_API . '/files/'));
}

/** Save a finished image file; returns the path (classic hosting) or URL (Blob) to store in the database. */
function save_image_bytes(string $name, string $bytes, string $ext): string
{
    $type = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream';
    if (uses_blob()) {
        return blob_put('uploads/' . $name, $bytes, $type);
    }
    if (ON_VERCEL) {
        throw new RuntimeException('Photo storage is not connected yet. In Vercel, add a Blob store to this project (Storage → Blob), then redeploy.');
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    if (file_put_contents(UPLOAD_DIR . '/' . $name, $bytes) === false) {
        throw new RuntimeException('Could not save the photo on the server.');
    }
    return UPLOAD_URL . '/' . $name;
}
