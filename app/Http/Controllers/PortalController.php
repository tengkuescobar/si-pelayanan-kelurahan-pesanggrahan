<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Complaint;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function home()
    {
        return view('portal.home', ['services' => Service::where('active', true)->orderBy('id')->get()]);
    }

    public function catalog(Request $r)
    {
        try {
            $q = trim($r->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        } catch (ValidationException $error) {
            // The previous URL can itself contain the invalid query.
            throw $error->redirectTo('/layanan');
        }
        $services = Service::where('active', true)->when($q !== '', fn ($b) => $b->where(function ($sub) use ($q) {
            foreach (['name', 'description', 'category', 'code'] as $key) {
                $sub->orWhere($key, 'like', "%$q%");
            }
        }))->orderBy('id')->get();

        return view('portal.catalog', compact('q', 'services'));
    }

    public function detail(Service $service)
    {
        abort_unless($service->active, 404);

        return view('portal.detail', compact('service'));
    }

    public function track(Request $r)
    {
        try {
            $number = strtoupper(trim($r->validate(['nomor' => 'nullable|string|max:90'])['nomor'] ?? ''));
        } catch (ValidationException $error) {
            throw $error->redirectTo('/lacak');
        }
        $status = null;
        $kind = null;
        if ($number !== '') {
            $state = Application::where('reference', $number)->where('status', '!=', 'draft')->value('status');
            if ($state) {
                $status = Application::LABELS[$state];
                $kind = 'Pengajuan layanan';
            } elseif (class_exists(Complaint::class) && ($s = Complaint::where('reference', $number)->value('status'))) {
                $status = Complaint::LABELS[$s] ?? 'Tercatat';
                $kind = 'Pengaduan warga';
            }
        }

        return response()->view('portal.track', compact('number', 'status', 'kind'))->header('Cache-Control', 'private, no-store');
    }

    public function authForm(Request $r)
    {
        if (is_string($r->query('lanjut')) && preg_match('~^/(pengaduan|layanan/[1-9][0-9]*/ajukan)$~D', $r->query('lanjut'))) {
            $r->session()->put('url.intended', $r->query('lanjut'));
        }

        return view('portal.auth', ['register' => $r->is('daftar')]);
    }

    private function afterLogin(Request $r)
    {
        $r->session()->regenerate();
        $role = $r->user()->role;
        $path = parse_url((string) $r->session()->pull('url.intended', ''), PHP_URL_PATH) ?: '';
        $valid = match ($role) {
            'warga' => '~^/(pengaduan|layanan/[1-9][0-9]*/ajukan|warga/(?:pengajuan|pengaduan))$~D','petugas' => '~^/(petugas/(?:pengajuan|pengaduan|pengesahan)|monitoring)$~D',default => '~^/(lurah/pengesahan|monitoring|rekap)$~D'
        };

        return redirect(preg_match($valid, $path) ? $path : match ($role) {
            'petugas' => '/petugas/pengajuan','lurah' => '/profil',default => '/warga/pengajuan'
        });
    }

    public function register(Request $r)
    {
        $r->merge(['email' => strtolower($r->string('email')->toString())]);
        $data = $r->validate([
            'name' => 'required|string|min:2|max:100',
            'nik' => ['required', 'string', 'regex:/^[0-9]{16}$/D'],
            'email' => 'required|email|max:200|unique:users',
            'phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
            'password' => 'required|string|min:12|max:72|confirmed',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus terdiri dari 16 angka.',
        ]);
        $nik = $data['nik'];
        unset($data['nik']);
        $user = new User($data);
        $user->is_active = false;
        $user->nik = $nik;
        // Indeks unik terpisah karena hasil enkripsi NIK berbeda setiap kali disimpan.
        $user->nik_hash = hash_hmac('sha256', 'registrasi-nik:'.$nik, app('encrypter')->getKey());
        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nik' => 'NIK atau email sudah digunakan. Hubungi petugas jika perlu bantuan.']);
        }

        return redirect('/masuk')->with('success', 'Pendaftaran diterima. Tunggu persetujuan petugas sebelum masuk.');
    }

    public function login(Request $r)
    {
        $a = $r->validate(['email' => 'required|email|max:200', 'password' => 'required|string|max:255']);
        if (! Auth::attempt([
            'email' => strtolower($a['email']), 'password' => $a['password'], 'is_active' => true,
            fn ($query) => $query->where(fn ($q) => $q->whereNull('nik_hash')->orWhereNotNull('approved_at')),
        ])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah, akun belum disetujui, atau akun tidak aktif.']);
        }

        return $this->afterLogin($r);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function profile()
    {
        return view('portal.profile');
    }

    public function update(Request $r)
    {
        $data = $r->validate(['phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'], 'current_password' => 'nullable|required_with:password|current_password', 'password' => 'nullable|string|min:12|max:72|confirmed']);
        $user = $r->user();
        $user->phone = $data['phone'] ?? null;
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }$user->save();

        return back()->with('success', 'Profil diperbarui.');
    }

    private function mine()
    {
        return DB::table('notices')->where('user_id', Auth::id());
    }

    public function inbox()
    {
        return view('portal.inbox', ['notices' => $this->mine()->latest('id')->paginate(15)]);
    }

    public function read(int $notice)
    {
        $item = $this->mine()->find($notice);
        abort_unless($item, 404);
        $this->mine()->where('id', $notice)->whereNull('read_at')->update(['read_at' => now()]);

        return redirect($item->url);
    }

    public function readAll()
    {
        $this->mine()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi telah dibaca.');
    }
}
