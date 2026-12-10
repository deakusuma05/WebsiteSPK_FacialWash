<?php

namespace App\Services;

use App\Models\Criterion;
use App\Models\DatasetVersion;
use App\Models\Product;
use App\Models\ProductEvaluation;
use App\Models\SawSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class ImportExportService
{
    /**
     * Export a specific SawSession's immutable snapshot into an XLSX (multi-sheet) or CSV temporary file.
     *
     * @return string Absolute path to generated temporary export file
     */
    public function exportSawSession(SawSession $sawSession, string $format = 'xlsx'): string
    {
        $format = strtolower($format);
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            throw new InvalidArgumentException("Format ekspor tidak didukung: {$format}.");
        }

        $snap = $sawSession->calculation_snapshot;
        if (! is_array($snap) || empty($snap['rankings'])) {
            throw new InvalidArgumentException("Snapshot sesi SAW {$sawSession->session_code} belum tersedia.");
        }

        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filePath = $dir . '/' . $sawSession->session_code . '_' . uniqid() . '.' . $format;
        $criteria = $snap['criteria'] ?? [];
        $cCodes = array_map(fn ($c) => $c['code'], $criteria);
        $rankings = $snap['rankings'] ?? [];

        if ($format === 'csv') {
            $writer = new CsvWriter();
            $writer->openToFile($filePath);

            $writer->addRow(Row::fromValues(['Sesi SAW', $sawSession->session_code, $sawSession->name]));
            $writer->addRow(Row::fromValues(['Versi Dataset', $snap['dataset_version']['version_code'] ?? '-', 'Sesi AHP', $snap['ahp_session']['session_code'] ?? '-']));
            $writer->addRow(Row::fromValues(['Status Simulasi', $sawSession->is_simulation ? 'SIMULASI' : 'TERVALIDASI']));
            $writer->addRow(Row::fromValues([]));

            $header = array_merge(
                ['Peringkat', 'Status Seri', 'Kode Produk', 'Nama Produk', 'Brand'],
                array_map(fn ($c) => "Skor {$c}", $cCodes),
                array_map(fn ($c) => "Normalisasi {$c}", $cCodes),
                array_map(fn ($c) => "Kontribusi {$c}", $cCodes),
                ['Nilai Preferensi (Vi)', 'Kriteria Dominan']
            );
            $writer->addRow(Row::fromValues($header));

            foreach ($rankings as $row) {
                $line = [
                    (int) $row['rank_position'],
                    ! empty($row['is_tied']) ? 'Seri' : 'Tunggal',
                    (string) $row['code'],
                    (string) $row['name'],
                    (string) ($row['brand_name'] ?? ''),
                ];
                foreach ($cCodes as $c) {
                    $line[] = (float) ($row['raw_scores'][$c] ?? 0);
                }
                foreach ($cCodes as $c) {
                    $line[] = round((float) ($row['normalized'][$c] ?? 0), 10);
                }
                foreach ($cCodes as $c) {
                    $line[] = round((float) ($row['contributions'][$c] ?? 0), 10);
                }
                $line[] = round((float) $row['preference_score'], 10);
                $line[] = (string) ($row['dominant_criterion_code'] ?? '');
                $writer->addRow(Row::fromValues($line));
            }

            $writer->close();

            return $filePath;
        }

        // Multi-sheet XLSX export
        $writer = new XlsxWriter();
        $writer->openToFile($filePath);

        // Sheet 1: Ringkasan & Bobot
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Ringkasan_Bobot');
        $writer->addRow(Row::fromValues(['Kode Sesi SAW', $sawSession->session_code]));
        $writer->addRow(Row::fromValues(['Nama Sesi', $sawSession->name]));
        $writer->addRow(Row::fromValues(['Versi Dataset', $snap['dataset_version']['version_code'] ?? '-']));
        $writer->addRow(Row::fromValues(['Sesi AHP', $snap['ahp_session']['session_code'] ?? '-']));
        $writer->addRow(Row::fromValues(['Consistency Ratio (CR)', (float) ($snap['ahp_session']['cr'] ?? 0)]));
        $writer->addRow(Row::fromValues(['Status Simulasi', $sawSession->is_simulation ? 'SIMULASI' : 'TERVALIDASI']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Kode Kriteria', 'Nama Kriteria', 'Atribut', 'Pembagi Dinamis', 'Bobot AHP']));

        foreach ($criteria as $c) {
            $code = $c['code'];
            $writer->addRow(Row::fromValues([
                $code,
                $c['name'],
                strtoupper((string) $c['attribute']),
                (float) ($snap['dividers'][$code] ?? 0),
                (float) ($snap['weights'][$code] ?? 0),
            ]));
        }

        // Sheet 2: Hasil Peringkat
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Hasil_Peringkat');
        $writer->addRow(Row::fromValues(['Peringkat', 'Status Seri', 'Kode', 'Nama Produk', 'Brand', 'Nilai Preferensi (Vi)', 'Kriteria Dominan', 'Penjelasan']));
        foreach ($rankings as $row) {
            $writer->addRow(Row::fromValues([
                (int) $row['rank_position'],
                ! empty($row['is_tied']) ? 'Seri' : 'Tunggal',
                (string) $row['code'],
                (string) $row['name'],
                (string) ($row['brand_name'] ?? ''),
                (float) $row['preference_score'],
                (string) ($row['dominant_criterion_code'] ?? ''),
                (string) ($row['explanation_summary'] ?? ''),
            ]));
        }

        // Sheet 3: Matriks Normalisasi & Kontribusi
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Normalisasi_Kontribusi');
        $writer->addRow(Row::fromValues(array_merge(
            ['Kode', 'Nama Produk'],
            array_map(fn ($c) => "X_{$c}", $cCodes),
            array_map(fn ($c) => "R_{$c}", $cCodes),
            array_map(fn ($c) => "WR_{$c}", $cCodes),
            ['Vi']
        )));

        $ordered = $rankings;
        usort($ordered, fn ($a, $b) => ($a['numeric_order'] ?? 0) <=> ($b['numeric_order'] ?? 0));
        foreach ($ordered as $row) {
            $vals = [$row['code'], $row['name']];
            foreach ($cCodes as $c) {
                $vals[] = (float) ($row['raw_scores'][$c] ?? 0);
            }
            foreach ($cCodes as $c) {
                $vals[] = (float) ($row['normalized'][$c] ?? 0);
            }
            foreach ($cCodes as $c) {
                $vals[] = (float) ($row['contributions'][$c] ?? 0);
            }
            $vals[] = (float) $row['preference_score'];
            $writer->addRow(Row::fromValues($vals));
        }

        $writer->close();

        return $filePath;
    }

    /**
     * Export the active Master Products & Decision Matrix (usable both as backup and import template).
     */
    public function exportDecisionMatrix(DatasetVersion $datasetVersion, string $format = 'xlsx'): string
    {
        $format = strtolower($format);
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            throw new InvalidArgumentException("Format ekspor tidak didukung: {$format}.");
        }

        $dir = storage_path('app/private/exports');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filePath = $dir . '/decision_matrix_' . $datasetVersion->version_code . '_' . uniqid() . '.' . $format;
        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get();
        $products = Product::with(['brand', 'evaluations' => fn ($q) => $q->where('dataset_version_id', $datasetVersion->id)])
            ->orderBy('numeric_order')
            ->get();

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($filePath);

        if ($format === 'xlsx') {
            $writer->getCurrentSheet()->setName('Matriks_Keputusan');
        }

        $header = array_merge(
            ['code', 'name', 'brand'],
            $criteria->pluck('code')->all()
        );
        $writer->addRow(Row::fromValues($header));

        foreach ($products as $product) {
            $evalByCritId = $product->evaluations->pluck('score', 'criterion_id');
            $line = [$product->code, $product->name, $product->brand?->name ?? ''];
            foreach ($criteria as $c) {
                $line[] = (int) ($evalByCritId[$c->id] ?? 0);
            }
            $writer->addRow(Row::fromValues($line));
        }

        $writer->close();

        return $filePath;
    }

    /**
     * Import and validate Decision Matrix scores from a CSV or XLSX file for the given DatasetVersion.
     *
     * @return array{updated_products:int, updated_cells:int}
     */
    public function importDecisionMatrix(
        string $filePath,
        string $extension,
        DatasetVersion $datasetVersion,
        ?int $updatedBy = null
    ): array {
        $ext = strtolower($extension);
        if (! in_array($ext, ['xlsx', 'csv'], true)) {
            throw new InvalidArgumentException('File impor wajib berformat .xlsx atau .csv.');
        }

        $reader = $ext === 'csv' ? new CsvReader() : new XlsxReader();
        $reader->open($filePath);

        $criteria = Criterion::where('is_active', true)->orderBy('display_order')->get()->keyBy('code');
        $productsByCode = Product::all()->keyBy(fn (Product $p) => strtoupper($p->code));

        $headerMap = null;
        $parsedRows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                $cells = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row->toArray());
                if (empty(array_filter($cells, fn ($v) => $v !== null && $v !== ''))) {
                    continue;
                }

                if ($headerMap === null) {
                    $headerMap = [];
                    foreach ($cells as $colIdx => $colName) {
                        $headerMap[strtoupper(trim((string) $colName))] = $colIdx;
                    }
                    if (! isset($headerMap['CODE'])) {
                        throw new InvalidArgumentException('Header file impor wajib memiliki kolom "code" dan kolom kriteria C1..C5.');
                    }
                    foreach ($criteria as $cCode => $cModel) {
                        if (! isset($headerMap[strtoupper($cCode)])) {
                            throw new InvalidArgumentException("Header kolom kriteria {$cCode} tidak ditemukan pada file impor.");
                        }
                    }
                    continue;
                }

                $code = strtoupper(trim((string) ($cells[$headerMap['CODE']] ?? '')));
                if ($code === '') {
                    continue;
                }

                $product = $productsByCode->get($code);
                if (! $product) {
                    throw new InvalidArgumentException("Baris ke-{$rowIndex}: Kode produk '{$code}' tidak terdaftar di master produk.");
                }

                $scores = [];
                foreach ($criteria as $cCode => $cModel) {
                    $rawScore = $cells[$headerMap[strtoupper($cCode)]] ?? null;
                    if ($rawScore === null || $rawScore === '' || ! is_numeric($rawScore)) {
                        throw new InvalidArgumentException("Produk {$code} memiliki nilai kosong atau bukan angka pada kriteria {$cCode}.");
                    }
                    $intScore = (int) round((float) $rawScore);
                    if (abs(((float) $rawScore) - $intScore) > 1e-6 || $intScore < $cModel->scale_min || $intScore > $cModel->scale_max) {
                        throw new InvalidArgumentException(
                            "Skor produk {$code} pada {$cCode} ({$rawScore}) berada di luar rentang skala [{$cModel->scale_min}..{$cModel->scale_max}]."
                        );
                    }
                    $scores[$cCode] = $intScore;
                }

                $parsedRows[$code] = [
                    'product' => $product,
                    'scores' => $scores,
                ];
            }
            break; // First sheet only
        }

        $reader->close();

        if (empty($parsedRows)) {
            throw new InvalidArgumentException('File impor tidak memiliki baris data produk yang valid.');
        }

        $updatedCells = 0;
        DB::transaction(function () use ($parsedRows, $criteria, $datasetVersion, $updatedBy, &$updatedCells): void {
            foreach ($parsedRows as $entry) {
                $product = $entry['product'];
                foreach ($entry['scores'] as $cCode => $score) {
                    ProductEvaluation::updateOrCreate(
                        [
                            'dataset_version_id' => $datasetVersion->id,
                            'product_id' => $product->id,
                            'criterion_id' => $criteria[$cCode]->id,
                        ],
                        [
                            'score' => $score,
                            'updated_by' => $updatedBy,
                        ]
                    );
                    $updatedCells++;
                }
            }
        });

        return [
            'updated_products' => count($parsedRows),
            'updated_cells' => $updatedCells,
        ];
    }
}
