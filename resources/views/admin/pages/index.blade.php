@extends('admin.layouts.default')

@section('header')
    @include('admin.includes.header', ['h1' => 'Головна', 'breadcrumbs' => $breadcrumbs])
@endsection

@section('content')
    @include('admin.includes.help', ['help' => $help, 'collapsed' => false])

    <div class="row">
        @foreach($sidebarMenu as $item)
            <div class="col-lg-3 col-6">
                <div class="small-box bg-info">
                    <div class="inner">
                        <h4>{{ $item['title'] }}</h4>
                    </div>
                    <div class="icon">
                        <i class="{{ $item['icon'] }}"></i>
                    </div>
                    <a href="{{ $item['link'] }}" class="small-box-footer">Перейти <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
        @endforeach
    </div>
@endsection
