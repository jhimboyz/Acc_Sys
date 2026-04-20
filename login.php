<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>Login | Simple Access</title>
  <!-- Tailwind CSS v3 + basic interceptions -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- adding custom smoothness and override small shadows -->
  <style>
    body {
      background: linear-gradient(135deg, #f5f7fc 0%, #e9eef5 100%);
    }
    /* subtle focus ring improvement */
    input:focus {
      outline: none;
      ring: 2px solid #3b82f6;
      border-color: transparent;
    }
    .card-transition {
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .card-transition:hover {
      transform: translateY(-2px);
      box-shadow: 0 20px 30px -12px rgba(0, 0, 0, 0.15);
    }
  </style>
</head>
<body class="font-sans antialiased flex items-center justify-center min-h-screen p-4">

  <!-- main card container -->
  <div class="w-full max-w-md bg-white/95 backdrop-blur-sm rounded-2xl shadow-2xl card-transition border border-gray-100/50">
    
    <!-- top branding / decorative area -->
    <div class="bg-gradient-to-r from-slate-800 to-slate-900 rounded-t-2xl px-6 py-8 text-center">
      <div class="flex justify-center mb-2">
        <span class="text-5xl drop-shadow-md">🔐</span>
      </div>
      <h1 class="text-2xl font-bold text-white tracking-tight">Welcome back</h1>
      <p class="text-slate-300 text-sm mt-1">Sign in to your account</p>
    </div>

    <!-- form section -->
    <div class="p-6 md:p-8">
      <form id="loginForm" method="post" action="#">
        <!-- email field -->
        <div class="mb-5">
          <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Email address</label>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
              </svg>
            </div>
            <input type="email" id="email" name="email" required
                   class="w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 text-gray-800 placeholder-gray-400"
                   placeholder="you@example.com" autocomplete="email">
          </div>
        </div>

        <!-- password field -->
        <div class="mb-4">
          <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">Password</label>
          <div class="relative">
            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
            </div>
            <input type="password" id="password" name="password" required
                   class="w-full pl-10 pr-3 py-2.5 border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-200 text-gray-800 placeholder-gray-400"
                   placeholder="········" autocomplete="current-password">
          </div>
        </div>

        <!-- remember + demo row -->
        <div class="flex items-center justify-between mb-6">
          <label class="flex items-center gap-2 text-sm text-gray-600 cursor-pointer">
            <input type="checkbox" id="rememberCheck" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-400">
            <span>Remember me</span>
          </label>
          <button type="button" id="demoFillBtn" 
                  class="text-xs font-medium px-3 py-1 rounded-full bg-blue-50 text-blue-700 hover:bg-blue-100 transition-all shadow-sm">
            ⚡ Demo login
          </button>
        </div>

        <!-- login button -->
        <button type="submit" 
                class="w-full bg-slate-800 hover:bg-slate-900 text-white font-semibold py-2.5 rounded-xl transition-all duration-200 shadow-md hover:shadow-lg active:scale-[0.98] flex items-center justify-center gap-2">
          <span>Sign in</span>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
          </svg>
        </button>

        <!-- dynamic status message -->
        <div id="statusArea" class="mt-5 text-sm rounded-xl p-3 text-center transition-all duration-200 border-l-4 border-l-transparent">
          <!-- placeholder text updated via JS -->
          <span id="statusText">✨ Demo: <strong>user@demo.com</strong> / <strong>demo123</strong></span>
        </div>

        <div class="mt-5 text-center text-xs text-gray-400 border-t border-gray-100 pt-4">
          Simple demo — frontend validation only
        </div>
      </form>
    </div>
  </div>

  <script>
    // ---------- Simple mock validation (frontend only demo) ----------
    // valid demo credentials
    const VALID_USER = {
      email: "user@demo.com",
      password: "demo123"
    };

    // DOM elements
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const loginForm = document.getElementById('loginForm');
    const rememberCheck = document.getElementById('rememberCheck');
    const demoFillBtn = document.getElementById('demoFillBtn');
    const statusTextSpan = document.getElementById('statusText');

    // Helper to update status message with style
    function updateStatus(message, isError = false, isSuccess = false) {
      const statusDiv = document.getElementById('statusArea');
      if (statusTextSpan) {
        statusTextSpan.innerHTML = message;
      } else {
        // fallback
        statusDiv.innerHTML = `<span id="statusText">${message}</span>`;
      }
      // reset classes for style
      statusDiv.classList.remove('bg-red-50', 'border-red-400', 'text-red-700', 'bg-green-50', 'border-green-400', 'text-green-700', 'bg-blue-50', 'border-blue-400');
      if (isError) {
        statusDiv.classList.add('bg-red-50', 'border-red-400', 'text-red-700');
        statusDiv.style.borderLeftColor = '#f87171';
      } else if (isSuccess) {
        statusDiv.classList.add('bg-green-50', 'border-green-400', 'text-green-700');
        statusDiv.style.borderLeftColor = '#4ade80';
      } else {
        statusDiv.classList.add('bg-blue-50', 'border-blue-400', 'text-blue-800');
        statusDiv.style.borderLeftColor = '#60a5fa';
      }
    }

    // clear any leftover success/error styles after new input? optional but good for UX
    function resetStatusToNeutral() {
      updateStatus('✨ Demo: <strong>user@demo.com</strong> / <strong>demo123</strong>', false, false);
    }

    // handle login logic
    function handleLogin(event) {
      event.preventDefault();

      const email = emailInput.value.trim();
      const password = passwordInput.value;  // password can have spaces? we keep raw
      
      // basic empty check
      if (!email || !password) {
        updateStatus('❌ Please enter both email and password.', true, false);
        return;
      }
      
      // validation (case-insensitive email, password exact match)
      if (email.toLowerCase() === VALID_USER.email.toLowerCase() && password === VALID_USER.password) {
        // success
        updateStatus(`✅ Welcome back, ${email}! Login successful.`, false, true);
        
        // optional: remember me checkbox logic: just simulate localStorage info (for demo purpose)
        if (rememberCheck.checked) {
          localStorage.setItem('demoRememberEmail', email);
          console.log('(demo) remember preference saved');
        } else {
          localStorage.removeItem('demoRememberEmail');
        }
        
        // small visual effect: you could redirect but we just show success message.
        // For a real scenario you'd redirect, but this is a simple login page.
        // Also, we can optionally reset form or not.
      } else {
        updateStatus('❌ Invalid email or password. Try user@demo.com / demo123', true, false);
        // shake effect? subtle but not intrusive
        const formContainer = document.querySelector('.w-full.max-w-md');
        if (formContainer) {
          formContainer.classList.add('animate-shake');
          setTimeout(() => {
            formContainer.classList.remove('animate-shake');
          }, 400);
        }
      }
    }

    // simple CSS shake keyframe (inject style dynamically)
    const styleSheet = document.createElement("style");
    styleSheet.textContent = `
      .animate-shake {
        animation: shake 0.3s ease-in-out 0s 2;
      }
      @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        75% { transform: translateX(5px); }
      }
    `;
    document.head.appendChild(styleSheet);

    // Demo fill: pre-fill valid credentials and update status friendly
    function fillDemoCredentials() {
      emailInput.value = VALID_USER.email;
      passwordInput.value = VALID_USER.password;
      updateStatus('⚡ Demo credentials filled! Click "Sign in" to log in.', false, false);
      // optionally highlight fields
      emailInput.classList.add('ring-2', 'ring-blue-200');
      passwordInput.classList.add('ring-2', 'ring-blue-200');
      setTimeout(() => {
        emailInput.classList.remove('ring-2', 'ring-blue-200');
        passwordInput.classList.remove('ring-2', 'ring-blue-200');
      }, 800);
    }

    // load "remember me" from localStorage for extra demo touch
    function loadRememberedEmail() {
      const remembered = localStorage.getItem('demoRememberEmail');
      if (remembered && remembered === VALID_USER.email) {
        // if the remembered email matches the valid one, we could prefill but better just auto check checkbox?
        // for simplicity: set email field and check checkbox
        emailInput.value = remembered;
        rememberCheck.checked = true;
        updateStatus('🔁 Restored remembered account. Enter password to sign in.', false, false);
      } else {
        // optional: no auto fill but leave fresh state
        if (localStorage.getItem('demoRememberEmail')) {
          // but not equal to valid demo? clear maybe not necessary
        }
      }
    }

    // Event listeners
    loginForm.addEventListener('submit', handleLogin);
    demoFillBtn.addEventListener('click', fillDemoCredentials);
    
    // Reset error style on typing (good UX)
    emailInput.addEventListener('input', () => {
      if (statusTextSpan.innerText.includes('Invalid') || statusTextSpan.innerText.includes('Please enter')) {
        resetStatusToNeutral();
      }
    });
    passwordInput.addEventListener('input', () => {
      if (statusTextSpan.innerText.includes('Invalid') || statusTextSpan.innerText.includes('Please enter')) {
        resetStatusToNeutral();
      }
    });
    
    // small extra: prevent accidental demo double fill weirdness
    window.addEventListener('load', () => {
      loadRememberedEmail();
      // set default status neutral style (already set but ensures)
      resetStatusToNeutral();
      // optional: if browser autofill interferes but fine
    });
  </script>
</body>
</html>