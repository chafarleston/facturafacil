<style>
    :root {
        --auth-canvas: #eef1f5;
        --auth-surface: #ffffff;
        --auth-ink: #17212b;
        --auth-muted: #5b6675;
        --auth-primary: #0056b3;
        --auth-primary-hover: #004085;
        --auth-card-border: rgba(23, 33, 43, .10);
        --auth-card-shadow: rgba(23, 33, 43, .12);
        --auth-field-hover: #8a94a6;
        --auth-focus-ring: rgba(0, 86, 179, .25);
    }

    /* Superficie neutra y tarjeta sobria para acceso, registro y recuperación. */
    body {
        font-family: 'Source Sans Pro', sans-serif;
        background-color: var(--auth-canvas);
        color: var(--auth-ink);
    }

    .login-page {
        background-color: var(--auth-canvas);
        background-image: none;
    }

    .login-box {
        max-width: 400px;
    }

    .login-box .card {
        background-color: var(--auth-surface);
        border: 1px solid var(--auth-card-border);
        border-top: 3px solid var(--auth-primary);
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 18px 48px var(--auth-card-shadow), 0 1px 2px var(--ui-shadow-support);
    }

    .login-box .card-header {
        border-bottom: 1px solid var(--auth-card-border);
        padding: 24px 20px 20px;
    }

    .login-box .card-header .h1 {
        color: var(--auth-ink);
        background-color: var(--auth-surface);
        font-size: 1.5rem;
        font-weight: 600;
        text-decoration: none;
    }

    .login-box .card-header .h1 i {
        color: var(--auth-primary);
        margin-right: 6px;
    }

    .login-box .login-company-name {
        margin: 8px 0 0;
        color: var(--auth-muted);
        background-color: var(--auth-surface);
        font-size: .95rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .login-box .card-body {
        padding: 24px;
    }

    .login-box-msg {
        color: var(--auth-muted);
        background-color: var(--auth-surface);
        font-size: .95rem;
    }

    .login-box .form-control {
        background-color: var(--auth-surface);
        border-radius: 6px;
        color: var(--auth-ink);
    }

    .login-box .form-control:hover {
        border-color: var(--auth-field-hover);
    }

    .login-box .form-control:focus {
        border-color: var(--auth-primary);
        box-shadow: 0 0 0 3px var(--auth-focus-ring);
    }

    .login-box .input-group-text {
        background-color: var(--auth-surface);
        border-radius: 6px;
    }

    .btn-login,
    .btn-auth {
        background-color: var(--auth-primary);
        border-color: var(--auth-primary);
        border-radius: 6px;
        font-weight: 600;
        min-height: 38px;
    }

    .btn-login:hover,
    .btn-login:focus,
    .btn-auth:hover,
    .btn-auth:focus {
        background-color: var(--auth-primary-hover);
        border-color: var(--auth-primary-hover);
        color: var(--auth-surface);
    }

    .login-box a:hover {
        text-decoration: underline;
    }
</style>
