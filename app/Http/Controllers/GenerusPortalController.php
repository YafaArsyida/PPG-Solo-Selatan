<?php

namespace App\Http\Controllers;

use App\Exceptions\ExpiredQrTokenException;
use App\Exceptions\InvalidQrTokenException;
use App\Models\PresensiKegiatanGenerus;
use App\Services\PresensiGenerusService;
use App\Services\QrPresensiTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class GenerusPortalController extends Controller
{
    public function dashboard()
    {
        return view('GENERUS.dashboard.v_index');
    }

    public function riwayat()
    {
        return view('GENERUS.riwayat.v_index');
    }

    public function riwayatDetail($presensiId)
    {
        $generus = auth()->user()
            ->generus()
            ->firstOrFail();

        $presensi = PresensiKegiatanGenerus::query()
            ->with([
                'ms_kegiatan_generus.ms_kelompok',
                'ms_kegiatan_generus.ms_desa',
                'ms_kegiatan_generus.ms_daerah',
            ])
            ->where('ms_generus_id', $generus->ms_generus_id)
            ->where('presensi_kegiatan_generus_id', $presensiId)
            ->firstOrFail();

        return view('GENERUS.riwayat-detail.v_index', [
            'presensi' => $presensi,
        ]);
    }

    public function profil()
    {
        return view('GENERUS.profil.v_index');
    }

    public function scan()
    {
        return view('GENERUS.scan.v_index');
    }

    public function akunTidakValid()
    {
        return view('GENERUS.akun-tidak-valid.v_index');
    }

    public function scanKegiatan(Request $request, QrPresensiTokenService $tokenService)
    {
        $rawToken = $request->query('token', '');
        $token = is_string($rawToken) ? trim($rawToken) : '';
        $kegiatan = null;
        $errorMessage = null;
        $isExpired = false;

        if ($token === '') {
            $errorMessage = 'Token QR tidak ditemukan.';
        } else {
            try {
                $kegiatan = $tokenService->validate($token);
            } catch (ExpiredQrTokenException $e) {
                $isExpired = true;
                $errorMessage = 'QR kegiatan sudah kedaluwarsa.';
            } catch (InvalidQrTokenException $e) {
                $errorMessage = 'QR kegiatan tidak valid.';
            } catch (\Throwable $e) {
                $errorMessage = 'QR kegiatan tidak dapat diproses.';
            }
        }

        return view('GENERUS.scan-kegiatan.v_index', [
            'kegiatan' => $kegiatan,
            'errorMessage' => $errorMessage,
            'isExpired' => $isExpired,
        ]);
    }

    public function scanQr(
        Request $request,
        QrPresensiTokenService $tokenService,
        PresensiGenerusService $presensiService
    ) {
        $user = $request->user();

        if (! $user || ! $user->isGenerus()) {
            return response()->json([
                'status' => 'error',
                'code' => 'forbidden',
                'message' => 'Akses ditolak.',
            ], 403);
        }

        if (! (bool) $user->is_active) {
            return response()->json([
                'status' => 'error',
                'code' => 'inactive_account',
                'message' => 'Akun Anda tidak aktif.',
            ], 403);
        }

        $generus = $user->generus()->first();

        if (! $generus) {
            return response()->json([
                'status' => 'error',
                'code' => 'no_generus',
                'message' => 'Akun belum terhubung ke data Generus.',
            ], 403);
        }

        $token = $request->input('token');

        if (! is_string($token) || trim($token) === '' || strlen($token) > 4096) {
            return response()->json([
                'status' => 'error',
                'code' => 'invalid_token',
                'message' => 'QR kegiatan tidak valid.',
            ], 422);
        }

        try {
            $kegiatan = $tokenService->validate($token);
        } catch (ExpiredQrTokenException $e) {
            return response()->json([
                'status' => 'error',
                'code' => 'expired',
                'message' => 'QR kegiatan sudah kedaluwarsa.',
            ], 422);
        } catch (InvalidQrTokenException $e) {
            $safeMessages = [
                'Kegiatan tidak aktif.' => 'inactive',
                'Kegiatan tidak ditemukan.' => 'invalid_token',
            ];

            $exceptionMessage = $e->getMessage();

            if (array_key_exists($exceptionMessage, $safeMessages)) {
                $message = $exceptionMessage;
                $code = $safeMessages[$exceptionMessage];
            } else {
                $message = 'QR kegiatan tidak valid.';
                $code = 'invalid_token';
            }

            return response()->json([
                'status' => 'error',
                'code' => $code,
                'message' => $message,
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'code' => 'invalid_token',
                'message' => 'QR kegiatan tidak valid.',
            ], 422);
        }

        try {
            $result = $presensiService->catat($kegiatan, $generus, 'qr');
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'code' => 'server_error',
                'message' => 'Presensi gagal diproses. Silakan coba lagi.',
            ], 500);
        }

        if (! $result->isSuccess()) {
            $httpStatus = $result->status === 'duplicate' ? 409 : 422;

            return response()->json([
                'status' => 'error',
                'code' => $result->status,
                'message' => $result->message,
            ], $httpStatus);
        }

        $presensi = $result->presensi;

        return response()->json([
            'status' => 'success',
            'code' => 'created',
            'message' => 'Presensi berhasil dicatat.',
            'data' => [
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'tanggal_presensi' => $presensi->tanggal_presensi,
                'waktu_hadir' => $presensi->waktu_hadir
                    ? Carbon::parse($presensi->waktu_hadir)->format('H:i:s')
                    : null,
                'status_hadir' => $presensi->status_hadir,
                'verifikasi' => $presensi->verifikasi,
            ],
        ]);
    }
}
