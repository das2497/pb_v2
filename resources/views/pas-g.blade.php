<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>PEOPLES BAKERS | Password Hash</title>
    <link rel="icon" href="{{ asset('assets/images/logo.png') }}">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: #f3f8fb;
            color: #1d3a4a;
            min-height: 100vh;
            margin: 0;
            padding: 24px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .box {
            position: relative;
            z-index: 6;
            width: 100%;
            max-width: 460px;
            background: #fff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 24px 48px -12px rgba(0, 0, 0, .25);
        }
        h1 { font-size: 1.4rem; margin: 0 0 20px; }
        label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 6px; }
        input, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #c5d5df;
            border-radius: 10px;
            color: inherit;
            font: 1rem Consolas, monospace;
        }
        textarea { resize: none; word-break: break-all; background: #f3f8fb; }
        button {
            width: 100%;
            margin-top: 12px;
            padding: 13px;
            border: 0;
            border-radius: 10px;
            background: #1f6b48;
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #175338; }
        .error { color: #b3202f; font-size: .88rem; margin: 8px 0 0; }
        .result { margin-top: 24px; }
    </style>
    @include('partials.christmas-theme', ['scene' => 'night'])
</head>

<body>
    <main class="box">
        <h1>Password Hash</h1>

        <form action="{{ route('pas-g.hash') }}" method="POST">
            @csrf
            {{-- Named "password" so Laravel does not trim it, same as the login form. --}}
            <label for="password">Text</label>
            <input type="text" id="password" name="password" autocomplete="off" autocapitalize="off" spellcheck="false" autofocus required>
            @error('password')
            <p class="error">{{ $message }}</p>
            @enderror
            <button type="submit">Generate hash</button>
        </form>

        @isset($hash)
        <div class="result">
            <label for="hash">Hash</label>
            <textarea id="hash" rows="3" readonly>{{ $hash }}</textarea>
            <button type="button" id="copy">Copy</button>
        </div>
        <script>
            document.getElementById('copy').addEventListener('click', async function () {
                var field = document.getElementById('hash');
                var copied = false;
                field.select();
                try {
                    await navigator.clipboard.writeText(field.value);
                    copied = true;
                } catch (e) {
                    // The clipboard API is missing on plain http.
                    copied = document.execCommand('copy');
                }
                this.textContent = copied ? 'Copied!' : 'Press Ctrl+C to copy';
            });
        </script>
        @endisset
    </main>
</body>

</html>
