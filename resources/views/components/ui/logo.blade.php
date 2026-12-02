@props(['href' => null])

<a href="{{ $href ?? route('landing') }}" {{ $attributes->class('flex min-h-11 items-center gap-2.5 font-display text-lg font-extrabold tracking-tight text-slate-900') }}>
    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand text-white"><x-ui.icon name="pulse" /></span>
    <span>Avalia<span class="text-brand">Saúde</span></span>
</a>
