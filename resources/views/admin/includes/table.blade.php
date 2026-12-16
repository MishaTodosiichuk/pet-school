@props(['items', 'config'])

@php
    $routes = $config['routes'];
    $columns = $config['columns'];
    $search = $config['search'];
    // Список видалених записів: замість змін і видалення — лише відновлення
    $trashed = $config['trashed'] ?? false;
    if ($trashed) {
        unset($routes['edit'], $routes['show'], $routes['destroy'], $routes['create']);
    } else {
        $restoreRoute = $routes['restore'] ?? null;
        unset($routes['restore']);
    }

    $serviceWidth = '80px';
    $actionsWidth = '100px';
@endphp

@include('admin.includes.action-notification')
<div class="card">
    <div class="card-header">
        @if(isset($routes['create']))
            @include('admin.includes.buttons.actions.create')
        @endif

        @if($trashed)
            <a href="{{ $search['action'] }}" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Усі записи
            </a>
        @elseif($restoreRoute)
            <a href="{{ $search['action'] }}?trashed=1" class="btn btn-default">
                <i class="fas fa-trash-restore"></i> Видалені
            </a>
        @endif

        <div class="card-tools">
            <form action="{{ $search['action'] }}" method="GET">
                @if($trashed)
                    <input type="hidden" name="trashed" value="1">
                @endif
                <div class="input-group input-group-sm admin-search">
                    <input type="text"
                           name="query"
                           class="form-control float-right"
                           placeholder="Пошук..."
                           value="{{ request('query') }}">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-default">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <table class="table table-head-fixed text-nowrap table-fixed w-100">
            <thead>
            <tr>
                @foreach($columns as $key => $column)
                    @php
                        $width = 'auto';
                        if ($key === 'id' || $key === 'publish') {
                            $width = $serviceWidth;
                        }
                    @endphp
                    <th class="{{ $column['class'] ?? '' }}" style="width: {{ $width }};">
                        {{ $column['label'] }}
                    </th>
                @endforeach
                @if(isset($routes['edit']))
                    <th class="text-center" style="width: {{ $actionsWidth }};">Змінити</th>
                @endif
                @if(isset($routes['show']))
                    <th class="text-center" style="width: {{ $actionsWidth }};">Переглянути</th>
                @endif
                @if(isset($routes['destroy']))
                    <th class="text-center" style="width: {{ $actionsWidth }};">Видалити</th>
                @endif
                @if(isset($routes['restore']))
                    <th class="text-center" style="width: {{ $actionsWidth }};">Відновити</th>
                @endif
            </tr>
            </thead>
            <tbody>
            @foreach($items as $action)
                <tr>
                    @foreach($columns as $key => $column)
                        <td class="text-truncate {{ $column['class'] ?? '' }}">
                            @if($key === 'publish' && $trashed)
                                {{ data_get($action, 'publish') ? 'Так' : 'Ні' }}
                            @elseif($key === 'publish')
                                @include('admin.includes.buttons.actions.publish')
                            @elseif(isset($column['type']) && $column['type'] === 'id')
                                {{ ! is_null(data_get($action, 'parent_id')) ? '_' . data_get($action, 'id') : data_get($action, 'id') }}
                            @else
                                {{ data_get($action, $key) }}
                            @endif
                        </td>
                    @endforeach

                    @if(isset($routes['edit']))
                        <td class="text-center">
                            @include('admin.includes.buttons.actions.edit')
                        </td>
                    @endif
                    @if(isset($routes['show']))
                        <td class="text-center">
                            @include('admin.includes.buttons.actions.show')
                        </td>
                    @endif
                    @if(isset($routes['destroy']))
                        <td class="text-center">
                            @include('admin.includes.buttons.actions.destroy')
                        </td>
                    @endif
                    @if(isset($routes['restore']))
                        <td class="text-center">
                            @include('admin.includes.buttons.actions.restore')
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>

        @include('admin.includes.pagination')
    </div>
</div>
