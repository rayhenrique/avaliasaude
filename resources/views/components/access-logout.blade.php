<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="inline-flex min-h-[44px] items-center rounded-xl border border-slate-300 px-4 text-sm font-semibold text-slate-900 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
        Sair
    </button>
</form>
