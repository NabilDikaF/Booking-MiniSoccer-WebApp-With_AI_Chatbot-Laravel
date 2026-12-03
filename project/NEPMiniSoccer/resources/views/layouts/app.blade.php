<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <title>@yield('title', 'NEP Mini Soccer')</title>
    
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    
    <script id="tailwind-config">
        tailwind.config = {
          darkMode: "class",
          theme: {
            extend: {
              "colors": {
                      "on-tertiary": "#ffffff",
                      "surface-bright": "#f8f9fa",
                      "surface-container": "#edeeef",
                      "on-primary-fixed": "#002106",
                      "background": "#f8f9fa",
                      "on-secondary-fixed-variant": "#43474c",
                      "secondary": "#5b5f63",
                      "on-tertiary-container": "#5b0025",
                      "on-primary-container": "#00330d",
                      "surface-container-high": "#e7e8e9",
                      "tertiary-container": "#ee6189",
                      "surface": "#f8f9fa",
                      "secondary-container": "#dde0e5",
                      "secondary-fixed": "#e0e3e8",
                      "primary-fixed-dim": "#66df75",
                      "surface-variant": "#e1e3e4",
                      "on-surface-variant": "#3e4a3c",
                      "secondary-fixed-dim": "#c3c7cc",
                      "on-error-container": "#93000a",
                      "tertiary-fixed": "#ffd9df",
                      "on-secondary-fixed": "#181c20",
                      "on-secondary-container": "#5f6368",
                      "on-tertiary-fixed-variant": "#8b1140",
                      "tertiary-fixed-dim": "#ffb1c1",
                      "primary-container": "#28a745",
                      "outline": "#6e7b6b",
                      "inverse-surface": "#2e3132",
                      "on-primary-fixed-variant": "#00531a",
                      "on-secondary": "#ffffff",
                      "surface-container-highest": "#e1e3e4",
                      "surface-container-lowest": "#ffffff",
                      "surface-dim": "#d9dadb",
                      "on-background": "#191c1d",
                      "primary": "#006e25",
                      "tertiary": "#ab2d57",
                      "primary-fixed": "#83fc8e",
                      "surface-tint": "#006e25",
                      "on-primary": "#ffffff",
                      "error": "#ba1a1a",
                      "outline-variant": "#bdcab9",
                      "surface-container-low": "#f3f4f5",
                      "inverse-on-surface": "#f0f1f2",
                      "on-error": "#ffffff",
                      "inverse-primary": "#66df75",
                      "on-tertiary-fixed": "#3f0018",
                      "on-surface": "#191c1d",
                      "error-container": "#ffdad6"
              },
              "borderRadius": {
                      "DEFAULT": "0.25rem",
                      "lg": "0.5rem",
                      "xl": "0.75rem",
                      "full": "9999px"
              },
              "spacing": {
                      "xl": "80px",
                      "gutter": "24px",
                      "lg": "48px",
                      "base": "8px",
                      "xs": "4px",
                      "md": "24px",
                      "container-max": "1200px",
                      "sm": "12px"
              },
              "fontFamily": {
                      "headline-lg-mobile": ["Inter"],
                      "label-sm": ["Inter"],
                      "label-md": ["Inter"],
                      "headline-lg": ["Inter"],
                      "headline-sm": ["Inter"],
                      "body-lg": ["Inter"],
                      "body-md": ["Inter"],
                      "display-lg": ["Inter"],
                      "headline-md": ["Inter"]
              },
              "fontSize": {
                      "headline-lg-mobile": ["28px", {"lineHeight": "1.3", "fontWeight": "700"}],
                      "label-sm": ["12px", {"lineHeight": "1.2", "fontWeight": "500"}],
                      "label-md": ["14px", {"lineHeight": "1.2", "fontWeight": "600"}],
                      "headline-lg": ["32px", {"lineHeight": "1.3", "letterSpacing": "-0.01em", "fontWeight": "700"}],
                      "headline-sm": ["20px", {"lineHeight": "1.4", "fontWeight": "600"}],
                      "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}],
                      "body-md": ["16px", {"lineHeight": "1.6", "fontWeight": "400"}],
                      "display-lg": ["48px", {"lineHeight": "1.2", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                      "headline-md": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}]
              }
            }
          }
        }
    </script>
    <style type="text/tailwindcss">
        @layer utilities {
            .hide-scrollbar::-webkit-scrollbar {
                display: none;
            }
            .hide-scrollbar {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .nav-link-fixed::after {
            display: block;
            content: attr(data-text);
            font-weight: bold;
            height: 0;
            overflow: hidden;
            visibility: hidden;
        }
        @keyframes nepMsgIn {
            from {
                opacity: 0;
                transform: translateY(4px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes nepDotFade {
            0%, 80%, 100% {
                opacity: 0.25;
            }
            40% {
                opacity: 0.85;
            }
        }
        .nep-msg-in {
            animation: nepMsgIn 180ms ease-out both;
        }
        .nep-dot {
            animation: nepDotFade 1.2s ease-in-out infinite;
        }
        .nep-chat-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .nep-chat-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .nep-chat-scroll::-webkit-scrollbar-thumb {
            background: rgba(91, 95, 99, 0.25);
            border-radius: 9999px;
        }
        @media (prefers-reduced-motion: reduce) {
            .nep-msg-in,
            .nep-dot {
                animation: none;
            }
            #chatbot-window,
            #chatbot-toggle-btn {
                transition: none !important;
            }
        }
    </style>
    @stack('styles')
</head>

<body class="bg-background text-on-background font-body-md text-body-md antialiased min-h-screen flex flex-col overflow-y-scroll">

<!-- NAVBAR -->
<nav class="bg-surface-container-lowest w-full top-0 sticky z-50 shadow-sm transition-colors duration-200 group">
    <div class="flex justify-between items-center px-gutter py-base max-w-container-max mx-auto w-full relative">
        <a href="{{ route('home') }}" class="font-headline-md text-headline-md font-bold text-primary flex items-center gap-sm hover:opacity-80 transition-opacity">
            <img src="{{ asset('logo.png') }}" alt="NEP Mini Soccer Logo" class="h-16 w-auto">
        </a>
        
        <div class="hidden md:flex items-center space-x-md pt-3 absolute left-1/2 -translate-x-1/2">
            @auth
                <a data-text="Beranda" class="nav-link-fixed flex flex-col items-center {{ request()->routeIs('home') ? 'text-primary border-primary font-bold' : 'text-secondary border-transparent font-medium' }} border-b-2 pb-1 hover:text-primary-container transition-colors duration-200 text-base" href="{{ route('home') }}">Beranda</a>
                <a data-text="Booking Saya" class="nav-link-fixed flex flex-col items-center {{ request()->routeIs('mybooking') ? 'text-primary border-primary font-bold' : 'text-secondary border-transparent font-medium' }} border-b-2 pb-1 hover:text-primary-container transition-colors duration-200 text-base" href="{{ route('mybooking') }}">Booking Saya</a>
                <a data-text="Profile" class="nav-link-fixed flex flex-col items-center {{ request()->routeIs('profile') ? 'text-primary border-primary font-bold' : 'text-secondary border-transparent font-medium' }} border-b-2 pb-1 hover:text-primary-container transition-colors duration-200 text-base" href="{{ route('profile') }}">Profile</a>
                
                @if(Auth::user()->role === 'admin')
                    <a class="text-tertiary font-bold hover:text-tertiary-container transition-colors duration-200 text-base ml-4" href="{{ route('admin.dashboard') }}">Masuk Dashboard Admin</a>
                @endif
            @endauth
        </div>

        <div class="hidden md:flex items-center pt-3">
            @auth
                <form method="POST" action="{{ route('logout') }}" class="m-0 p-0">
                    @csrf
                    <button type="submit" class="flex items-center gap-1 text-secondary font-semibold hover:text-error transition-colors duration-200 text-base">
                        <span>Keluar</span>
                        <span class="material-symbols-outlined text-[20px]">logout</span>
                    </button>
                </form>
            @endauth

            @guest
                <a href="{{ route('login') }}" class="flex items-center gap-1 text-secondary font-semibold hover:text-primary transition-colors duration-200 text-base">
                    <span>Masuk</span>
                    <span class="material-symbols-outlined text-[20px]">login</span>
                </a>
            @endguest
        </div>

        <button class="md:hidden text-on-surface p-xs rounded hover:bg-surface-container transition-colors focus:outline-none">
            <span class="material-symbols-outlined">menu</span>
        </button>
    </div>

    <div class="md:hidden hidden absolute top-full left-0 w-full bg-surface-container-lowest shadow-md flex-col items-center py-4 space-y-4 border-t border-surface-variant z-40 group-focus-within:flex md:group-focus-within:hidden">
        <a class="{{ request()->routeIs('home') ? 'text-primary font-bold pb-1' : 'text-secondary font-medium' }} font-label-md text-label-md" href="{{ route('home') }}">Beranda</a>
        
        @auth
            <a class="{{ request()->routeIs('mybooking') ? 'text-primary font-bold pb-1' : 'text-secondary font-medium hover:text-primary transition-colors' }} font-label-md text-label-md" href="{{ route('mybooking') }}">Booking Saya</a>
            <a class="{{ request()->routeIs('profile') ? 'text-primary font-bold pb-1' : 'text-secondary font-medium hover:text-primary transition-colors' }} font-label-md text-label-md" href="{{ route('profile') }}">Profil</a>
            
            @if(Auth::user()->role === 'admin')
                <a class="text-tertiary font-bold hover:text-tertiary-container transition-colors font-label-md text-label-md" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
            @endif

            <form method="POST" action="{{ route('logout') }}" class="m-0 p-0 w-full text-center">
                @csrf
                <button type="submit" class="w-full flex justify-center items-center gap-xs text-secondary font-medium hover:text-error transition-colors font-label-md text-label-md">
                    <span>Keluar</span>
                    <span class="material-symbols-outlined text-sm">logout</span>
                </button>
            </form>
        @endauth

        @guest
            <a href="{{ route('login') }}" class="flex items-center gap-xs text-secondary font-medium hover:text-primary transition-colors font-label-md text-label-md">
                <span>Masuk</span>
                <span class="material-symbols-outlined text-sm">login</span>
            </a>
        @endguest
    </div>
</nav>

<main class="flex-grow flex flex-col">
    @yield('content')
</main>

<footer class="bg-surface-container-highest w-full py-lg mt-auto border-t border-surface-variant">
    <div class="flex flex-col md:flex-row justify-between items-center px-gutter max-w-container-max mx-auto gap-md">
        <div class="font-headline-sm text-headline-sm font-bold text-primary flex items-center gap-sm">
            <img src="{{ asset('logo.png') }}" alt="NEP Mini Soccer Logo" class="h-16 w-auto grayscale opacity-80">
        </div>
        <div class="flex gap-md items-center">
            <a class="text-secondary font-body-md text-body-md hover:text-primary transition-colors opacity-80 hover:opacity-100" href="#">Terms</a>
            <a class="text-secondary font-body-md text-body-md hover:text-primary transition-colors opacity-80 hover:opacity-100" href="#">Privacy</a>
            <a class="text-secondary font-body-md text-body-md hover:text-primary transition-colors opacity-80 hover:opacity-100" href="#">Support</a>
        </div>
        <div class="text-on-surface font-body-md text-body-md opacity-80 text-center md:text-right">
            © 2024 NEP Mini Soccer. All rights reserved.
        </div>
    </div>
</footer>

<!-- CHATBOT WIDGET -->
<div id="chatbot-container" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-[100] flex flex-col items-end">

    <!-- Chat Window (Hidden by default) -->
    <div id="chatbot-window" role="dialog" aria-label="Asisten NEP Mini Soccer" class="hidden w-[calc(100vw-2rem)] sm:w-[376px] h-[min(540px,calc(100vh-6.5rem))] mb-3 bg-surface-container-lowest rounded-2xl border border-surface-variant shadow-[0_16px_48px_rgba(25,28,29,0.12),0_2px_8px_rgba(25,28,29,0.06)] flex flex-col overflow-hidden transition-[opacity,transform] duration-200 ease-out origin-bottom-right translate-y-2 opacity-0">

        <!-- Header -->
        <div class="bg-surface-container-lowest border-b border-surface-variant px-4 py-3.5 flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-surface-container-low border border-surface-variant p-1 flex items-center justify-center shrink-0">
                    <img src="{{ asset('logo.png') }}" alt="NEP Mini Soccer" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <h3 class="text-[14px] font-semibold text-on-surface leading-tight m-0 truncate">NEP Mini Soccer</h3>
                    <p class="text-[11.5px] text-secondary leading-tight m-0 mt-0.5 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-primary-container inline-block shrink-0" aria-hidden="true"></span>
                        <span>Info jadwal &amp; layanan</span>
                    </p>
                </div>
            </div>
            <button id="chatbot-close-btn" type="button" aria-label="Tutup chat" class="w-8 h-8 rounded-lg text-secondary hover:text-on-surface hover:bg-surface-container transition-colors duration-150 flex items-center justify-center shrink-0 focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M4 4L12 12M12 4L4 12" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/>
                </svg>
            </button>
        </div>

        <!-- Messages Area -->
        <div id="chatbot-messages" aria-live="polite" class="flex-1 p-4 overflow-y-auto flex flex-col gap-2.5 bg-surface nep-chat-scroll">
            <!-- Initial Greeting -->
            <div class="flex items-start max-w-[85%]">
                <div class="bg-surface-container-lowest border border-surface-variant/80 text-on-surface rounded-2xl rounded-bl-sm px-3.5 py-2.5 text-[13.5px] leading-relaxed shadow-[0_1px_2px_rgba(25,28,29,0.04)]">
                    Halo! Ada yang ingin ditanyakan soal harga, jadwal lapangan, atau status booking NEP Mini Soccer?
                </div>
            </div>

            <!-- Starter Quick Prompts -->
            <div id="chatbot-quick-prompts" class="flex flex-wrap gap-1.5 pt-1">
                <button type="button" data-prompt="Cek harga lapangan" class="chatbot-chip text-[12px] font-medium text-primary bg-surface-container-lowest hover:bg-primary/5 border border-outline-variant/80 hover:border-primary/50 rounded-full px-3 py-1.5 transition-colors duration-150">
                    Cek harga lapangan
                </button>
                <button type="button" data-prompt="Jadwal tersedia hari ini" class="chatbot-chip text-[12px] font-medium text-primary bg-surface-container-lowest hover:bg-primary/5 border border-outline-variant/80 hover:border-primary/50 rounded-full px-3 py-1.5 transition-colors duration-150">
                    Jadwal tersedia hari ini
                </button>
                <button type="button" data-prompt="Aturan booking & DP" class="chatbot-chip text-[12px] font-medium text-primary bg-surface-container-lowest hover:bg-primary/5 border border-outline-variant/80 hover:border-primary/50 rounded-full px-3 py-1.5 transition-colors duration-150">
                    Aturan booking &amp; DP
                </button>
            </div>
        </div>

        <!-- Input Area -->
        <div class="p-3 bg-surface-container-lowest border-t border-surface-variant shrink-0">
            <div class="flex items-center gap-2 bg-surface border border-surface-variant focus-within:border-primary focus-within:bg-surface-container-lowest rounded-xl pl-3.5 pr-1.5 py-1.5 transition-colors duration-150">
                <input type="text" id="chatbot-input" class="flex-1 bg-transparent border-0 p-0 text-[13.5px] text-on-surface placeholder:text-secondary/75 focus:ring-0 focus:outline-none" placeholder="Tulis pertanyaan..." autocomplete="off">
                <button id="chatbot-send-btn" type="button" aria-label="Kirim pesan" class="w-8 h-8 rounded-lg bg-primary hover:bg-[#00581d] disabled:opacity-40 disabled:pointer-events-none text-on-primary flex items-center justify-center transition-colors duration-150 shrink-0 focus:outline-none focus:ring-2 focus:ring-primary/30">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                        <path d="M8 12.5V3.5M8 3.5L4.25 7.25M8 3.5L11.75 7.25" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Floating Launcher Button -->
    <button id="chatbot-toggle-btn" type="button" aria-label="Buka asisten NEP Mini Soccer" aria-expanded="false" aria-controls="chatbot-window" class="bg-primary hover:bg-[#00581d] text-on-primary h-12 px-3.5 sm:px-4 rounded-full shadow-[0_8px_24px_rgba(0,110,37,0.22)] hover:shadow-[0_10px_28px_rgba(0,110,37,0.28)] active:scale-[0.97] transition-[background-color,box-shadow,transform] duration-200 flex items-center gap-2.5 focus:outline-none focus:ring-4 focus:ring-primary/25">
        <span class="relative w-5 h-5 flex items-center justify-center shrink-0" aria-hidden="true">
            <svg id="chatbot-icon-open" width="20" height="20" viewBox="0 0 24 24" fill="none" class="transition-all duration-200">
                <path d="M4.5 11.5C4.5 7.36 7.86 4 12 4C16.14 4 19.5 7.36 19.5 11.5C19.5 15.64 16.14 19 12 19H7.6L4.5 21V11.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                <polygon points="12,8.4 14.7,10.35 13.65,13.5 10.35,13.5 9.3,10.35" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
            </svg>
            <svg id="chatbot-icon-close" width="18" height="18" viewBox="0 0 16 16" fill="none" class="absolute transition-all duration-200 scale-75 opacity-0">
                <path d="M4 4L12 12M12 4L4 12" stroke="currentColor" stroke-width="1.85" stroke-linecap="round"/>
            </svg>
        </span>
        <span id="chatbot-label" class="hidden sm:inline text-[13.5px] font-semibold tracking-[-0.01em] whitespace-nowrap">Tanya NEP</span>
    </button>
</div>

<script>
    // Toggle Menu Mobile
    const mobileMenuBtn = document.querySelector('button.md\\:hidden');
    if(mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            const menu = document.querySelector('.md\\:hidden.absolute');
            if(menu) {
                menu.classList.toggle('hidden');
                menu.classList.toggle('flex');
            }
        });
    }

    // Chatbot Logic
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('chatbot-toggle-btn');
        const closeBtn = document.getElementById('chatbot-close-btn');
        const chatWindow = document.getElementById('chatbot-window');
        const iconOpen = document.getElementById('chatbot-icon-open');
        const iconClose = document.getElementById('chatbot-icon-close');
        const toggleLabel = document.getElementById('chatbot-label');

        const inputField = document.getElementById('chatbot-input');
        const sendBtn = document.getElementById('chatbot-send-btn');
        const messagesContainer = document.getElementById('chatbot-messages');
        const quickPromptsEl = document.getElementById('chatbot-quick-prompts');

        const WEBHOOK_URL = '/chatbot/send';
        // Persist session ID per browser tab so conversation history stays intact across pages
        let sessionId = sessionStorage.getItem('nep_chat_session_id');
        if (!sessionId) {
            sessionId = Math.random().toString(36).substring(2, 15);
            sessionStorage.setItem('nep_chat_session_id', sessionId);
        }

        let isSending = false;
        let closeTimer = null;

        function setOpenState(open) {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }

            if (open) {
                chatWindow.classList.remove('hidden');
                requestAnimationFrame(() => {
                    chatWindow.classList.remove('translate-y-2', 'opacity-0');
                    chatWindow.classList.add('translate-y-0', 'opacity-100');
                });
                iconOpen.classList.add('scale-75', 'opacity-0');
                iconClose.classList.remove('scale-75', 'opacity-0');
                if (toggleLabel) toggleLabel.textContent = 'Tutup';
                toggleBtn.setAttribute('aria-expanded', 'true');
                toggleBtn.setAttribute('aria-label', 'Tutup asisten NEP Mini Soccer');
                inputField.focus();
            } else {
                chatWindow.classList.remove('translate-y-0', 'opacity-100');
                chatWindow.classList.add('translate-y-2', 'opacity-0');
                closeTimer = setTimeout(() => {
                    chatWindow.classList.add('hidden');
                }, 200);
                iconClose.classList.add('scale-75', 'opacity-0');
                iconOpen.classList.remove('scale-75', 'opacity-0');
                if (toggleLabel) toggleLabel.textContent = 'Tanya NEP';
                toggleBtn.setAttribute('aria-expanded', 'false');
                toggleBtn.setAttribute('aria-label', 'Buka asisten NEP Mini Soccer');
            }
        }

        function toggleChat() {
            setOpenState(chatWindow.classList.contains('hidden'));
        }

        toggleBtn.addEventListener('click', toggleChat);
        closeBtn.addEventListener('click', () => setOpenState(false));
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !chatWindow.classList.contains('hidden')) {
                setOpenState(false);
            }
        });

        function addMessage(text, sender) {
            const wrapper = document.createElement('div');
            wrapper.className = (sender === 'user'
                ? 'flex items-end justify-end max-w-[85%] self-end'
                : 'flex items-start max-w-[85%]') + ' nep-msg-in';

            const safeText = String(text ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
            // Replace both real newlines and literal "\n" sequences with <br>
            const formattedText = safeText.replace(/\r?\n|\\n/g, '<br>');

            const bubbleClass = sender === 'bot'
                ? 'bg-surface-container-lowest border border-surface-variant/80 text-on-surface rounded-2xl rounded-bl-sm px-3.5 py-2.5 text-[13.5px] leading-relaxed shadow-[0_1px_2px_rgba(25,28,29,0.04)]'
                : 'bg-primary text-on-primary rounded-2xl rounded-br-sm px-3.5 py-2.5 text-[13.5px] leading-relaxed';

            wrapper.innerHTML = `<div class="${bubbleClass}" style="word-wrap: break-word; overflow-wrap: break-word;">${formattedText}</div>`;
            messagesContainer.appendChild(wrapper);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }

        function showTyping() {
            const id = 'typing-' + Date.now();
            const wrapper = document.createElement('div');
            wrapper.id = id;
            wrapper.className = 'flex items-start max-w-[85%] nep-msg-in';
            wrapper.innerHTML = `
                <div class="bg-surface-container-lowest border border-surface-variant/80 rounded-2xl rounded-bl-sm px-3.5 py-3 flex gap-1.5 items-center shadow-[0_1px_2px_rgba(25,28,29,0.04)]">
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary/70 nep-dot" style="animation-delay: 0s"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary/70 nep-dot" style="animation-delay: 0.2s"></span>
                    <span class="w-1.5 h-1.5 rounded-full bg-secondary/70 nep-dot" style="animation-delay: 0.4s"></span>
                </div>`;
            messagesContainer.appendChild(wrapper);
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            return id;
        }

        async function sendMessage(prefillText) {
            if (isSending) return;

            const text = (typeof prefillText === 'string' ? prefillText : inputField.value).trim();
            if (!text) return;

            if (quickPromptsEl) {
                quickPromptsEl.remove();
            }

            isSending = true;
            sendBtn.disabled = true;

            // Add User Message
            addMessage(text, 'user');
            if (typeof prefillText !== 'string') {
                inputField.value = '';
            }

            // Show Typing indicator
            const typingId = showTyping();

            try {
                // Determine Payload (Standard for n8n Webhook)
                const payload = {
                    chatInput: text,
                    sessionId: sessionId,
                    source: 'website'
                };

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch(WEBHOOK_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                });

                // Remove typing indicator
                const typingEl = document.getElementById(typingId);
                if (typingEl) typingEl.remove();

                if (!response.ok) throw new Error('Network response was not ok');

                const rawText = await response.text();
                let data = rawText;
                try {
                    data = rawText ? JSON.parse(rawText) : '';
                } catch (_) {
                    data = rawText;
                }

                // Parse n8n response.
                // n8n webhook nodes often return { "output": "text" } or { "response": "text" }
                let botReply = "Maaf, saya tidak mengerti respon dari server.";

                if (typeof data === 'string') {
                    botReply = data;
                } else if (data.output) {
                    botReply = data.output;
                } else if (data.response) {
                    botReply = data.response;
                } else if (data.text) {
                    botReply = data.text;
                } else if (Array.isArray(data) && data.length > 0 && data[0].output) {
                    botReply = data[0].output;
                } else {
                    botReply = JSON.stringify(data); // fallback
                }

                addMessage(botReply, 'bot');

            } catch (error) {
                const typingEl = document.getElementById(typingId);
                if (typingEl) typingEl.remove();
                addMessage("Maaf, terjadi kesalahan saat menghubungi server AI.", 'bot');
                console.error("Chat error:", error);
            } finally {
                isSending = false;
                sendBtn.disabled = false;
                inputField.focus();
            }
        }

        document.querySelectorAll('.chatbot-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                sendMessage(chip.dataset.prompt || chip.textContent);
            });
        });

        sendBtn.addEventListener('click', () => sendMessage());
        inputField.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
    });
</script>
@stack('scripts')
</body>
</html>
