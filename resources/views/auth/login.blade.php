<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Tracker Omset</title>
    <style>
        :root {
            --bg-color: #f8fafc; --text-main: #0f172a; --text-muted: #64748b;
            --card-bg: #ffffff; --border-color: #e2e8f0; --primary: #4f46e5;
            --primary-hover: #4338ca; --input-bg: #ffffff;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg-color: #0f172a; --text-main: #f8fafc; --text-muted: #94a3b8;
                --card-bg: #1e293b; --border-color: #334155; --primary: #6366f1;
                --primary-hover: #818cf8; --input-bg: #0f172a;
            }
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', system-ui, -apple-system, sans-serif; 
            background: var(--bg-color); color: var(--text-main); 
            display: flex; align-items: center; justify-content: center; 
            min-height: 100vh; padding: 20px;
        }
        .login-card { 
            background: var(--card-bg); border: 1px solid var(--border-color); 
            border-radius: 16px; padding: 40px; width: 100%; max-width: 400px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { font-size: 24px; font-weight: 700; margin-bottom: 8px; }
        .login-header p { color: var(--text-muted); font-size: 14px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 6px; }
        input[type="email"], input[type="password"] { 
            width: 100%; padding: 12px 16px; border: 1px solid var(--border-color); 
            border-radius: 8px; font-size: 14px; background: var(--input-bg); 
            color: var(--text-main); outline: none; transition: border-color 0.2s; 
        }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,0.15); }
        
        .flex-between { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; }
        .checkbox-group { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--text-muted); }
        .checkbox-group input { width: 16px; height: 16px; accent-color: var(--primary); }
        
        .btn-primary { 
            width: 100%; padding: 12px; background: var(--primary); color: #fff; 
            border: none; border-radius: 8px; font-size: 15px; font-weight: 600; 
            cursor: pointer; transition: background 0.2s; margin-top: 24px; 
        }
        .btn-primary:hover { background: var(--primary-hover); }
        
        .error-msg { color: #ef4444; font-size: 13px; margin-top: 6px; }
        .forgot-link { color: var(--text-muted); font-size: 14px; text-decoration: none; font-weight: 500; }
        .forgot-link:hover { color: var(--primary); }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-header">
            <h1>📊 Tracker Omset</h1>
            <p>Silakan login untuk mengelola data Anda</p>
        </div>

        <!-- Session Status -->
        @if (session('status'))
            <div style="color: #166534; background: #f0fdf4; padding: 10px; border-radius: 8px; margin-bottom: 20px; font-size: 14px;">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <!-- Email -->
            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
                @error('password')
                    <div class="error-msg">{{ $message }}</div>
                @enderror
            </div>

            <div class="flex-between">
                <label class="checkbox-group">
                    <input type="checkbox" name="remember">
                    Ingat Saya
                </label>
                
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="forgot-link">
                        Lupa Password?
                    </a>
                @endif
            </div>

            <button type="submit" class="btn-primary">
                LOG IN
            </button>
        </form>
    </div>
</body>
</html>