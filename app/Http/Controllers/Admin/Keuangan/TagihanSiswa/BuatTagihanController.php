<?php

namespace App\Http\Controllers\Admin\Keuangan\TagihanSiswa;

use App\Http\Controllers\Controller;
use App\Models\mst_kelas;
use App\Models\mst_tagihan;
use App\Models\mst_thn_aka;
use App\Models\u_akun;
use App\Models\u_daftar_harga;
use App\Models\scctbill;
use App\Models\scctbill_detail;
use App\Models\scctcust;
use App\Models\ValidationMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BuatTagihanController extends Controller
{
    private string $title = 'Keuangan';
    private string $mainTitle = 'Tagihan Siswa';
    private string $dataTitle = 'Buat Tagihan';
    private string $showTitle = 'Buat Tagihan';

    private ?string $unitScope = null;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Auth::check()) {
                $user = Auth::user();
                $this->unitScope = $user->unit;
            }
            return $next($request);
        });
    }

    public function index()
    {
        $data['title'] = $this->title;
        $data['mainTitle'] = $this->mainTitle;
        $data['dataTitle'] = $this->dataTitle;
        $data['showTitle'] = $this->showTitle;

        $data['thn_aka'] = mst_thn_aka::orderBy('thn_aka', 'desc')->get();
        $data['kelas'] = mst_kelas::when($this->unitScope, function ($query) {
            $query->where("unit", $this->unitScope);
        })
            ->orderByRaw("CASE WHEN kelas REGEXP '^[0-9]+$' THEN 0 ELSE 1 END, kelas")
            ->get();
        // Ikut SIKEU lama: dropdown Tagihan dari mst_tagihan (BULAN JANUARI, dll)
        $data['tagihan'] = mst_tagihan::select(['urut', 'tagihan', 'kode'])
            ->orderByRaw("
                CASE
                    WHEN kode BETWEEN '07' AND '12' THEN 0
                    WHEN kode BETWEEN '01' AND '06' THEN 1
                    ELSE 2
                END,
                kode ASC
            ")
            ->get();

        return view('admin.keuangan.tagihan_siswa.buat_tagihan.index_new', $data);
    }

    public function getColumn()
    {
        return [
            [
                'data' => 'check',
                'name' => "<input type='checkbox' class='form-check-input' id='check-all'>",
                'className' => 'text-center',
                'input' => 'check',
                "targets" => 0
            ],
            ['data' => 'kode', 'name' => 'Kode', 'searchable' => true, 'orderable' => true],
            ['data' => 'nama_post', 'name' => 'Nama Post', 'searchable' => true, 'orderable' => true],
            ['data' => 'nama_tagihan', 'name' => 'Nama Tagihan', 'searchable' => true, 'orderable' => true],
            ['data' => 'nominal', 'name' => 'Nominal', 'input' => 'text', 'currency' => true],
            ['data' => 'potongan', 'name' => 'Potongan', 'input' => 'text', 'currency' => true],
            ['data' => 'cicilan', 'name' => 'Cicilan', 'input' => 'text', 'currency' => false],
        ];
    }

    public function getData(Request $request)
    {
        return response()->json([
            "draw" => intval($request->get('draw')),
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => [],
        ]);
    }

    public function getColumnSiswa()
    {
    }

    public function getDataSiswa(Request $request)
    {
    }

    public function getSiswa(Request $request)
    {
        $kelasId = $request->kelas != 'all' ? $request->kelas ?? null : null;
        $thn_aka = $request->angkatan != 'all' ? trim((string) ($request->angkatan ?? '')) : '';
        $thn_aka = $thn_aka === '' ? null : $thn_aka;

        $nis = null;
        $nama = null;
        if (isset($request->cari_siswa) && $request->cari_siswa) {
            is_numeric($request->cari_siswa)
                ? $nis = '%' . $request->cari_siswa . '%'
                : $nama = '%' . $request->cari_siswa . '%';
        }

        $select = [
            'scctcust.CUSTID',
            'scctcust.nocust as nis',
            'scctcust.NUM2ND as nomor_pendaftaran',
            'scctcust.nmcust as nama',
            'scctcust.CODE02',
            'scctcust.CODE03',
            'scctcust.DESC02',
            'scctcust.DESC03',
            'scctcust.DESC04 as angkatan',
        ];

        $query = scctcust::query()
            ->when($this->unitScope, fn ($q) => $q->where('scctcust.CODE02', $this->unitScope));

        $hasAnyFilter = $kelasId || $thn_aka || $nis || $nama;
        if (!$hasAnyFilter) {
            return response()->json(['data' => []]);
        }

        if ($request->boolean('siswa_only')) {
            $query->when($nis, function ($q, $nis) {
                return $q->where(function ($q2) use ($nis) {
                    $q2->where('scctcust.nocust', 'like', $nis)
                        ->orWhere('scctcust.NUM2ND', 'like', $nis);
                });
            })
            ->when($nama, fn ($q, $nama) => $q->where('scctcust.nmcust', 'like', $nama))
            ->when($thn_aka, function ($q) use ($thn_aka) {
                $normalized = str_replace([' ', '-'], ['', '/'], trim($thn_aka));
                $q->whereRaw(
                    'REPLACE(REPLACE(TRIM(scctcust.DESC04), " ", ""), "-", "/") = ?',
                    [$normalized]
                );
            });
        } else {
            $query->when($kelasId, fn ($q, $id) => $q->where('scctcust.CODE03', '=', $id))
                ->when($thn_aka, function ($q) use ($thn_aka) {
                    $normalized = str_replace([' ', '-'], ['', '/'], trim($thn_aka));
                    $q->whereRaw(
                        'REPLACE(REPLACE(TRIM(scctcust.DESC04), " ", ""), "-", "/") = ?',
                        [$normalized]
                    );
                })
                ->when($nis, function ($q, $n) {
                    $q->where(function ($q2) use ($n) {
                        $q2->where('scctcust.nocust', 'like', $n)
                            ->orWhere('scctcust.NUM2ND', 'like', $n);
                    });
                })
                ->when($nama, fn ($q, $n) => $q->where('scctcust.nmcust', 'like', $n));
        }

        if ($request->boolean('debug')) {
            $debugQuery = (clone $query)->select($select);
            $sql = $debugQuery->toSql();
            $bindings = $debugQuery->getBindings();
            $sample = scctcust::query()
                ->when($this->unitScope, fn ($q) => $q->where('scctcust.CODE02', $this->unitScope))
                ->select('CODE02', 'CODE03', 'DESC02', 'DESC03', 'DESC04', DB::raw('COUNT(*) as n'))
                ->groupBy('CODE02', 'CODE03', 'DESC02', 'DESC03', 'DESC04')
                ->orderBy('DESC04', 'desc')
                ->limit(30)
                ->get();
            return response()->json([
                'input' => [
                    'kelas' => $kelasId,
                    'angkatan' => $thn_aka,
                    'unitScope' => $this->unitScope,
                    'cari_siswa' => $request->cari_siswa,
                    'siswa_only' => $request->siswa_only,
                ],
                'sql' => $sql,
                'bindings' => $bindings,
                'sample' => $sample,
                'kelas_in_mst_kelas' => mst_kelas::where('id', $kelasId)->first(),
            ]);
        }

        $siswa = $query->select($select)
            ->orderBy('scctcust.nocust', 'asc')
            ->limit(500)
            ->get()
            ->map(function ($item) {
                return [
                    'CUSTID' => $item->CUSTID,
                    'nis' => $item->nis,
                    'nomor_pendaftaran' => $item->NUM2ND,
                    'nama' => $item->nama,
                    'CODE02' => $item->CODE02,
                    'CODE03' => $item->CODE03,
                    'kelas' => trim(($item->DESC02 ?? '') . ' ' . ($item->DESC03 ?? '')),
                    'jenjang' => $item->DESC02,
                    'angkatan' => $item->angkatan,
                ];
            });

        return response()->json(['data' => $siswa]);
    }

    public function getMasterHarga(Request $request)
    {
        $data = [];
        $thn_aka = $request->thn_aka != 'all' ? trim((string) ($request->thn_aka ?? '')) : '';
        $thn_aka = $thn_aka === '' ? null : $thn_aka;
        // Ikut SIKEU lama: Master Harga by tahun angkatan saja (kelas opsional, default tidak dipakai).
        $kelas = $request->kelas != 'all' ? $request->kelas ?? null : null;
        if ($kelas === '' || $kelas === null) {
            $kelas = null;
        }

        $select = [
            'u_daftar_harga.urut',
            'u_daftar_harga.thn_masuk as tahun_masuk',
            'u_daftar_harga.KodeAkun as kode_akun',
            'u_akun.NamaAkun as nama_akun',
            'u_daftar_harga.nominal as nominal',
        ];

        if ($thn_aka) {
            $normalized = str_replace([' ', '-'], ['', '/'], $thn_aka);

            $data = u_akun::query()
                ->join('u_daftar_harga', 'u_daftar_harga.KodeAkun', '=', 'u_akun.KodeAkun')
                ->whereNotNull('u_daftar_harga.KodeAkun')
                ->whereRaw(
                    'REPLACE(REPLACE(TRIM(u_daftar_harga.thn_masuk), " ", ""), "-", "/") LIKE ?',
                    ['%' . $normalized . '%']
                )
                ->when($kelas, function ($query, $kelas) {
                    return $query->where(function ($q) use ($kelas) {
                        $q->where('u_daftar_harga.kode_prod', 'like', $kelas)
                            ->orWhereNull('u_daftar_harga.kode_prod')
                            ->orWhere('u_daftar_harga.kode_prod', '=', '');
                    });
                })
                ->select($select)
                ->orderBy('u_daftar_harga.KodeAkun', 'asc')
                ->orderBy('u_daftar_harga.nominal', 'asc')
                ->get()
                ->toArray();
        }

        return response()->json([
            'data' => $data,
        ]);
    }


    public function store(Request $request)
    {
        $request->merge([
            'nama_tagihan' => $this->resolveNamaTagihan($request),
        ]);

        $request->validate([
            'tahun_pelajaran' => ['required', 'regex:/^\d{4}\/\d{4}(?:\s*-\s*(GANJIL|GENAP))?$/'],
            'tahun_angkatan' => ['required', 'regex:/^\d{4}\/\d{4}(?:\s*-\s*(GANJIL|GENAP))?$/'],
            'kelas' => ['nullable'],
            'siswa' => ['required', 'array', 'min:1'],
            'fungsi' => ['required', 'regex:/^\d{6}$/'],
            'nama_tagihan' => ['required', 'string'],
            'tagihan' => ['required', 'array', 'min:1'],
            'tagihan.*.tagihan' => ['required'],
            'tagihan.*.nominal' => ['required', 'regex:/^[0-9]+(\.[0-9]{3})*$/', 'not_in:0'],
        ], ValidationMessage::messages(), array_merge(ValidationMessage::attributes(), [
            'nama_tagihan' => 'Nama Tagihan',
        ]));

        $tahun_angkatan = mst_thn_aka::where('thn_aka', $request->tahun_angkatan)->value('thn_aka');
        if (!$tahun_angkatan) {
            return response()->json(['message' => 'Tahun angkatan tidak valid'], 422);
        }

        $tahun_pelajaran_val = mst_thn_aka::where('thn_aka', $request->tahun_pelajaran)->value('thn_aka');
        if (!$tahun_pelajaran_val || !preg_match('/\d{4}\/\d{4}/', $tahun_pelajaran_val, $matches)) {
            return response()->json(['message' => 'Tahun pelajaran tidak valid'], 422);
        }
        $tahun_pelajaran_bta = $matches[0];

        $tahun_pelajaran = $request->input('tahun_pelajaran');
        $kelas = $request->input('kelas');
        if ($kelas === null || $kelas === '' || $kelas === 'all') {
            $kelas = null;
        }
        $kodeAkunList = collect($request->input('tagihan', []))
            ->pluck('tagihan')
            ->filter()
            ->values()
            ->all();

        $normalizedAngkatan = str_replace([' ', '-'], ['', '/'], trim((string) $tahun_angkatan));
        $tagihans = u_daftar_harga::leftJoin('u_akun', 'u_akun.KodeAkun', '=', 'u_daftar_harga.KodeAkun')
            ->whereIn('u_daftar_harga.KodeAkun', $kodeAkunList)
            ->whereRaw(
                'REPLACE(REPLACE(TRIM(u_daftar_harga.thn_masuk), " ", ""), "-", "/") LIKE ?',
                ['%' . $normalizedAngkatan . '%']
            )
            ->select('u_daftar_harga.KodeAkun', 'u_akun.NamaAkun')
            ->get()
            ->unique('KodeAkun')
            ->values();

        if ($tagihans->isEmpty()) {
            return response()->json(['message' => 'Tagihan tidak ditemukan di Master Harga untuk angkatan ini'], 422);
        }
        $foundKodes = $tagihans->pluck('KodeAkun')->map(fn ($v) => (string) $v)->all();
        $missing = collect($kodeAkunList)->map(fn ($v) => (string) $v)->diff($foundKodes);
        if ($missing->isNotEmpty()) {
            return response()->json(['message' => 'Sebagian post tidak ditemukan di Master Harga, silahkan muat ulang halaman!'], 422);
        }

        $billNm = trim((string) $request->nama_tagihan);
        if (!mst_tagihan::where('tagihan', $billNm)->exists()) {
            return response()->json([
                'message' => 'Tagihan "' . $billNm . '" tidak ditemukan di master tagihan (mst_tagihan).',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $siswas = scctcust::whereIn('CUSTID', $request->input('siswa'))->get();
            if ($siswas->isEmpty()) return response()->json(['message' => 'Siswa tidak ditemukan'], 422);
            if (count($request->input('siswa')) != $siswas->count()) return response()->json(['message' => 'Jumlah siswa yang dipilih tidak sesuai dengan jumlah data, silahkan muat ulang halaman!'], 422);


            foreach ($siswas as $siswa) {
                $tagihanSiswaTerbaru = scctbill::where('CUSTID', $siswa->CUSTID)
                    ->select('CUSTID', 'FUrutan', 'BILLAC', 'BILLCD')
                    ->orderBy('FUrutan', 'DESC')
                    ->first();

                $urut = $tagihanSiswaTerbaru ? $tagihanSiswaTerbaru['FUrutan'] + 1 : 1;
                $billCD = date('Y') . '/i' . date('m') . '-' . ($urut + 1);

                foreach ($request->input('tagihan') as $item) {
                    $nominal = str_replace('.', '', $item['nominal']);
                    if (!is_numeric($nominal)) {
                        return response()->json(['message' => 'Nominal tidak boleh kosong'], 422);
                    }

                    $post = $tagihans->firstWhere('KodeAkun', $item['tagihan']);
                    if (!$post) return response()->json(['message' => 'Post tidak ditemukan'], 422);

                    $tahun = substr($request->fungsi, 0, 4);
                    $bulan = substr($request->fungsi, 4, 2);

                    $bill = scctbill::firstOrCreate([
                        'CUSTID' => $siswa->CUSTID,
                        'BILLAC' => $request->fungsi,
                        'BILLCD' => $billCD,
                        'BILLNM' => $billNm,
                    ], [
                        'BILLAM' => 0,
                        'PAIDST' => 0,
                        'FUrutan' => $urut,
                        'FTGLTagihan' => now(),
                        'FSTSBolehBayar' => 1,
                        'BTA' => $tahun_pelajaran_bta,
                    ]);

                    $bill->increment('BILLAM', (int) $nominal);

                    scctbill_detail::create([
                        'KodePost' => $post->KodeAkun,
                        'CUSTID' => $bill->CUSTID,
                        'BILLAM' => (int) $nominal,
                        'tahun' => $tahun,
                        'periode' => $bulan,
                        'BILLCD' => $bill->BILLCD,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['message' => 'Tagihan telah dibuat']);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Data gagal dibuat', 'error' => $e], 422);
        }
    }

    /**
     * Nama tagihan dari dropdown mst_tagihan (ikut SIKEU lama).
     */
    private function resolveNamaTagihan(Request $request): ?string
    {
        $nama = trim((string) $request->input('nama_tagihan', ''));
        if ($nama === '') {
            return null;
        }

        return mst_tagihan::where('tagihan', $nama)->value('tagihan') ?? $nama;
    }
}
