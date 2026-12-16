<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Katalog Peralatan</title>
</head>
<body>
    <main>
        <h1>Login</h1>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf

            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required aria-describedby="email-error" @error('email') aria-invalid="true" @enderror>
                @error('email')
                    <p id="email-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>

            <button type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
