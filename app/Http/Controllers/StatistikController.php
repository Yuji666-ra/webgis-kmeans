<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

class StatistikController extends Controller
{
    public function index()
    {
        try {
            // Path ke file GeoJSON hasil clustering
            $geojsonPath = public_path('data/hasil_klaster.geojson');

            if (!File::exists($geojsonPath)) {
                abort(404, "File GeoJSON tidak ditemukan di: $geojsonPath");
            }

            $geojsonData = json_decode(File::get($geojsonPath), true);

            if (!isset($geojsonData['features'])) {
                abort(500, "Format file GeoJSON tidak valid.");
            }

            // Inisialisasi data statistik
            $labels = [];
            $dataKejadian = [];
            $clusterCounts = [0, 0, 0]; // 0 = ringan, 1 = sedang, 2 = berat

            // Data KPI
            $totalKejadian = 0;
            $totalKorban = 0;
            $totalMeninggal = 0;
            $kecamatanTertinggi = '';
            $maxKejadian = 0;

            foreach ($geojsonData['features'] as $feature) {
                $props = $feature['properties'];

                $labels[] = $props['KECAMATAN'] ?? 'Tidak Diketahui';
                $jumlahKejadian = $props['jumlah_kejadian'] ?? 0;
                $dataKejadian[] = $jumlahKejadian;

                // Cluster
                $cluster = $props['cluster_ranked'] ?? null;
                if (in_array($cluster, [0, 1, 2])) {
                    $clusterCounts[$cluster]++;
                }

                // KPI calculations
                $totalKejadian += $jumlahKejadian;
                $totalKorban += $props['total_korban'] ?? 0;
                $totalMeninggal += $props['jumlah_meninggal_dunia'] ?? 0;

                if ($jumlahKejadian > $maxKejadian) {
                    $maxKejadian = $jumlahKejadian;
                    $kecamatanTertinggi = $props['KECAMATAN'] ?? 'Tidak Diketahui';
                }
            }

            return view('pages.statistik', [
                'labels' => $labels,
                'dataKejadian' => $dataKejadian,
                'clusterCounts' => $clusterCounts,
                // KPI
                'totalKejadian' => $totalKejadian,
                'totalKorban' => $totalKorban,
                'totalMeninggal' => $totalMeninggal,
                'kecamatanTertinggi' => $kecamatanTertinggi,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal memuat data statistik: ' . $e->getMessage(),
            ], 500);
        }
    }
}
