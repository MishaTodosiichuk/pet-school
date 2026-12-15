<form action="{{ route($routes['destroy'], data_get($action, 'id')) }}" method="post">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger" onclick="return confirm('Ви впевнені?')">
        <i class="fas fa-trash"></i>
    </button>
</form>
