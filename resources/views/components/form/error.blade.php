@props(['name'])
{{--
    Props:
    name: nome do campo na validação (aceita "attachments.*")

    Mensagem de erro de validação do campo. Já vem dentro dos campos; use sozinho
    para grupos especiais (rádios, anexos).

    <x-form.error name="category" />
--}}
@error($name)
    <p {{ $attributes->class('rt-error') }}>{{ $message }}</p>
@enderror
