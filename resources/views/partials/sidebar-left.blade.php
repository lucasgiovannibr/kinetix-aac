<aside class="w-[226px] flex-shrink-0">
    <div class="login-box">
        <div class="login-header"><h3 class="login-headerTitle">Entrar</h3></div>
        <div class="login-body">
            <div class="login-content">
                @auth
                    <p class="login-loggedText"><span class="login-loggedLabel">Logado como</span> <span class="login-username">{{ auth()->user()->name }}</span></p>
                    <a href="/account" class="login-btnPrimary">Minha Conta</a>
                    <form method="POST" action="/logout" class="contents">
                        @csrf
                        <button type="submit" class="login-btnDanger"><x-icon name="log-out" class="w-3 h-3" />Sair</button>
                    </form>
                @else
                    <a href="/login" class="login-btnPrimary">Entrar</a>
                    <a href="/register" class="login-btnSecondary">Criar Conta</a>
                @endauth
            </div>
        </div>
    </div>

    <a href="{{ config('ot.links.download') }}"
       class="flex items-center justify-center gap-1.5 w-[206px] mx-[10px] mb-[15px] bg-gradient-to-b from-[#2e7d32] via-[#1b5e20] to-[#0d3d0d] hover:from-[#388e3c] hover:via-[#2e7d32] hover:to-[#1b5e20] text-[#a5d6a7] hover:text-[#c8e6c9] py-1.5 text-xs font-semibold transition-all border border-[#4caf50] hover:border-[#66bb6a] shadow-[inset_0_1px_0_rgba(255,255,255,0.1),inset_0_-1px_0_rgba(0,0,0,0.3),0_1px_2px_rgba(0,0,0,0.5)]">
        <x-icon name="download" class="w-3.5 h-3.5" />Download
    </a>

    @include('partials.menu')
</aside>
