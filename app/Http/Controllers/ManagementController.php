<?php

namespace App\Http\Controllers;

use App\Models\ComplaintCategory;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ManagementController extends Controller
{
    private const ROLES = ['warga' => 'Warga', 'petugas' => 'Petugas', 'lurah' => 'Lurah'];

    private const TYPES = [
        'text' => 'Teks singkat', 'textarea' => 'Teks panjang', 'date' => 'Tanggal',
        'select' => 'Pilihan', 'tel' => 'Nomor telepon', 'nik' => 'NIK atau nomor KK',
    ];

    private const TEMPLATES = ['f102.pdf' => 'F-1.02', 'f103.pdf' => 'F-1.03', 'f106.pdf' => 'F-1.06'];

    private function lockManagers(User $actor): int
    {
        // Periksa ulang izin di dalam transaksi, sebelum mengunci data yang akan diubah.
        $managers = User::where('role', 'petugas')->where('is_active', true)->where('can_manage', true)
            ->orderBy('id')->lockForUpdate()->pluck('id');
        abort_unless($managers->containsStrict($actor->id), 403);

        return $managers->count();
    }

    public function categories(ComplaintCategory $category): View
    {
        $categories = ComplaintCategory::orderBy('name')->paginate(15);

        return view('management.categories', compact('category', 'categories'));
    }

    public function saveCategory(Request $request, ComplaintCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('complaint_categories')->ignore($category)],
            'active' => 'required|boolean',
        ], [
            'name.required' => 'Masukkan nama kategori.',
            'name.unique' => 'Nama kategori sudah digunakan.',
            'name.max' => 'Nama kategori maksimal 120 karakter.',
        ]);
        DB::transaction(function () use ($request, $category, $data) {
            $this->lockManagers($request->user());
            $category->fill($data)->save();
        }, 3);

        return redirect('/kelola/kategori')->with('success', 'Kategori pengaduan disimpan.');
    }

    public function services(): View
    {
        return view('management.services', ['services' => Service::orderBy('name')->paginate(15)]);
    }

    public function serviceForm(Service $service): View
    {
        return view('management.service-form', [
            'service' => $service, 'types' => self::TYPES, 'templates' => self::TEMPLATES,
        ]);
    }

    public function saveService(Request $request, Service $service): RedirectResponse
    {
        $data = $this->serviceData($request, $service);
        DB::transaction(function () use ($request, $data, $service) {
            $this->lockManagers($request->user());
            $current = $service->exists ? Service::lockForUpdate()->findOrFail($service->id) : $service;
            if ($current->exists && (int) $data['version'] !== $current->version) {
                throw ValidationException::withMessages(['version' => 'Layanan sudah berubah. Buka kembali formulir untuk melihat versi terbaru.']);
            }
            unset($data['version']);

            // Gunakan kode persyaratan, bukan urutan baris, untuk mempertahankan formulir lama.
            $templates = array_column($current->requirements ?? [], 'template', 'key');
            foreach ($data['requirements'] as $i => $row) {
                $template = array_key_exists('template', $row) ? $row['template'] : ($templates[$row['key']] ?? null);
                $data['requirements'][$i] = [
                    'key' => $row['key'], 'label' => $row['label'], 'required' => (bool) $row['required'],
                    'template' => isset(self::TEMPLATES[$template]) ? $template : null,
                ];
            }
            // Urutan properti JSON dan nilai bawaan yang tidak ditulis bukan perubahan formulir.
            if ($current->exists) {
                foreach (['fields' => ['options' => []], 'requirements' => ['template' => null]] as $group => $defaults) {
                    $normalize = static function (array $row) use ($defaults): array {
                        $row += $defaults;
                        ksort($row);

                        return $row;
                    };
                    if (array_map($normalize, $current->$group) === array_map($normalize, $data[$group])) {
                        unset($data[$group]);
                    }
                }
            }
            $current->fill($data);
            if (! $current->exists || $current->isDirty()) {
                $current->version = $current->exists ? $current->version + 1 : 1;
                $current->save();
            }
        }, 3);

        return redirect('/kelola/layanan')->with('success', 'Data layanan disimpan.');
    }

    private function serviceData(Request $request, Service $service): array
    {
        $key = 'regex:/^[a-z][a-z0-9_]{0,39}$/D';
        $data = $request->validate([
            'version' => [$service->exists ? 'required' : 'nullable', 'integer', 'min:1'],
            'code' => ['required', 'string', $key, $service->exists ? Rule::in([$service->code]) : Rule::unique('services')],
            'name' => 'required|string|max:180',
            'category' => 'required|string|max:120',
            'description' => 'required|string|max:3000',
            'active' => 'required|boolean',
            'physical' => 'required|boolean',
            'requires_signature' => 'required|boolean',
            'approval_role' => 'nullable|string|in:petugas,lurah',
            'fields' => 'required|array|list|max:50',
            'fields.*' => 'array:key,label,type,required,options',
            'fields.*.key' => ['required', 'string', $key, 'distinct:strict'],
            'fields.*.label' => 'required|string|max:180',
            'fields.*.type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
            'fields.*.required' => 'required|boolean',
            'fields.*.options' => 'nullable|required_if:fields.*.type,select',
            'requirements' => 'nullable|array|list|max:50',
            'requirements.*' => 'array:key,label,required,template',
            'requirements.*.key' => ['required', 'string', $key, 'distinct:strict'],
            'requirements.*.label' => 'required|string|max:255',
            'requirements.*.required' => 'required|boolean',
            'requirements.*.template' => ['nullable', 'string', Rule::in(array_keys(self::TEMPLATES))],
        ], [
            'code.unique' => 'Kode layanan sudah digunakan.',
            'code.in' => 'Kode layanan yang sudah disimpan tidak dapat diubah.',
            'regex' => 'Kode harus diawali huruf kecil dan hanya berisi huruf kecil, angka, atau garis bawah (maksimal 40 karakter).',
            'distinct' => 'Setiap baris harus memiliki kode berbeda.',
            'fields.required' => 'Tambahkan setidaknya satu isian formulir.',
            'fields.*.type.in' => 'Pilih jenis isian yang tersedia.',
            'fields.*.options.required_if' => 'Lengkapi daftar pilihan untuk isian :position.',
            'requirements.*.template.in' => 'Pilih formulir kosong yang tersedia.',
            'approval_role.in' => 'Pengesah harus Petugas atau Lurah.',
        ]);
        $data['approval_role'] ??= null;
        $data['requirements'] ??= [];
        foreach ($data['fields'] as $i => $row) {
            $options = [];
            if ($row['type'] === 'select') {
                $options = $row['options'];
                if (is_string($options)) {
                    $options = array_values(array_filter(array_map('trim', preg_split('/\R/u', $options)), 'strlen'));
                }
                $check = validator(['options' => $options], [
                    'options' => 'required|array|list|max:50', 'options.*' => 'required|string|max:150|distinct:strict',
                ]);
                if ($check->fails()) {
                    throw ValidationException::withMessages(["fields.$i.options" => 'Masukkan 1 sampai 50 pilihan berbeda, satu per baris, maksimal 150 karakter per pilihan.']);
                }
            }
            $data['fields'][$i] = [
                'key' => $row['key'], 'label' => $row['label'], 'type' => $row['type'],
                'options' => $options, 'required' => (bool) $row['required'],
            ];
        }

        return $data;
    }

    public function accounts(Request $request): View
    {
        try {
            $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        } catch (ValidationException $error) {
            throw $error->redirectTo('/kelola/akun');
        }

        $accounts = User::query()
            ->when($q !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%$q%"))
            ->orderByRaw('CASE WHEN nik_hash IS NOT NULL AND approved_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('management.accounts', compact('accounts', 'q'));
    }

    public function reviewRegistration(User $account): View
    {
        abort_unless($account->role === 'warga' && $account->awaitingApproval(), 404);

        return view('management.registration', compact('account'));
    }

    public function approveRegistration(Request $request, User $account): RedirectResponse
    {
        $reject = $request->routeIs('management.registration.reject');
        if ($reject) {
            $request->validate(['confirm_rejection' => 'accepted'], ['confirm_rejection.accepted' => 'Konfirmasikan penolakan dan penghapusan pendaftaran terlebih dahulu.']);
        } else {
            $request->validate(['confirmed' => 'accepted'], ['confirmed.accepted' => 'Konfirmasikan pemeriksaan NIK terlebih dahulu.']);
        }
        DB::transaction(function () use ($request, $account, $reject) {
            $actor = $request->user();
            $this->lockManagers($actor);
            $user = User::lockForUpdate()->findOrFail($account->id);
            abort_unless($user->role === 'warga' && ! $user->can_manage && ! $user->is_active
                && $user->awaitingApproval(), 409, 'Pendaftaran tidak lagi menunggu persetujuan.');
            if ($reject) {
                $user->delete();

                return;
            }
            $user->approved_by = $actor->id;
            $user->approved_at = now();
            $user->is_active = true;
            $user->save();
        }, 3);

        return redirect('/kelola/akun')->with('success', $reject
            ? 'Pendaftaran ditolak dan dihapus. NIK dan email dapat digunakan untuk mendaftar kembali.'
            : 'Akun warga disetujui. Warga sudah dapat masuk.');
    }

    public function accountForm(User $account): View
    {
        abort_if($account->awaitingApproval(), 403);

        return view('management.account-form', ['account' => $account, 'roles' => self::ROLES]);
    }

    public function saveAccount(Request $request, User $account): RedirectResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => strtolower($request->email)]);
        }
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => ['required', 'string', 'email', 'max:200', Rule::unique('users')->ignore($account)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
            'role' => ['required', 'string', Rule::in(array_keys(self::ROLES))],
            'is_active' => 'required|boolean',
            'can_manage' => 'boolean',
            'password' => [$account->exists ? 'nullable' : 'required', 'string', 'min:12', 'max:72', 'confirmed'],
        ], [
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'phone.regex' => 'Nomor telepon harus berisi 9 sampai 15 angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'role.in' => 'Pilih peran Warga, Petugas, atau Lurah.',
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['can_manage'] = $request->boolean('can_manage');
        if ($data['can_manage'] && $data['role'] !== 'petugas') {
            throw ValidationException::withMessages(['can_manage' => 'Izin pengelolaan hanya untuk Petugas.']);
        }

        return $this->writeAccount($request, $account, $data);
    }

    public function accountStatus(Request $request, User $account): RedirectResponse
    {
        return $this->writeAccount($request, $account, $request->validate(['is_active' => 'required|boolean']));
    }

    private function writeAccount(Request $request, User $account, array $data): RedirectResponse
    {
        $actor = $request->user();
        $saved = DB::transaction(function () use ($actor, $account, $data) {
            $count = $this->lockManagers($actor);
            $user = $account->exists ? User::lockForUpdate()->findOrFail($account->id) : $account;
            abort_if($user->awaitingApproval(), 403, 'Gunakan menu verifikasi pendaftaran.');
            $user->fill($data);
            if ($count === 1 && $user->is($actor)
                && (! $user->is_active || ! $user->can_manage || $user->role !== 'petugas')) {
                throw ValidationException::withMessages([
                    'can_manage' => 'Harus ada setidaknya satu Petugas aktif dengan izin pengelolaan.',
                ]);
            }
            $user->save();

            return $user;
        }, 3);

        if ($saved->is($actor) && ! $saved->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/masuk')->with('success', 'Akun Anda sudah dinonaktifkan.');
        }

        if ($saved->is($actor)) {
            Auth::setUser($saved);
        }

        return redirect($saved->is($actor) && ! $saved->can_manage ? '/profil' : '/kelola/akun')
            ->with('success', 'Perubahan akun disimpan.');
    }
}
