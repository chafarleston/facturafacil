<style>
    :root {
        --auth-bg-start: #667eea;
        --auth-bg-end: #764ba2;
        --auth-primary: #0056b3;
        --auth-primary-hover: #004085;
        --auth-card-border: rgba(15, 23, 42, .08);
        --auth-card-shadow: rgba(15, 23, 42, .22);
        --auth-field-hover: #8a94a6;
        --auth-focus-ring: rgba(0, 86, 179, .25);
    }

    /* Fondo y tarjeta comunes para acceso, registro y recuperación. */
    body {
        font-family: 'Source Sans Pro', sans-serif;
    }

    .login-page {
        background-color: var(--auth-primary);
        background-image: linear-gradient(135deg, var(--auth-bg-start) 0%, var(--auth-bg-end) 100%);
    }

    .login-box {
        max-width: 400px;
    }

    .login-box .card {
        border: 1px solid var(--auth-card-border);
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 18px 48px var(--auth-card-shadow), 0 1px 2px var(--ui-shadow-support);
    }

    .btn-login,
    .btn-auth {
        background-color: var(--auth-primary);
        border-color: var(--auth-primary);
        font-weight: 700;
    }

    .btn-login:hover,
    .btn-login:focus,
    .btn-auth:hover,
    .btn-auth:focus {
        background-color: var(--auth-primary-hover);
        border-color: var(--auth-primary-hover);
        color: var(--ui-surface);
    }

    .login-box .form-control:hover {
        border-color: var(--auth-field-hover);
    }

    .login-box .form-control:focus {
        border-color: var(--auth-primary);
        box-shadow: 0 0 0 3px var(--auth-focus-ring);
    }

    .login-box a:hover {
        text-decoration: underline;
    }
</style>
