<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My App</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    @include('components.theme-head')
</head>
<body>
    <nav class="navbar navbar-expand-lg theme-simple-header">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">My App</a>
            @if(session('user'))
                <div class="ms-auto d-flex align-items-center gap-2">
                    Welcome, {{ session('user')['name'] ?? 'User' }}
                    <a href="{{ route('logout') }}" class="btn btn-sm btn-outline-danger">Logout</a>
                </div>
            @endif
            @include('components.theme-toggle')
        </div>
    </nav>

    <div class="container mt-4">
        @yield('content')
    </div>
</body>
</html>
