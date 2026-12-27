<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\AppUrl;
use App\Core\Controller;
use App\Core\Request;

final class ProductApiController extends Controller
{
    public function uploadImage(Request $request): void
    {
        $dataUrl = (string)$request->input('image_data', '');
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $dataUrl, $matches)) {
            $this->json(['ok' => false, 'message' => 'Format gambar tidak valid (gunakan JPG/PNG/WebP).'], 422);
            return;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '' || strlen($binary) > 819200) {
            $this->json(['ok' => false, 'message' => 'Ukuran gambar terlalu besar (maksimal 800 KB per foto).'], 422);
            return;
        }

        $imgInfo = @getimagesizefromstring($binary);
        if ($imgInfo === false) {
            $this->json(['ok' => false, 'message' => 'File gambar tidak valid.'], 422);
            return;
        }

        $extMap = [
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG  => 'png',
            IMAGETYPE_WEBP => 'webp',
        ];
        $ext = $extMap[$imgInfo[2] ?? 0] ?? null;
        if ($ext === null) {
            $this->json(['ok' => false, 'message' => 'Tipe gambar tidak didukung.'], 422);
            return;
        }

        $uploadDir = dirname(__DIR__, 3) . '/public/uploads/products';
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $this->json(['ok' => false, 'message' => 'Gagal menyiapkan folder upload produk.'], 500);
            return;
        }

        $fileName = 'prd_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@file_put_contents($uploadDir . '/' . $fileName, $binary) === false) {
            $this->json(['ok' => false, 'message' => 'Gagal menyimpan file gambar produk.'], 500);
            return;
        }

        $relPath = 'uploads/products/' . $fileName;
        $base = AppUrl::baseUrl();
        $url = ($base === '' ? '' : $base) . '/' . $relPath;

        $this->json([
            'ok'   => true,
            'path' => $relPath,
            'url'  => $url,
        ]);
    }
}
