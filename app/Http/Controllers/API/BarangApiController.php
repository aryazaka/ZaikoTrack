<?php

namespace App\Http\Controllers\API; // Adjusted namespace to match directory casing

use App\Http\Controllers\Controller;
use App\Http\Resources\BarangResource;
use App\Models\Barang;
use App\Models\Inventaris;
use App\Models\DetailPeminjaman;
use Illuminate\Support\Facades\Http; // Added for external API calls

class BarangApiController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $barang = Barang::all(); // Tidak menggunakan eager loading

        return response()->json([
            'success' => true,
            'data' => BarangResource::collection($barang), // Menggunakan resource
        ], 200);
    }
    /**
     * Fetch barang details from the central Sarpras Pusat API.
     *
     * @param  string  $kodeUnik
     * @return \Illuminate\Http\JsonResponse
     */
    public function fetchFromPusat($kodeUnik)
    {
        $sarprasPusatApiUrl = 'https://be-sarpras.aryajaka.site/inventarisasi-kib/by-kode-barang/';

        try {
            $response = Http::get($sarprasPusatApiUrl . $kodeUnik);

            if ($response->successful()) {
                $data = $response->json();

                // Assuming the central API returns directly the data needed
                // with fields: kodeUnik, namaBarang, spesifikasi, merk, foto
                // And qrCode field which we don't need to store.
                if (isset($data['data'])) {
                    return response()->json([
                        "success" => true,
                        "message" => "Data retrieved from Sarpras Pusat",
                        "data" => [
                            "kodeUnik" => $data['data']['kodeUnik'] ?? $kodeUnik,
                            "namaBarang" => $data['data']['namaBarang'] ?? null,
                            "spesifikasi" => $data['data']['spesifikasi'] ?? null,
                            "merk" => $data['data']['merk'] ?? null,
                            "foto" => $data['data']['foto'] ?? null,
                        ]
                    ]);
                } else {
                    return response()->json([
                        "success" => false,
                        "message" => "Data format invalid from Sarpras Pusat",
                        "data" => null
                    ], 404);
                }
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "Failed to fetch data from Sarpras Pusat. Status: " . $response->status(),
                    "data" => null
                ], $response->status());
            }
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while fetching data: " . $e->getMessage(),
                "data" => null
            ], 500);
        }
    }

    /**
     * Get all barang from "pusat" for monitoring purposes.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function monitorBarangPusat()
    {
        // Get all barang that are from "pusat"
        $barangsFromPusat = Barang::where('is_from_pusat', true)
            ->with(['inventaris.ruangan']) // Load inventaris and ruangan
            ->get();

        $responseData = $barangsFromPusat->map(function ($barang) {
            $inventaris = $barang->inventaris->first(); // Assuming one barang is one inventaris item

            if (!$inventaris) {
                return null;
            }

            $borrow = DetailPeminjaman::where('id_inventaris', $inventaris->id_inventaris)
                ->where('status', 'dipinjam')
                ->latest()
                ->first();

            $status = $borrow ? $borrow->status : 'tersedia';


            return [
                "kodeBarang" => $barang->kode_barang,
                "namaBarang" => $barang->nama_barang,
                "spesifikasi" => $barang->spesifikasi,
                "merk" => $barang->merek,
                "ruangan" => $inventaris->ruangan ? $inventaris->ruangan->nama_ruangan : null,
                "status" => $status,
                "kondisi" => $inventaris->kondisi_barang,
                "foto" => $barang->foto,
            ];
        })->filter()->values(); // filter() removes nulls, values() resets array keys

        return response()->json([
            "success" => true,
            "message" => "Request successful",
            "data" => $responseData
        ]);
    }
}
