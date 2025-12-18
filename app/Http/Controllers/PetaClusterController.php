<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

class PetaClusterController extends Controller
{
    public function index()
    {
        try {
            // Path GeoJSON hasil
            $geojsonPath = public_path('data/hasil_klaster.geojson');

            if (!File::exists($geojsonPath)) {
                abort(404, "File GeoJSON tidak ditemukan di: $geojsonPath");
            }

            // Baca dan decode GeoJSON
            $geojsonData = json_decode(File::get($geojsonPath), true);

            $features = $geojsonData['features'] ?? [];

            // Hitung statistik zona
            $zonaBerat = 0;
            $zonaSedang = 0;
            $zonaRingan = 0;

            // Buat data tabel berdasarkan properties GeoJSON
            $tabelData = collect($features)->map(function ($feature) use (&$zonaBerat, &$zonaSedang, &$zonaRingan) {
                $p = $feature['properties'] ?? [];

                // pastikan cluster_ranked numeric
                $clusterRanked = isset($p['cluster_ranked']) ? (int) $p['cluster_ranked'] : null;

                // mapping tingkat kecelakaan
                if ($clusterRanked === 2) {
                    $tingkat = 'Berat';
                    $zonaBerat++;
                } elseif ($clusterRanked === 1) {
                    $tingkat = 'Sedang';
                    $zonaSedang++;
                } else {
                    // treat null/0/others as Ringan
                    $tingkat = 'Ringan';
                    $zonaRingan++;
                }

                return [
                    'kecamatan' => $p['KECAMATAN'] ?? ($p['kecamatan'] ?? '-'),
                    'jumlah_meninggal_dunia' => $p['jumlah_meninggal_dunia'] ?? 0,
                    'jumlah_luka_berat' => $p['jumlah_luka_berat'] ?? 0,
                    'jumlah_luka_ringan' => $p['jumlah_luka_ringan'] ?? 0,

                    'total_korban' => $p['total_korban'] ?? (
                        ($p['jumlah_meninggal_dunia'] ?? 0) +
                        ($p['jumlah_luka_berat'] ?? 0) +
                        ($p['jumlah_luka_ringan'] ?? 0)
                    ),

                    'jumlah_kejadian' => $p['jumlah_kejadian'] ?? 0,
                    'tingkat_kecelakaan' => $tingkat,
                    'cluster_ranked' => $clusterRanked,
                ];
            });

            // ringkasan total lokasi
            $totalLokasi = $tabelData->count();

            // juga sediakan dataCluster jika blade lama memanggilnya
            $dataCluster = $tabelData;

            /* ======================================================
               TAMBAHAN: Ekstraksi polygon untuk batas Kabupaten
            ====================================================== */

            $kabupatenPolygons = [];

            foreach ($features as $feature) {
                if (!isset($feature['geometry'])) continue;

                $geom = $feature['geometry'];

                if ($geom['type'] === "Polygon") {
                    $kabupatenPolygons[] = $geom['coordinates'];
                } elseif ($geom['type'] === "MultiPolygon") {
                    foreach ($geom['coordinates'] as $poly) {
                        $kabupatenPolygons[] = $poly;
                    }
                }
            }

            /* ====================================================== */

            return view('pages.peta-cluster', [
                'geojson' => json_encode($geojsonData),
                'tabelData' => $tabelData,
                'dataCluster' => $dataCluster,
                'totalLokasi' => $totalLokasi,
                'zonaBerat' => $zonaBerat,
                'zonaSedang' => $zonaSedang,
                'zonaRingan' => $zonaRingan,

                // Tambahan dikirim ke view
                'kabupatenPolygons' => $kabupatenPolygons,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal memuat data peta: ' . $e->getMessage()
            ], 500);
        }
    }
}
