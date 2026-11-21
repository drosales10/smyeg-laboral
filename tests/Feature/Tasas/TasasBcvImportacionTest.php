<?php

declare(strict_types=1);

namespace Tests\Feature\Tasas;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TasasBcvImportacionTest extends TestCase
{
    public function test_importa_varios_archivos_excel_en_una_sola_carga(): void
    {
        $primero = $this->archivoBcv('01012026', 100);
        $segundo = $this->archivoBcv('02012026', 200);

        $this->actingAs(User::factory()->administrador()->create())
            ->post(route('tasas.importar'), [
                'archivos' => [$primero, $segundo],
            ])
            ->assertRedirect(route('tasas.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tasas_bcv', ['fecha' => '2026-01-01', 'tasa_usd' => 100, 'fuente' => 'excel']);
        $this->assertDatabaseHas('tasas_bcv', ['fecha' => '2026-01-02', 'tasa_usd' => 200, 'fuente' => 'excel']);
    }

    private function archivoBcv(string $fecha, float $tasa): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $hoja = $spreadsheet->getActiveSheet();
        $hoja->setTitle($fecha);
        $hoja->setCellValue('B2', 'USD');
        $hoja->setCellValue('G2', $tasa);

        $ruta = tempnam(sys_get_temp_dir(), 'bcv-').'.xlsx';
        (new Xlsx($spreadsheet))->save($ruta);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile($ruta, basename($ruta), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
