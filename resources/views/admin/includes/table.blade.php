@props(['items', 'config'])

@php
    use App\Enums\TableColumnType;

    $routes = $config['routes'];
    $columns = $config['columns'];
    $search = $config['search'];
    $trashed = $config['trashed'];
@endphp

@include('admin.includes.action-notification')
@include('admin.includes.help', ['help' => $config['help']])
<div class="card">
    <div class="card-header">
        @if(isset($routes['create']))
            @include('admin.includes.buttons.actions.create')
        @endif

        @if($trashed)
            <a href="{{ $search['action'] }}" class="btn btn-default">
                <i class="fas fa-arrow-left"></i> Усі записи
            </a>
        @elseif($config['canRestore'])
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
                           aria-label="Пошук"
                           value="{{ request('query') }}">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-default" aria-label="Шукати">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-head-fixed text-nowrap table-fixed w-100">
                <thead>
                <tr>
                    @foreach($columns as $key => $column)
                        <th class="{{ $column['class'] ?? '' }} {{ in_array($column['type'] ?? null, [TableColumnType::Id, TableColumnType::Switch], true) ? 'table-col-service' : '' }}">
                            {{ $column['label'] }}
                        </th>
                    @endforeach
                    @if(isset($routes['edit']))
                        <th class="text-center table-col-action">Змінити</th>
                    @endif
                    @if(isset($routes['show']))
                        <th class="text-center table-col-action">Переглянути</th>
                    @endif
                    @if(isset($routes['destroy']))
                        <th class="text-center table-col-action">Видалити</th>
                    @endif
                    @if(isset($routes['restore']))
                        <th class="text-center table-col-action">Відновити</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @foreach($items as $action)
                    <tr>
                        @foreach($columns as $key => $column)
                            @php($type = $column['type'] ?? null)
                            <td class="text-truncate {{ $column['class'] ?? '' }}">
                                @if($type === TableColumnType::Switch && $trashed)
                                    {{ data_get($action, 'publish') ? 'Так' : 'Ні' }}
                                @elseif($type === TableColumnType::Switch)
                                    @include('admin.includes.buttons.actions.publish')
                                @elseif($type === TableColumnType::Id)
                                    {{ ! is_null(data_get($action, 'parent_id')) ? '_' . data_get($action, 'id') : data_get($action, 'id') }}
                                @elseif($type === TableColumnType::Html)
                                    {{ \App\Support\HtmlText::toPlain(data_get($action, $key)) }}
                                @elseif($type === TableColumnType::MenuItem)
                                    @if($action->in_visible_menu)
                                        {{ $action->menu_title }}
                                    @else
                                        <span class="badge badge-warning">{{ $action->menu_title === null ? 'Немає в меню' : 'Приховано в меню' }}</span>
                                        {{ $action->menu_title }}
                                    @endif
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
        </div>

        @include('admin.includes.pagination')
    </div>
</div>
