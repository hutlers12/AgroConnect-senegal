<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Photos des produits et des profils. L'image reçue n'est jamais gardée telle quelle : elle est redessinée en JPEG,
 * ce qui la réduit, retire la position GPS du téléphone et neutralise tout contenu caché.
 */
final class ProductPhotoService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_PIXELS = 40_000_000;
    private const MAX_SIDE = 1200;

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? ROOT_PATH . '/public/uploads';
    }

    /**
     * @param array<string,mixed>|null $file entrée de $_FILES
     * @return string|null chemin relatif à public/uploads, ou null si aucune photo n'est envoyée
     * @throws ProductException
     */
    public function store(?array $file, string $folder = 'produits'): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new ProductException('La photo est trop lourde (5 Mo maximum).', 'photo');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new ProductException("La photo n'est pas arrivée en entier. Réessayez.", 'photo');
        }
        return $this->process((string) $file['tmp_name'], $folder);
    }

    /** Vérifie, réduit et enregistre une image locale. */
    public function process(string $source, string $folder = 'produits'): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            throw new ProductException("Les photos ne sont pas activées sur ce serveur (extension PHP « gd »).", 'photo');
        }
        if ((int) filesize($source) > self::MAX_BYTES) {
            throw new ProductException('La photo est trop lourde (5 Mo maximum).', 'photo');
        }
        $info = @getimagesize($source);
        $type = $info[2] ?? 0;
        if (!in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new ProductException('Choisissez une photo au format JPEG, PNG ou WebP.', 'photo');
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS) {
            throw new ProductException('Cette photo est trop grande. Choisissez-en une plus petite.', 'photo');
        }

        $this->raiseMemoryLimit();
        $image = @match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($source),
            IMAGETYPE_PNG  => imagecreatefrompng($source),
            IMAGETYPE_WEBP => imagecreatefromwebp($source),
        };
        if ($image === false) {
            throw new ProductException('Cette photo est illisible. Choisissez-en une autre.', 'photo');
        }

        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));   // fond blanc sous les PNG transparents
        imagecopyresampled($out, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $angle = $type === IMAGETYPE_JPEG ? $this->rotation($source) : 0;
        if ($angle !== 0) {
            $out = imagerotate($out, $angle, 0);
        }

        $dir = $this->root . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("Dossier d'envoi impossible à créer : $dir");
        }
        $name = $folder . '/' . bin2hex(random_bytes(16)) . '.jpg';
        if (!imagejpeg($out, $this->root . '/' . $name, 82)) {
            throw new \RuntimeException("Photo impossible à enregistrer : $name");
        }
        return $name;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && preg_match('#^(?:produits|profils)/[0-9a-f]{32}\.jpg$#', $path) === 1 && is_file($this->root . '/' . $path)) {
            unlink($this->root . '/' . $path);
        }
    }

    /** Les téléphones enregistrent souvent la photo couchée, avec le sens de lecture à part (EXIF). */
    private function rotation(string $source): int
    {
        if (!function_exists('exif_read_data')) {
            return 0;
        }
        $exif = @exif_read_data($source);
        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };
    }

    /** 40 Mpx décodés occupent environ 200 Mo. */
    private function raiseMemoryLimit(): void
    {
        $limit = trim((string) ini_get('memory_limit'));
        $bytes = (int) $limit * match (strtoupper(substr($limit, -1))) { 'G' => 1 << 30, 'M' => 1 << 20, 'K' => 1 << 10, default => 1 };
        if ($bytes > 0 && $bytes < 320 << 20) {
            ini_set('memory_limit', '320M');
        }
    }
}
