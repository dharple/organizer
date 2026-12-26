<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
        <title>@yield('title', 'Organizer')</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('assets/fontawesome/dolly-solid-multicolor.svg') }}" />
        <link rel="apple-touch-icon" type="image/png" href="{{ asset('assets/fontawesome/dolly-solid-multicolor.png') }}" />
        <link rel="stylesheet" nonce="{{ Vite::cspNonce() }}"
            href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.9/css/bootstrap.min.css"
            integrity="sha512-ZuV2yPmu5OcwTgfUHURSM2QYEMPA9UIPpMr/U9gJEdRB+1VcCJaUc/GJrO9WwZVNR3JB7mgzkRtRwor+BcaPAA=="
            crossorigin="anonymous" referrerpolicy="no-referrer">
        <link rel="stylesheet" nonce="{{ Vite::cspNonce() }}"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"
            integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ=="
            crossorigin="anonymous" referrerpolicy="no-referrer">
        <link rel="stylesheet" href="{{ asset('assets/organizer.css') }}">
    </head>
    <body>
        <nav class="navbar navbar-expand-lg bg-body-tertiary mb-3 sticky-top" data-bs-theme="dark">
            <div class="container-fluid">
                <a class="navbar-brand" href="{{ route('home') }}">Organizer</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        @auth
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Boxes
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('box.index') }}">See All</a>
                                    <a class="dropdown-item" href="{{ route('box.recent') }}">See Recently Changed</a>
                                    <a class="dropdown-item" href="{{ route('box.create') }}">Add New</a>
                                </div>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Box Models
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('box-model.index') }}">See All</a>
                                    <a class="dropdown-item" href="{{ route('box-model.create') }}">Add New</a>
                                </div>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Locations
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('location.index') }}">See All</a>
                                    <a class="dropdown-item" href="{{ route('location.create') }}">Add New</a>
                                </div>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    Bulk
                                </a>
                                <div class="dropdown-menu" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('bulk.export') }}">Export Data</a>
                                </div>
                            </li>
                        @endauth
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('about') }}">About</a>
                        </li>
                        @auth
                            <li class="nav-item d-lg-none">
                                <a class="nav-link" href="{{ route('profile.edit') }}">
                                    Change Your Password
                                </a>
                            </li>
                            <li class="nav-item">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="nav-link btn btn-link">Logout</button>
                                </form>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('login') }}">Login</a>
                            </li>
                        @endauth
                    </ul>
                    @auth
                        <ul class="nav navbar-nav navbar-right me-3">
                            <li class="d-none d-lg-inline">
                                <a href="{{ route('profile.edit') }}">
                                    <img src="{{ auth()->user()->getAvatarUrl() }}" class="avatar rounded-circle img-responsive" />
                                </a>
                            </li>
                        </ul>
                        <form class="d-lg-flex d-none" role="search" action="{{ route('box.search') }}" data-bs-theme="light">
                            <input class="form-control me-2 " type="search" placeholder="Search" aria-label="Search" name="q" maxlength="{{ config('custom.search.max_length') }}">
                            <button class="btn btn-outline-success" type="submit">Search</button>
                        </form>
                    @endauth
                </div>
            </div>
        </nav>
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                @foreach ($errors->all() as $error)
                    <div class="alert alert-danger">{{ $error }}</div>
                @endforeach
            @endif
        </div>
        @yield('body_full')
        @hasSection('body')
            <div class="container main-window">
                @auth
                    <div class="row justify-content-center d-lg-none d-flex">
                        <div class="col mb-3">
                            <form class="form-inline" action="{{ route('box.search') }}">
                                <div class="input-group">
                                    <input class="form-control me-sm-2" type="search" placeholder="Search" aria-label="Search" name="q" maxlength="{{ config('custom.search.max_length') }}">
                                    <button class="btn btn-outline-primary" type="submit"><i class="fas fa-search"></i></button>
                                    <a class="btn btn-outline-primary ms-4" href="{{ route('box.create') }}"><i class="fas fa-plus"></i></a>
                                </div>
                            </form>
                        </div>
                    </div>
                @endauth
                @yield('body')
            </div>
        @endif

        <script nonce="{{ Vite::cspNonce() }}"
            src="https://cdnjs.cloudflare.com/ajax/libs/jquery/4.1.0/jquery.min.js"
            integrity="sha512-LAwtVcZXPhBWVFQr9JK27ozsjKIZWJ6Y811gxInOV82L55pvK12upCcTye8dhlVJ5iIllnd4LO0zq9Ue80vxbQ=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script nonce="{{ Vite::cspNonce() }}"
            src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/2.11.8/umd/popper.min.js"
            integrity="sha512-TPh2Oxlg1zp+kz3nFA0C5vVC6leG/6mm1z9+mA81MI5eaUVqasPLO8Cuk4gMF4gUfP5etR73rgU/8PNMsSesoQ=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script nonce="{{ Vite::cspNonce() }}"
            src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.9/js/bootstrap.min.js"
            integrity="sha512-e4zOZ7FnTZI7kJRWkYI2JKl3+U1FbaFBGa6dOOO6uzKg78sRp48AqLVMpOPjezjoSn4M8RsrbBAvQclR3x7riA=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script src="{{ asset('assets/organizer.js') }}"></script>
    </body>
</html>
