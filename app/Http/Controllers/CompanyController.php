<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function index()
    {
        $companies = Company::where('estado', 'ACTIVO')->orderBy('is_main', 'desc')->get();
        return view('companies.index', compact('companies'));
    }

    public function create()
    {
        return view('companies.create');
    }

public function store(Request $request)
    {
        $validated = $request->validate([
            'ruc' => ['required', 'size:11', 'unique:companies'],
            'razon_social' => 'required',
            'nombre_comercial' => 'nullable',
            'direccion' => 'nullable',
            'codigo_establecimiento' => ['nullable', 'regex:/^\d{0,4}$/'],
            'telefono' => 'nullable',
            'email' => 'nullable|email',
            'tipo_contribuyente' => 'nullable',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $data = $validated;
        
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('logos', 'public');
            $data['logo'] = $logoPath;
        }

        $company = Company::create($data);
        \App\Models\Serie::ensureDefaultsForCompany($company->id);
        \App\Models\Company::clearCache();

        return redirect()->route('companies.index')->with('success', 'Empresa creada correctamente');
    }

    public function show(Company $company)
    {
        return view('companies.show', compact('company'));
    }

    public function edit(Company $company)
    {
        $demo = config('services.gre.demo');

        return view('companies.edit', compact('company', 'demo'));
    }

    // Aplica la configuración de prueba (Beta) a la empresa actual.
    public function applyDemoConfig(Company $company)
    {
        $demo = config('services.gre.demo');

        if (Company::where('ruc', $demo['ruc'])->where('id', '!=', $company->id)->exists()) {
            return back()->with('error', 'El RUC de prueba ya está asignado a otra empresa.');
        }

        $pem = storage_path('app/certificates/' . $demo['certificate']);
        if (!file_exists($pem)) {
            return back()->with('error', 'No se encontró el certificado demo en storage/app/certificates.');
        }

        $company->update([
            'ruc' => $demo['ruc'],
            'soap_type_id' => '01',
            'codigo_establecimiento' => $demo['codigo_establecimiento'],
            'certificado_path' => $demo['certificado'],
            'certificado_password' => $demo['certificado_password'],
            'certificate' => $demo['certificate'],
            'certificado_vence' => '2028-12-12',
            'gre_client_id' => $demo['client_id'],
            'gre_client_secret' => $demo['client_secret'],
            'soap_username' => 'MODDATOS',
            'soap_password' => 'moddatos',
        ]);

        \App\Models\Company::clearCache();

        return back()->with('success', 'Configuración de pruebas (Beta) aplicada.');
    }

    public function update(Request $request, Company $company)
    {
        // Si se sube un certificado sin fecha indicada, se detecta antes de validar (es obligatoria).
        if ($request->hasFile('certificado') && !$request->filled('certificado_vence')) {
            $detectada = $this->fechaVencimientoCertificado(
                $request->file('certificado')->getRealPath(),
                $request->input('certificado_password')
            );
            if ($detectada) {
                $request->merge(['certificado_vence' => $detectada]);
            }
        }

        $validated = $request->validate([
            'ruc' => ['required', 'size:11', Rule::unique('companies')->ignore($company->id)],
            'razon_social' => 'required',
            'nombre_comercial' => 'nullable',
            'direccion' => 'nullable',
            'telefono' => 'nullable',
            'email' => 'nullable|email',
            'departamento' => 'nullable',
            'provincia' => 'nullable',
            'distrito' => 'nullable',
            'ubigeo' => 'nullable|max:6',
            'codigo_establecimiento' => ['nullable', 'regex:/^\d{0,4}$/'],
            'tipo_contribuyente' => 'nullable',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'certificado' => 'nullable|file|max:10240',
            'certificado_password' => 'nullable|string',
            'certificado_vence' => 'required|date',
            'tax_type' => 'nullable|in:general,restaurant',
            'igv_percent' => 'nullable|numeric|min:0|max:100',
            'reduced_igv_percent' => 'nullable|numeric|min:0|max:100',
            'soap_type_id' => 'nullable|in:01,02',
            'soap_username' => 'nullable|string|max:255',
            'soap_password' => 'nullable|string|max:255',
            'gre_client_id' => 'nullable|string|max:255',
            'gre_client_secret' => 'nullable|string|max:255',
        ], [
            'certificado_vence.required' => 'Debe indicar la fecha de vencimiento del certificado digital.',
            'certificado_vence.date' => 'La fecha de vencimiento del certificado no es válida.',
        ]);

        $data = $validated;

        // Usuario SOL sin el RUC: Greenter concatena RUC + usuario.
        if (array_key_exists('soap_username', $data)) {
            $data['soap_username'] = \App\Models\Company::normalizarSoapUser(
                $data['soap_username'],
                $data['ruc'] ?? $company->ruc
            );
        }

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                \Storage::disk('public')->delete($company->logo);
            }
            $logoPath = $request->file('logo')->store('logos', 'public');
            $data['logo'] = $logoPath;
        }

if ($request->hasFile('certificado')) {
    $certPassword = $request->input('certificado_password');
    if (empty($certPassword)) {
        return back()->withErrors(['certificado_password' => 'Debe ingresar la contraseña del certificado'])->withInput();
    }
    try {
        $certFile = $request->file('certificado');
        $tempPath = $certFile->getRealPath();
        $ext = strtolower($certFile->getClientOriginalExtension());
        $pfxFilename = $company->ruc . '_certificate.' . ($ext === 'p12' ? 'p12' : 'pfx');
        $pemFilename = $company->ruc . '_certificate.pem';

        // Use OpenSSL 1.1.1 CLI to verify password
        $opensslBin = 'C:\laragon\bin\git\mingw64\bin\openssl.exe';
        $verifyCmd = escapeshellarg($opensslBin) . ' pkcs12 -in ' . escapeshellarg($tempPath) . ' -passin pass:' . escapeshellarg($certPassword) . ' -noout 2>&1';
        exec($verifyCmd, $verifyOutput, $verifyExitCode);

        if ($verifyExitCode !== 0) {
            $errorMsg = !empty($verifyOutput) ? implode(' ', $verifyOutput) : 'contraseña inválida';
            \Log::warning('Certificate upload: password verification failed', ['error' => $errorMsg]);
            return back()->withErrors(['certificado_password' => 'La contraseña del certificado no es correcta. ' . $errorMsg])->withInput();
        }
        \Log::info('Certificate password verified via OpenSSL CLI');

        // Store PKCS12 file
        $pfxPath = $certFile->storeAs('certificates', $pfxFilename, 'local');
        $data['certificado_path'] = 'certificates/' . $pfxFilename;
        $data['certificado_password'] = $certPassword;

        // Extract PEM for PHP 8.4 / OpenSSL 3.0 compatibility
        $pemFullPath = storage_path('app/certificates/' . $pemFilename);
        $extractCmd = escapeshellarg($opensslBin) . ' pkcs12 -in ' . escapeshellarg($tempPath) . ' -passin pass:' . escapeshellarg($certPassword) . ' -out ' . escapeshellarg($pemFullPath) . ' -nodes 2>&1';
        exec($extractCmd, $extractOutput, $extractExitCode);

        if ($extractExitCode === 0 && file_exists($pemFullPath)) {
            $data['certificate'] = $pemFilename;
            \Log::info('Certificate PEM extracted for OpenSSL 3.0 compatibility');
        } else {
            \Log::warning('Failed to extract PEM, will use PKCS12 directly', ['error' => implode(' ', $extractOutput)]);
        }

        // Vencimiento del certificado: se detecta del archivo si no se indicó una fecha nueva.
        $vencimiento = $this->fechaVencimientoCertificado($tempPath, $certPassword)
            ?? $this->fechaVencimientoCertificado($pemFullPath);
        if ($vencimiento && (empty($data['certificado_vence']) || ($data['certificado_vence'] ?? null) === $company->certificado_vence)) {
            $data['certificado_vence'] = $vencimiento;
        }
    } catch (\Exception $e) {
        \Log::error('Certificate upload exception: ' . $e->getMessage());
        return back()->withErrors(['certificado' => 'Error al procesar el certificado: ' . $e->getMessage()])->withInput();
    }
}

        $company->update($data);
        \App\Models\Company::clearCache();

        return redirect()->route('companies.show', $company)->with('success', 'Empresa actualizada');
    }

    public function updateCertificate(Request $request, Company $company)
    {
        $request->validate([
            'certificado' => 'required|file',
            'certificado_password' => 'required|string',
            'certificado_vence' => 'nullable|date',
        ]);

        try {
            $tempPath = $request->file('certificado')->getRealPath();
            $password = $request->certificado_password;
            $ext = strtolower($request->file('certificado')->getClientOriginalExtension());
            $pfxFilename = $company->ruc . '_certificate.' . ($ext === 'p12' ? 'p12' : 'pfx');
            $pemFilename = $company->ruc . '_certificate.pem';

            // Use OpenSSL 1.1.1 CLI to verify password
            $opensslBin = 'C:\laragon\bin\git\mingw64\bin\openssl.exe';
            $verifyCmd = escapeshellarg($opensslBin) . ' pkcs12 -in ' . escapeshellarg($tempPath) . ' -passin pass:' . escapeshellarg($password) . ' -noout 2>&1';
            exec($verifyCmd, $verifyOutput, $verifyExitCode);

            if ($verifyExitCode !== 0) {
                $errorMsg = !empty($verifyOutput) ? implode(' ', $verifyOutput) : 'contraseña inválida';
                \Log::warning('Certificate update: password verification failed', ['error' => $errorMsg]);
                return back()->with('error', 'La clave proporcionada no es correcta. ' . $errorMsg);
            }

            $path = $request->file('certificado')->storeAs('certificates', $pfxFilename);
            if (!$path) {
                return back()->with('error', 'Error al guardar el archivo');
            }

            // Extract PEM for PHP 8.4 / OpenSSL 3.0 compatibility
            $pemFullPath = storage_path('app/certificates/' . $pemFilename);
            $extractCmd = escapeshellarg($opensslBin) . ' pkcs12 -in ' . escapeshellarg($tempPath) . ' -passin pass:' . escapeshellarg($password) . ' -out ' . escapeshellarg($pemFullPath) . ' -nodes 2>&1';
            exec($extractCmd, $extractOutput, $extractExitCode);

            $company->update([
                'certificate' => ($extractExitCode === 0 && file_exists($pemFullPath)) ? $pemFilename : $pfxFilename,
                'certificado_path' => $path,
                'certificado_password' => $request->certificado_password,
                'certificado_vence' => $request->input('certificado_vence')
                    ?: ($this->fechaVencimientoCertificado($tempPath, $password) ?: $company->certificado_vence),
            ]);

            return back()->with('success', 'Certificado actualizado correctamente');
        } catch (\Exception $e) {
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    // Obtiene la fecha de vencimiento (Y-m-d) del certificado .pem o .p12/.pfx.
    private function fechaVencimientoCertificado(string $path, ?string $password = null): ?string
    {
        if (!is_file($path)) {
            return null;
        }

        $contenido = @file_get_contents($path);
        if ($contenido === false || $contenido === '') {
            return null;
        }

        // PEM: se lee directamente; PKCS12: se abre con la contraseña.
        $cert = @openssl_x509_read($contenido);
        if (!$cert && $password !== null && @openssl_pkcs12_read($contenido, $certs, $password) && !empty($certs['cert'])) {
            $cert = @openssl_x509_read($certs['cert']);
        }

        if (!$cert) {
            return null;
        }

        $info = @openssl_x509_parse($cert);

        return !empty($info['validTo_time_t']) ? date('Y-m-d', (int) $info['validTo_time_t']) : null;
    }
    
    public function destroy(Company $company)
    {
        if ($company->is_main) {
            return redirect()->route('companies.index')->with('error', 'No se puede eliminar la empresa principal');
        }
        $company->update(['estado' => 'INACTIVO']);
        \App\Models\Company::clearCache();
        return redirect()->route('companies.index')->with('success', 'Empresa eliminada correctamente');
    }
    
    public function setMain(Company $company)
    {
        \App\Models\Company::where('is_main', true)->update(['is_main' => false]);
        $company->update(['is_main' => true, 'estado' => 'ACTIVO']);
        \App\Models\Company::clearCache();
        return redirect()->route('companies.index')->with('success', 'Empresa establecida como principal');
    }
}