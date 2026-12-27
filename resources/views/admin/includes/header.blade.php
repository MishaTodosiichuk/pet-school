{{-- Заголовок сторінки — і назва вкладки браузера (admin/layouts/default.blade.php) --}}
@section('title', $h1)
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0">{{$h1}}</h1>
    </div>
    <div class="col-sm-6">
        @include('admin.includes.breadcrumbs')
    </div>
</div>
