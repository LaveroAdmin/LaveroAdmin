@php
    $noLabelFor = true;
@endphp
@include("admin::form._header")

    <div class="input-group">
        <input type="file" class="form-control {{$class}}" name="{{$name}}" {!! $attributes !!} />
        @isset($btn){!! $btn !!}@endisset
    </div>

@include("admin::form._footer")
