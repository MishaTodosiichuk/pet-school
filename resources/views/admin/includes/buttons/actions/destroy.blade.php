<form action="{{ route($routes['destroy'], data_get($action, 'id')) }}" method="post" data-confirm="{{ $config['deleteConfirmation'] }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger" aria-label="Видалити">
        <i class="fas fa-trash"></i>
    </button>
</form>
