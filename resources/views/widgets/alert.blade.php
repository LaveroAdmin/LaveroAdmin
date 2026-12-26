<div {!! $attributes !!} >
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ trans('admin.close') }}"></button>
    <h4><i class="icon icon-{{ $icon }}"></i> {{ $title }}</h4>
    {!! $content !!}
</div>