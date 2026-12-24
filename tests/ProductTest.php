<?php
declare(strict_types=1);

namespace Tests;

use App\Core\{Request, Validator};
use App\Models\Product;
use App\Services\{ProductException, ProductPhotoService};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/agro_' . bin2hex(random_bytes(6));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/{*,produits/*}', GLOB_BRACE) ?: [] as $f) {
            is_file($f) && unlink($f);
        }
        is_dir($this->dir . '/produits') && rmdir($this->dir . '/produits');
        rmdir($this->dir);
    }

    #[DataProvider('states')]
    public function testEtatMontreAuProducteur(string $statut, int $stock, int $reserve, string $expected): void
    {
        self::assertSame($expected, Product::state(['statut' => $statut, 'quantite_disponible' => $stock, 'quantite_reservee' => $reserve]));
    }

    public static function states(): array
    {
        return [
            ['actif', 10, 0, 'en_ligne'], ['actif', 0, 0, 'epuise'], ['actif', 5, 5, 'epuise'],
            ['hors_ligne', 10, 0, 'hors_ligne'], ['suspendu', 10, 0, 'suspendu'],
        ];
    }

    #[DataProvider('dates')]
    public function testDate(string $value, bool $valid): void
    {
        self::assertSame(!$valid, Validator::make(['d' => $value], ['d' => 'required|date|maxdate:+1 year'])->fails());
    }

    public static function dates(): array
    {
        return [['2026-12-14', true], ['2026-02-30', false], ['14/12/2026', false], ['abc', false], ['2999-01-01', false]];
    }

    public function testPhotoReduiteEtConvertieEnJpeg(): void
    {
        $this->needGd();
        $src = $this->dir . '/a.png';
        imagepng(imagecreatetruecolor(3000, 1500), $src);
        $photos = new ProductPhotoService($this->dir);
        $path = $photos->process($src);
        self::assertMatchesRegularExpression('#^produits/[0-9a-f]{32}\.jpg$#', $path);
        [$w, $h, $type] = getimagesize($this->dir . '/' . $path);
        self::assertSame([1200, 600, IMAGETYPE_JPEG], [$w, $h, $type]);
        $photos->delete($path);
        self::assertFileDoesNotExist($this->dir . '/' . $path);
    }

    public function testFichierQuiNestPasUnePhotoRefuse(): void
    {
        $this->needGd();
        file_put_contents($this->dir . '/x.jpg', '<?php echo 1;');
        $this->expectException(ProductException::class);
        (new ProductPhotoService($this->dir))->process($this->dir . '/x.jpg');
    }

    public function testSuppressionLimiteeAuDossierDesPhotos(): void
    {
        file_put_contents($this->dir . '/secret.txt', 'x');
        (new ProductPhotoService($this->dir))->delete('../' . basename($this->dir) . '/secret.txt');
        self::assertFileExists($this->dir . '/secret.txt');
    }

    public function testFormulaireTropLourdDetecte(): void
    {
        $server = ['CONTENT_LENGTH' => '9000000', 'CONTENT_TYPE' => 'multipart/form-data; boundary=x'];
        self::assertTrue(Request::make('POST', '/producteur/publier', [], [], $server)->isTooLarge());
        self::assertFalse(Request::make('POST', '/producteur/publier', ['nom' => 'x'], [], $server)->isTooLarge());
    }

    private function needGd(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('Extension gd absente.');
        }
    }
}
