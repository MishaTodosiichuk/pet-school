<form action="{{ route($routes['restore'], data_get($action, 'id')) }}" method="post">
    @csrf
    @method('PATCH')
    <button type="submit" class="btn btn-success" aria-label="Відновити">
        <i class="fas fa-trash-restore"></i>
    </button>
</form>
