<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Restablecer Contraseña - Realcomputer POS</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@400;600;700&display=swap" rel="stylesheet">
  @include('partials.public-ui')
  @include('partials.public-auth')
</head>
<body class="hold-transition login-page">
<main class="login-box content-container" aria-label="Restablecer contraseña">
  <div class="card card-primary card-outline">
    <div class="card-header text-center">
      <a href="/" class="h1"><b>Realcomputer POS</b></a>
    </div>
    <div class="card-body">
      <p class="login-box-msg">Restablecer Contraseña</p>
      @if($errors->any())
      <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
      @endif
      <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ old('token', $request->route('token')) }}">
        <div class="input-group mb-3">
          <input type="email" name="email" class="form-control" placeholder="Correo electrónico" aria-label="Correo electrónico" value="{{ old('email') }}" autocomplete="email" required>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-envelope" aria-hidden="true"></span></div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Nueva Contraseña" aria-label="Nueva contraseña" autocomplete="new-password" required>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock" aria-hidden="true"></span></div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password" class="form-control" placeholder="Nueva Contraseña" aria-label="Nueva contraseña" autocomplete="new-password" required>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock" aria-hidden="true"></span></div>
          </div>
        </div>
        <div class="input-group mb-3">
          <input type="password" name="password_confirmation" class="form-control" placeholder="Confirmar Contraseña" aria-label="Confirmar contraseña" autocomplete="new-password" required>
          <div class="input-group-append">
            <div class="input-group-text"><span class="fas fa-lock" aria-hidden="true"></span></div>
          </div>
        </div>
        <div class="row">
          <div class="col-12">
            <button type="submit" class="btn btn-primary btn-block btn-auth">Restablecer</button>
          </div>
        </div>
      </form>
      <p class="mt-3 mb-1 text-center">
        <a href="/login">Iniciar Sesión</a>
      </p>
    </div>
  </div>
</main>
</body>
</html>
