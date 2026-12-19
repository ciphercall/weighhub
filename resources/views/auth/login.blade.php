<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{ asset('assets/images/weighhub-icon.png') }}" type="image/png" sizes="96x96">
  <link rel="stylesheet" href="{{ asset('assets/css/login.css') }}">
  @include('components.theme-head')
  <title>Sign in | WeighHub</title>
</head>
<body>
  <header class="page-header">
    <a class="brand" href="{{ route('login') }}">
      <img class="brand-mark" src="{{ asset('assets/images/weighhub-icon.png') }}" width="40" height="40" alt="">
      <span><strong>WeighHub</strong></span>
    </a>
    @include('components.theme-toggle')
  </header>

  <main>
    <div class="login-card">
      <div class="login-visual">
        <img src="{{ asset('assets/images/loginPageimg.png') }}" width="800" height="490" alt="">
        <p>Connect. Weigh. Control.</p>
      </div>

      <section class="login-panel" aria-labelledby="login-title">
        <h1 id="login-title">Sign in</h1>
        <p class="intro">Access your WeighHub dashboard.</p>

        @if (session('success'))
          <p class="notice" role="status">{{ session('success') }}</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
          @csrf

          <div class="field">
            <label for="login">Username or email</label>
            <input id="login" name="email" type="text" value="{{ old('email') }}"
              placeholder="Enter your username or email" autocomplete="username" autocapitalize="none" maxlength="100" required
              @error('email') aria-invalid="true" aria-describedby="login-error" @enderror>
            @error('email')
              <p class="field-error" id="login-error" role="alert">{{ $message }}</p>
            @enderror
          </div>

          <div class="field">
            <label for="password">Password</label>
            <div class="password-field">
              <input id="password" name="password" type="password"
                placeholder="Enter your password" autocomplete="current-password" required
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
              <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password" hidden>Show</button>
            </div>
            @error('password')
              <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
            @enderror
          </div>

          <button class="submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
      </section>
    </div>
  </main>

  <footer>© {{ date('Y') }} WeighHub</footer>

  <script>
    const password = document.getElementById('password');
    const toggle = document.querySelector('.password-toggle');

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
      const showPassword = password.type === 'password';
      password.type = showPassword ? 'text' : 'password';
      toggle.textContent = showPassword ? 'Hide' : 'Show';
      toggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
    });
  </script>
</body>
</html>
