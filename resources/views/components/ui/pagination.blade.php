<nav {{ $attributes->class('ui-pagination') }} aria-label="Paginação" x-show="pagination.last_page > 1" x-cloak>
    <span class="text-sm tabular-nums" x-text="'Página ' + pagination.current_page + ' de ' + pagination.last_page"></span>
    <div class="flex gap-2">
        <button type="button" class="ui-btn ui-btn-secondary" @click="load(pagination.current_page - 1)" :disabled="pagination.current_page <= 1 || loading">Anterior</button>
        <button type="button" class="ui-btn ui-btn-secondary" @click="load(pagination.current_page + 1)" :disabled="pagination.current_page >= pagination.last_page || loading">Próxima</button>
    </div>
</nav>
