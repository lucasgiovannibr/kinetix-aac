@unless ($configured)
    <x-alert type="error" icon="file-warning" class="mb-3 text-xs">A loja ainda não está ativa: o pagamento pelo Stripe não foi configurado no servidor.</x-alert>
@endunless
