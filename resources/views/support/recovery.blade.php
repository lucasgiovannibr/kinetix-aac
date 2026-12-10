@extends('layouts.app')

@section('title', 'Recuperar Acesso à Conta')

@section('content')
    <x-panel title="Recuperar Acesso à Conta" icon="shield-question">
        <p class="mb-3 text-xs">
            Use este pedido só se você perdeu o acesso ao e-mail da conta e não tem a Recovery Key. Com o e-mail ou a chave,
            é mais rápido usar <a href="{{ route('password.request') }}" class="rt-link">Perdeu a Conta?</a>.
        </p>
        <x-alert type="warning" class="mb-4">A equipe nunca pede a sua senha. Informações falsas para tomar a conta de outra pessoa dão exclusão definitiva.</x-alert>

        <form method="POST" action="{{ route('support.recovery.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="account" label="Conta ou e-mail cadastrado" icon="user" mark="required" maxlength="64" autocomplete="username" required />
                <x-field name="contact_email" type="email" label="E-mail para contato" icon="mail" mark="required" maxlength="120" required
                    hint="Um e-mail que você acessa hoje. As respostas chegam nele." />
            </div>

            <x-field name="characters" label="Personagens da conta" icon="users" mark="required" maxlength="200" required
                placeholder="Nomes separados por vírgula" hint="Quanto mais nomes corretos, mais fácil comprovar que a conta é sua." />

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <x-field name="created" type="month" label="Mês de criação da conta" icon="calendar" :max="now()->format('Y-m')"
                    hint="Aproximado (um mês para mais ou para menos)." />
                <x-field name="order_id" type="number" label="Número de um pedido da loja" icon="receipt" min="1"
                    hint="Está no e-mail de confirmação da compra." />
            </div>
            <p class="-mt-2 text-[10px] text-muted">Preencha pelo menos um dos dois acima: além dos personagens, precisamos de mais uma prova.</p>

            <x-textarea name="body" label="Conte o que aconteceu" mark="required" rows="6" minlength="20" maxlength="5000" required
                placeholder="Quando perdeu o acesso, se a conta foi invadida, qual era o e-mail antigo..." />

            <x-ticket.attach />

            <div class="flex justify-end border-t border-line pt-3">
                <x-button icon="send">Enviar pedido</x-button>
            </div>
        </form>
    </x-panel>
@endsection
