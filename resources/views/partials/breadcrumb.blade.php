<!-- breadcrumb start -->
<nav aria-label="breadcrumb" class="breadcrumb-nav">
@if ($breadcrumb)
<ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ admin_url('/') }}"><i class="icon-home"></i> {{ admin_text('admin.home', 'Home') }}</a></li>
    @foreach($breadcrumb as $item)
        @if($loop->last)
        <li class="breadcrumb-item active">
                @if (\Illuminate\Support\Arr::has($item, 'icon'))
                    <i class="icon-{{ $item['icon'] }}"></i>
                @endif
                {{ $item['text'] }}
            </li>
        @else
        <li class="breadcrumb-item">
            @if (\Illuminate\Support\Arr::has($item, 'url'))
                <a href="{{ admin_url(\Illuminate\Support\Arr::get($item, 'url')) }}">
                    @if (\Illuminate\Support\Arr::has($item, 'icon'))
                        <i class="icon-{{ $item['icon'] }}"></i>
                    @endif
                    {{ $item['text'] }}
                </a>
            @else
                @if (\Illuminate\Support\Arr::has($item, 'icon'))
                    <i class="icon-{{ $item['icon'] }}"></i>
                @endif
                {{ $item['text'] }}
            @endif
        </li>
        @endif
    @endforeach
</ol>
@elseif(config('admin.enable_default_breadcrumb'))
@php
    $crumbSegments = Request::segments();
    $crumbMenu = [];
    try {
        $crumbMenuModel = config('admin.database.menu_model');
        foreach ((new $crumbMenuModel())->newQuery()->get(['uri', 'title']) as $crumbItem) {
            $crumbMenu[trim((string) $crumbItem->uri, '/')] = $crumbItem->title;
        }
    } catch (\Throwable $e) {
    }
    $crumbLabel = function ($i) use ($crumbSegments, $crumbMenu) {
        $segment = $crumbSegments[$i - 1];
        $path = implode('/', array_slice($crumbSegments, 1, $i - 1));
        if (isset($crumbMenu[$path]) && $crumbMenu[$path] !== '') {
            return admin_menu_title($crumbMenu[$path]);
        }
        if (ctype_digit($segment)) {
            return '#'.$segment;
        }
        if (in_array($segment, ['edit', 'create'], true)) {
            return admin_text('admin.'.$segment, ucfirst($segment));
        }
        return ucfirst(str_replace(['_', '-'], ' ', $segment));
    };
@endphp
<ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ admin_url('/') }}"><i class="icon-home"></i> {{ admin_text('admin.home', 'Home') }}</a></li>
    @for($i = 2; $i <= count($crumbSegments); $i++)
        @if($i === count($crumbSegments))
        <li class="breadcrumb-item active" aria-current="page">{{ $crumbLabel($i) }}</li>
        @else
        <li class="breadcrumb-item">
            <a href="{{ admin_url(implode('/', array_slice($crumbSegments, 1, $i - 1))) }}">{{ $crumbLabel($i) }}</a>
        </li>
        @endif
    @endfor
</ol>
@endif
</nav>