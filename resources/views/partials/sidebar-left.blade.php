<aside class="w-[226px] flex-shrink-0">
    <div class="login-box">
        <div class="login-header"><h3 class="login-headerTitle">Entrar</h3></div>
        <div class="login-body">
            <div class="login-content">
                @auth
                    <p class="login-loggedText"><span class="login-loggedLabel">Logado como</span> <span class="login-username">{{ auth()->user()->name }}</span></p>
                    <a href="{{ route('account') }}" class="login-btnPrimary">Minha Conta</a>
                    @can('admin.access')
                        <a href="{{ route('admin.dashboard') }}" class="login-btnSecondary">Painel da Equipe</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}" class="contents">
                        @csrf
                        <button type="submit" class="login-btnDanger"><x-icon name="log-out" class="w-3 h-3" />Sair</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="login-btnPrimary">Entrar</a>
                    <a href="{{ route('register') }}" class="login-btnSecondary">Criar Conta</a>
                @endauth
            </div>
        </div>
    </div>

    <a href="{{ config('ot.links.download') }}"
       class="sb-download">
        <x-icon name="download" class="w-3.5 h-3.5" />Download
    </a>

    @include('partials.menu')
</aside>
