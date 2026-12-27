<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistema bloqueado</title>
    @include('partials.public-ui')
    <style>
        :root {
            --blocked-bg: #f8f9fa;
            --blocked-surface: #ffffff;
            --blocked-border: #dee2e6;
            --blocked-text: #212529;
            --blocked-muted: #5f6675;
            --blocked-button: #991b1b;
            --blocked-button-hover: #7f1d1d;
            --blocked-shadow: rgba(0, 0, 0, .08);
        }
        body{font-family:'Segoe UI',Arial,sans-serif;background:var(--blocked-bg);color:var(--blocked-text);display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}
        .box{background:var(--blocked-surface);border:1px solid var(--blocked-border);border-radius:10px;box-shadow:0 4px 12px var(--blocked-shadow);padding:40px;max-width:520px;text-align:center}
        .icon{font-size:64px}
        h1{font-size:24px;margin:16px 0 8px}
        p{color:var(--blocked-muted);line-height:1.6}
        .btn{margin-top:20px;display:inline-block;background:var(--blocked-button);color:var(--blocked-surface);border:1px solid var(--blocked-button);padding:10px 22px;border-radius:6px;font-size:15px;cursor:pointer}
        .btn:hover{background:var(--blocked-button-hover);border-color:var(--blocked-button-hover)}
    </style>
</head>
<body>
    <main class="box content-container" aria-label="Sistema bloqueado">
        <div class="icon" aria-hidden="true">&#128274;</div>
        <h1>Sistema bloqueado</h1>
        <p>El sistema se encuentra bloqueado por falta de pago o venció el soporte activo.<br>Contacte a su proveedor para regularizar su suscripción.</p>
        @auth
            @if(auth()->user()->email === config('app.lock_owner_email', 'rcharles84@gmail.com'))
                <form action="{{ route('system-lock.toggle') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn">Desbloquear sistema</button>
                </form>
            @endif
        @endauth
    </main>
</body>
</html>
